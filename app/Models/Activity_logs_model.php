<?php

namespace App\Models;

use CodeIgniter\Model;

class Activity_logs_model extends Model {

    protected $db;
    protected $db_builder = null;
    protected $allowedFields = array();

    function __construct() {
        $this->db = db_connect('default');
        $this->db_builder = $this->db->table("activity_logs");
    }

    function ci_save($data, $activity_log_created_by_app = false) {
        //allowed fields should be assigned
        $db_fields = $this->db->getFieldNames("activity_logs");
        foreach ($db_fields as $field) {
            if ($field !== "id") {
                array_push($this->allowedFields, $field);
            }
        }

        $data["created_at"] = get_current_utc_time();

        $created_by = 0;
        if (!$activity_log_created_by_app) {
            $users_model = model("App\Models\Users_model", false);
            $created_by = $users_model->login_user_id();
        }

        $data["created_by"] = $created_by;
        $this->db_builder->insert($data);
        return $this->db->insertID();
    }

    function delete_where($where = array()) {
        $where = $this->_get_clean_value($where);

        if (count($where)) {
            return $this->db_builder->delete($where);
        }
    }

    function get_details($options = array()) {
        $activity_logs_table = $this->db->prefixTable('activity_logs');
        $project_members_table = $this->db->prefixTable('project_members');
        $users_table = $this->db->prefixTable('users');
        $projects_table = $this->db->prefixTable('projects');
        $tasks_table = $this->db->prefixTable('tasks');

        $where = "";
        $limit = (int) $this->_get_clean_value($options, "limit");
        $limit = $limit > 0 ? min($limit, 100) : 20;
        $offset = max(0, (int) $this->_get_clean_value($options, "offset"));

        $extra_join_info = "";
        $extra_select = "";

        $log_for = $this->_get_clean_value($options, "log_for");
        if ($log_for) {
            $where .= " AND $activity_logs_table.log_for='$log_for'";

            $log_for_id = (int) $this->_get_clean_value($options, "log_for_id");
            if ($log_for_id) {
                $where .= " AND $activity_logs_table.log_for_id=$log_for_id";
            } else if ($log_for === "project") {
                //link with the parent
                $extra_join_info = " LEFT JOIN $projects_table AS log_for_projects ON log_for_projects.id=$activity_logs_table.log_for_id ";
                $extra_select = " , log_for_projects.title AS log_for_title";
            }
        }

        $log_type = $this->_get_clean_value($options, "log_type");
        $log_type_id = (int) $this->_get_clean_value($options, "log_type_id");
        if ($log_type && $log_type_id) {
            $where .= " AND $activity_logs_table.log_type='$log_type' AND $activity_logs_table.log_type_id=$log_type_id";
        }

        $user_id = (int) $this->_get_clean_value($options, "user_id");
        $is_admin = $this->_get_clean_value($options, "is_admin");
        $user_type = $this->_get_clean_value($options, "user_type");

        if ($user_type === "client") {
            //show client's own projects activity only
            $client_id = (int) $this->_get_clean_value($options, "client_id");
            $where .= " AND $activity_logs_table.log_for='project' AND $activity_logs_table.log_for_id IN(SELECT $projects_table.id FROM $projects_table WHERE $projects_table.client_id=$client_id AND $projects_table.deleted=0)";

            //don't show project's comments to clients
            $where .= " AND $activity_logs_table.log_type!='project_comment'";
        } else if (!$is_admin) {
            if (!$user_id) {
                $where .= " AND 1=0";
            } else {
                //non-admin staff see only the logs of the projects they are members of (even with the permission to manage all projects)
                $where .= " AND $activity_logs_table.log_for='project' AND $activity_logs_table.log_for_id IN(SELECT $project_members_table.project_id FROM $project_members_table WHERE $project_members_table.user_id=$user_id AND $project_members_table.deleted=0)";
            }

            if ($this->_get_clean_value($options, "show_assigned_tasks_only")) {
                //this is restricted only for tasks related logs
                $assigned_task_ids = "SELECT $tasks_table.id FROM $tasks_table WHERE $tasks_table.assigned_to=$user_id OR FIND_IN_SET('$user_id', $tasks_table.collaborators)";

                //task created/updated/deleted
                $where .= " AND ($activity_logs_table.log_type!='task' OR $activity_logs_table.log_type_id IN($assigned_task_ids))";

                //task commented
                $where .= " AND ($activity_logs_table.log_type!='task_comment' OR $activity_logs_table.log_for_id2 IN($assigned_task_ids))";
            }

            if (!$this->_get_clean_value($options, "can_comment_on_projects")) {
                $where .= " AND $activity_logs_table.log_type!='project_comment'";
            }
        }

        //fetch one more row to know if there are more logs (faster than counting all rows)
        $fetch_limit = $limit + 1;

        //id follows the insert order, so it gives the same order as created_at and uses the indexes
        $sql = "SELECT $activity_logs_table.*, CONCAT($users_table.first_name, ' ', $users_table.last_name) AS created_by_user, $users_table.image AS created_by_avatar, $users_table.user_type $extra_select
        FROM $activity_logs_table
        LEFT JOIN $users_table ON $users_table.id=$activity_logs_table.created_by
        $extra_join_info
        WHERE $activity_logs_table.deleted=0 $where
        ORDER BY $activity_logs_table.id DESC
        LIMIT $offset, $fetch_limit";

        $result = $this->db->query($sql)->getResult();
        $has_more = count($result) > $limit;
        if ($has_more) {
            array_pop($result);
        }

        $data = new \stdClass();
        $data->result = $result;
        $data->has_more = $has_more;
        $data->found_rows = $offset + count($result) + ($has_more ? 1 : 0); //kept for compatibility, it's not the total count
        return $data;
    }

