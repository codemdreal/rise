<?php

namespace App\Models;

class Email_logs_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'email_logs';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $email_logs_table = $this->db->prefixTable('email_logs');
        $users_table = $this->db->prefixTable('users');
        $notifications_table = $this->db->prefixTable('notifications');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $email_logs_table.id=$id";
        }

        $status = $this->_get_clean_value($options, "status");
        if ($status && in_array($status, array("pending", "sent", "failed"))) {
            $where .= " AND $email_logs_table.status='$status'";
        }

        $context = $this->_get_clean_value($options, "context");
        if ($context) {
            $where .= " AND $email_logs_table.context='$context'";
        }

        $context_id = $this->_get_clean_value($options, "context_id");
        if ($context_id) {
            $where .= " AND $email_logs_table.context_id=$context_id";
        }

        //local dates, compared with the utc created_at (keeps the created_at index usable)
        $start_date = $this->_get_clean_value($options, "start_date");
        if ($start_date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start_date)) {
            $start_date = convert_date_local_to_utc($start_date . " 00:00:00");
            $where .= " AND $email_logs_table.created_at>='$start_date'";
        }

        $end_date = $this->_get_clean_value($options, "end_date");
        if ($end_date && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end_date)) {
            $end_date = convert_date_local_to_utc($end_date . " 23:59:59");
            $where .= " AND $email_logs_table.created_at<='$end_date'";
        }

        $limit_offset = "";
        $limit = $this->_get_clean_value($options, "limit");
        if ($limit) {
            $skip = $this->_get_clean_value($options, "skip");
            $offset = $skip ? $skip : 0;
            $limit_offset = " LIMIT $limit OFFSET $offset ";
        }

        $available_order_by_list = array(
            "id" => $email_logs_table . ".id",
            "created_at" => $email_logs_table . ".created_at",
            "to_email" => $email_logs_table . ".to_email",
            "subject" => $email_logs_table . ".subject",
            "context" => $email_logs_table . ".context",
            "status" => $email_logs_table . ".status",
        );

        $order_by = get_array_value($available_order_by_list, $this->_get_clean_value($options, "order_by"));
        $order = " ORDER BY $email_logs_table.id DESC ";
        if ($order_by) {
            $order_dir = $this->_get_clean_value($options, "order_dir") === "ASC" ? "ASC" : "DESC";
            $order = " ORDER BY $order_by $order_dir, $email_logs_table.id $order_dir ";
        }

        $search_by = $this->_get_clean_text_value($options, "search_by", true);
        if ($search_by) {
            $where .= " AND (";
            $where .= " $email_logs_table.to_email LIKE '%$search_by%' ESCAPE '!' ";
            $where .= " OR $email_logs_table.cc LIKE '%$search_by%' ESCAPE '!' ";
            $where .= " OR $email_logs_table.bcc LIKE '%$search_by%' ESCAPE '!' ";
            $where .= " OR $email_logs_table.subject LIKE '%$search_by%' ESCAPE '!' ";
            $where .= " OR $email_logs_table.context LIKE '%$search_by%' ESCAPE '!' ";
            $where .= " OR $email_logs_table.template_name LIKE '%$search_by%' ESCAPE '!' ";
            $where .= " )";
        }

        //the message is big, load it only for a single log
        $message_select = $id ? "$email_logs_table.message" : "'' AS message";

        $select = "$email_logs_table.id, $email_logs_table.context, $email_logs_table.context_id, $email_logs_table.template_name,
            $email_logs_table.to_email, $email_logs_table.cc, $email_logs_table.bcc, $email_logs_table.reply_to, $email_logs_table.from_email,
            $email_logs_table.subject, $message_select, $email_logs_table.message_hidden, $email_logs_table.attachments, $email_logs_table.protocol,
            $email_logs_table.status, $email_logs_table.error, $email_logs_table.created_by, $email_logs_table.created_at, $email_logs_table.sent_at,
            CONCAT($users_table.first_name, ' ', $users_table.last_name) AS created_by_user_name, $users_table.user_type AS created_by_user_type,
            $notifications_table.event AS notification_event, $notifications_table.user_id AS notification_user_id,
            CONCAT(notification_user.first_name, ' ', notification_user.last_name) AS notification_user_name, notification_user.user_type AS notification_user_type";

        $select_joins = "LEFT JOIN $users_table ON $users_table.id=$email_logs_table.created_by
            LEFT JOIN $notifications_table ON $email_logs_table.context='notification' AND $notifications_table.id=$email_logs_table.context_id
            LEFT JOIN $users_table AS notification_user ON notification_user.id=$notifications_table.user_id";

        return $this->get_list_result($select, "", $where, $order, $limit_offset, $select_joins);
    }

    //plain insert/update without the ci_save hooks, used for every sent email
    function insert_log($data) {
        $this->db_builder->insert($data);
        return (int) $this->db->insertID();
    }

    function update_log($id, $data) {
        $id = (int) $id;
        if (!$id) {
            return false;
        }

        return $this->db_builder->where("id", $id)->update($data);
    }

    //permanent delete (logs have no undo), ids = array of numbers
    function delete_logs($ids = array()) {
        $clean_ids = array();
        foreach ((array) $ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean_ids[] = $id;
            }
        }

        if (!$clean_ids) {
            return false;
        }

        $email_logs_table = $this->db->prefixTable('email_logs');
        return $this->db->query("DELETE FROM $email_logs_table WHERE $email_logs_table.id IN(" . implode(",", $clean_ids) . ")") ? true : false;
    }

    //GDPR: remove every log which has these addresses in to, cc, bcc or reply to
    function delete_logs_of_emails($emails = array()) {
        $email_logs_table = $this->db->prefixTable('email_logs');

        $where = array();
        foreach ((array) $emails as $email) {
            $email = is_string($email) ? trim($email) : "";
            if (!$email || strlen($email) > 255) {
                continue;
            }

            $email = $this->db->escapeString($email);
            foreach (array("to_email", "cc", "bcc", "reply_to") as $field) {
                $where[] = "FIND_IN_SET('$email', REPLACE($email_logs_table.$field, ' ', ''))";
            }
        }

        if (!$where) {
            return false;
        }

        return $this->db->query("DELETE FROM $email_logs_table WHERE " . implode(" OR ", $where)) ? true : false;
    }

    //contexts which have logs, for the filter dropdown
    function get_contexts() {
        $email_logs_table = $this->db->prefixTable('email_logs');
        return $this->db->query("SELECT DISTINCT $email_logs_table.context FROM $email_logs_table WHERE $email_logs_table.deleted=0 AND $email_logs_table.context!='' ORDER BY $email_logs_table.context ASC")->getResult();
    }

}