    /**
     * Life cycle logs of a client/lead or a sales/ticket/expense record (Activity_log_tracker rows), newest first.
     * Options: context (client, invoice, estimate...), context_id, log_types (allowed log types), before_id, limit
     * Access is checked by the caller (Activity_logs controller).
     */
    function get_timeline($options = array()) {
        $activity_logs_table = $this->db->prefixTable('activity_logs');
        $users_table = $this->db->prefixTable('users');

        $context = get_array_value($options, "context");
        $context_id = (int) get_array_value($options, "context_id");
        $log_types = get_array_value($options, "log_types");
        if (!$context || !preg_match('/^[a-z][a-z0-9_]*$/', $context) || !$context_id || !is_array($log_types) || !count($log_types)) {
            return array();
        }

        $log_types = array_map(function ($log_type) {
            return "'" . $this->db->escapeString((string) $log_type) . "'";
        }, $log_types);
        $log_types = implode(",", $log_types);

        if ($context === "client") {
            $context_where = "(($activity_logs_table.log_for='client' AND $activity_logs_table.log_for_id=$context_id) OR ($activity_logs_table.log_for2='client' AND $activity_logs_table.log_for_id2=$context_id))";
        } else {
            $context_where = "(($activity_logs_table.log_type='$context' AND $activity_logs_table.log_type_id=$context_id) OR ($activity_logs_table.log_for='$context' AND $activity_logs_table.log_for_id=$context_id))";
        }

        $where = "";
        $before_id = (int) get_array_value($options, "before_id");
        if ($before_id) {
            $where .= " AND $activity_logs_table.id<$before_id";
        }

        $limit = (int) get_array_value($options, "limit");
        $limit = ($limit > 0 && $limit <= 200) ? $limit : 20;

        $sql = "SELECT $activity_logs_table.*, CONCAT($users_table.first_name, ' ', $users_table.last_name) AS created_by_user, $users_table.image AS created_by_avatar, $users_table.user_type
        FROM $activity_logs_table
        LEFT JOIN $users_table ON $users_table.id=$activity_logs_table.created_by
        WHERE $activity_logs_table.deleted=0 AND $context_where AND $activity_logs_table.log_type IN($log_types) $where
        ORDER BY $activity_logs_table.id DESC
        LIMIT $limit";

        return $this->db->query($sql)->getResult();
    }

    /**
     * Events of the notifications linked with these logs
     *
     * @return array activity log id => [events]
     */
    function get_linked_notification_events($log_ids = array()) {
        $log_ids = array_values(array_unique(array_filter(array_map("intval", is_array($log_ids) ? $log_ids : array()))));
        if (!count($log_ids)) {
            return array();
        }

        $notifications_table = $this->db->prefixTable('notifications');
        $sql = "SELECT activity_log_id, event FROM $notifications_table WHERE deleted=0 AND activity_log_id IN(" . implode(",", $log_ids) . ")";

        $events = array();
        foreach ($this->db->query($sql)->getResult() as $row) {
            $events[$row->activity_log_id][$row->event] = $row->event;
        }

        return $events;
    }

    function get_one($id = 0) {
        return $this->get_one_where(array('id' => $id));
    }

    function get_one_where($where = array()) {
        $where = $this->_get_clean_value($where);

        $result = $this->db_builder->getWhere($where, 1);
        if (count($result->getResult())) {
            return $result->getRow();
        } else {
            $db_fields = $this->db->getFieldNames("activity_logs");
            $fields = new \stdClass();
            foreach ($db_fields as $field) {
                $fields->$field = "";
            }
            return $fields;
        }
    }

    function update_where($data = array(), $where = array()) {
        $where = $this->_get_clean_value($where);
        if (count($where)) {
            return $this->db_builder->update($data, $where);
        }
    }

    protected function _get_clean_value($options_or_value, $key = "", $escape = true) {
        $value = $options_or_value;

        if (is_array($options_or_value) && $key) {
            $value = get_array_value($options_or_value, $key);
        }

        if (is_string($value)) {

            $length = strlen($value);

            // if ($length > 255) {
            //     $backtrace = $this->get_backtrace();
            //     log_message('error', 'Input is too long detected by _get_clean_value where the key: ' . $key . $backtrace);
            //     throw new \RuntimeException('Input is too long detected by _get_clean_value where the key');
            // }

            //check for valid date YYYY-MM-DD or YYYY-MM-DD HH:MM:SS
            if (($length === 10 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value))
                || ($length === 19 && preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value))
            ) {

                $date_format = (strlen($value) === 10) ? 'Y-m-d' : 'Y-m-d H:i:s';
                $d = \DateTime::createFromFormat($date_format, $value);
                if (!$d || $d->format($date_format) !== $value) {

                    $backtrace = $this->get_backtrace();

                    log_message('error', 'Invalid date detected by _get_clean_value where the key: ' . $key . ' and value: ' . $value . $backtrace);
                    throw new \RuntimeException('Invalid date detected by _get_clean_value where the key is ' . $key);
                }
                return $value; // It's a valid date or date-time string, return as-is
            }

            // Block harmful SQL functions like ASCII, SUBSTRING, etc.
            if (preg_match('/\b(ASCII|SUBSTRING|MID|LENGTH|DATABASE|SCHEMA|BENCHMARK|SLEEP|VERSION|CHAR|CONCAT)\b/i', $value)) {
                $backtrace = $this->get_backtrace();

                log_message('error', 'SQL function injection detected by _get_clean_value where the key: ' . $key . ' and value: ' . $value . $backtrace);
                throw new \RuntimeException('SQL function injection detected by _get_clean_value where the key is ' . $key);
            }

            // Protect against common SQL keywords, harmful characters, and patterns
            if (
                preg_match('/(?<![A-Za-z0-9_-])(TABLE|UNION(?:\s+ALL)?|INSERT|DELETE|UPDATE|EXEC|DROP|ALTER|TRUNCATE|REPLACE|LOAD_FILE|OUTFILE|INTO|GROUP\s+BY|ORDER\s+BY|HAVING|CASE|LIKE|--|#|\/\*)(?![A-Za-z0-9_-])/i', $value)
                || preg_match('/["]/', $value)  // Dangerous characters (excluding semicolons)
                || preg_match('/0x[0-9a-f]+/i', $value)  // Hexadecimal pattern
                || preg_match('/\/\*.*\*\//', $value)  // SQL comments
                || preg_match('/\b\d+\s*[!=<>]\s*\d+\b(?!,)/', $value)  // Detect numeric comparisons (e.g., 1=1)
                || preg_match('/%[0-9a-f]{2}/i', $value)  // URL encoding like %27 for '
                || preg_match('/(?<!\w)-\d+\s+(DELETE|UPDATE|INSERT|DROP|ALTER|UNION)\b/i', $value)
            ) {
                $backtrace = $this->get_backtrace();

                log_message('error', 'Harmful injection detected by _get_clean_value where the key: ' . $key . ' and value: ' . $value . $backtrace);
                throw new \RuntimeException('Harmful injection detected by _get_clean_value where the key is ' . $key);
            }

            if ($escape) {
                return $this->db->escapeString($value);
            }
            return $value;
        } else if (is_int($value) || is_numeric($value)) {
            return intval($value);
        } else if (is_bool($value)) {
            return $value;
        } else if (is_array($value)) {
            foreach ($value as $array_key => $new_value) {
                $value[$array_key] = $this->_get_clean_value($new_value, "", $escape);
            }
            return $value;
        } else {
            return null;
        }
    }

    private function get_backtrace() {
        $backtrace_path = "\n";
        $limited_backtrace = array_slice(debug_backtrace(), 1, 5);
        foreach ($limited_backtrace as $trace) {
            $backtrace_path .= "Function: " . $trace['function'] . " ";
            if (isset($trace['file'])) {
                $backtrace_path .= "File: " . $trace['file'] . " ";
            }
            if (isset($trace['line'])) {
                $backtrace_path .= "Line: " . $trace['line'] . " ";
            }
            $backtrace_path .= "\n";
        }
        return $backtrace_path;
    }
}
