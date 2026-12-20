<?php

namespace RiseMcp\Libraries;

/**
 * MCP tool definitions + execution against the Rise CRM database.
 * Reads use the query builder (prefixed tables); writes go through the
 * app's own models (ci_save) where one exists, so model hooks/activity
 * logging fire as they do in the UI. The only delete tool is
 * team_member_delete (confirm=true, soft delete via Users_model,
 * same as the UI); other deletes cascade through UI logic and stay
 * a human action.
 */
class CrmTools {

    private $db;
    private $prefix;

    public function __construct($db = null) {
        $this->db = $db ?: db_connect('default');
        $this->prefix = $this->db->getPrefix();
    }

    private function entities() {
        return array(
            'projects' => array(
                'table' => 'projects', 'model' => 'App\Models\Projects_model',
                'search' => array('title', 'description'),
                'fields' => array('title', 'description', 'client_id', 'start_date', 'deadline', 'price', 'status_id', 'labels', 'project_type'),
                'required' => array('title'),
                'defaults' => array('project_type' => 'client_project'),
            ),
            'tasks' => array(
                'table' => 'tasks', 'model' => 'App\Models\Tasks_model',
                'search' => array('title', 'description'),
                'fields' => array('title', 'description', 'project_id', 'assigned_to', 'deadline', 'start_date', 'status_id', 'priority_id', 'points', 'labels', 'milestone_id'),
                'required' => array('title'),
                'defaults' => array(),
            ),
            'clients' => array(
                'table' => 'clients', 'model' => 'App\Models\Clients_model',
                'search' => array('company_name', 'city', 'country', 'phone', 'website'),
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'vat_number', 'gst_number'),
                'required' => array('company_name'),
                'where' => array('is_lead' => 0),
                'defaults' => array('is_lead' => 0, 'type' => 'organization'),
            ),
            'leads' => array(
                'table' => 'clients', 'model' => 'App\Models\Clients_model',
                'search' => array('company_name', 'city', 'country', 'phone', 'website'),
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'lead_status_id', 'lead_source_id', 'owner_id'),
                'required' => array('company_name'),
                'where' => array('is_lead' => 1),
                'defaults' => array('is_lead' => 1, 'type' => 'organization'),
            ),
            'invoices' => array(
                'table' => 'invoices', 'model' => 'App\Models\Invoices_model',
                'search' => array('note'),
                'fields' => array('client_id', 'project_id', 'bill_date', 'due_date', 'note', 'status', 'discount_amount', 'discount_type'),
                'required' => array('client_id'),
                'defaults' => array('status' => 'draft', 'type' => 'invoice'),
            ),
            'tickets' => array(
                'table' => 'tickets', 'model' => 'App\Models\Tickets_model',
                'search' => array('title'),
                'fields' => array('title', 'client_id', 'project_id', 'ticket_type_id', 'assigned_to', 'status', 'labels'),
                'required' => array('title'),
                'defaults' => array('status' => 'new'),
            ),
        );
    }

    public function definitions() {
        $tools = array();
        $tools[] = $this->tool('dashboard_stats', 'CRM totals: projects, open tasks, clients, leads, invoices (count + total), open tickets.', array(), false);
        $tools[] = $this->tool('global_search', 'Search projects, tasks, clients, leads and invoices by text.', array(
            'query' => array('type' => 'string'), 'limit' => array('type' => 'integer'),
        ), false, array('query'));
        $tools[] = $this->tool('error_logs_list', 'List RISE error log files in writable/logs (name, size, modified). Use before error_log_read to debug problems.', array(), false);
        $tools[] = $this->tool('error_log_read', 'Read the tail of a RISE error log (secrets redacted, max 500 lines). Omit file for the most recent log; optional search filters lines.', array(
            'file' => array('type' => 'string', 'description' => 'Log file basename from error_logs_list, e.g. log-2026-12-15.log'),
            'lines' => array('type' => 'integer', 'description' => 'Lines to return (default 200, max 500)'),
            'search' => array('type' => 'string', 'description' => 'Only lines containing this text'),
        ), false);
        $tools[] = $this->tool('email_logs_list', 'List recent outgoing email logs (to, from, subject, protocol, status, error, created_at; message body never returned). Use to debug mail sending.', array(
            'search' => array('type' => 'string'), 'limit' => array('type' => 'integer'),
        ), false);
        $tools[] = $this->tool('email_settings_get', 'Read non-secret email/resend settings (protocol, from address/name, host, port, user; passwords/keys masked as set/unset).', array(), false);
        $tools[] = $this->tool('email_settings_update', 'Update email sending settings: protocol, from_address, from_name, smtp_host, smtp_port, smtp_user, smtp_security_type. Passwords/keys cannot be set here.', array(
            'protocol' => array('type' => 'string'), 'from_address' => array('type' => 'string'),
            'from_name' => array('type' => 'string'), 'smtp_host' => array('type' => 'string'),
            'smtp_port' => array('type' => 'string'), 'smtp_user' => array('type' => 'string'),
            'smtp_security_type' => array('type' => 'string'),
        ), true);
        $tools[] = $this->tool('team_members_list', 'List staff team members (id, name, email, job title, is_admin, role_id, status). Optional search text and status filter (active/inactive).', array(
            'search' => array('type' => 'string'),
            'status' => array('type' => 'string', 'description' => 'active or inactive'),
            'limit' => array('type' => 'integer'), 'offset' => array('type' => 'integer'),
        ), false);
        $tools[] = $this->tool('team_member_get', 'Get one staff team member by id (never includes password).', array(
            'id' => array('type' => 'integer'),
        ), false, array('id'));
        $tools[] = $this->tool('roles_list', 'List assignable team member roles (id, title). Use role_id from here, or role="admin" for a full admin, in team_member_create/invite/update.', array(), false);
        $tools[] = $this->tool('role_get', 'Get one role with its full decoded permission set and member count. Give id or title (e.g. "Intern").', array(
            'id' => array('type' => 'integer'),
            'title' => array('type' => 'string'),
        ), false);
        $tools[] = $this->tool('role_permissions_update', 'Merge permission changes into a role (only given keys change; unknown keys/values rejected). Checkbox permissions take "1" or "" (empty = off). Module permissions take their UI values, e.g. leave="" (apply own leave only, cannot approve), client="read_only", ticket="assigned_only", invoice="" (no access). Read back with role_get to verify.', array(
            'id' => array('type' => 'integer'),
            'title' => array('type' => 'string'),
            'permissions' => array('type' => 'object', 'description' => 'Map of permission key => value ("1"/"" for checkboxes, UI enum string for modules)'),
        ), true, array('permissions'));
        $memberProps = array(
            'first_name' => array('type' => 'string'),
            'last_name' => array('type' => 'string'),
            'email' => array('type' => 'string'),
            'job_title' => array('type' => 'string'),
            'role' => array('type' => 'string', 'description' => '"admin" for full admin, a role title from roles_list, or a numeric role id as string'),
            'role_id' => array('type' => 'integer', 'description' => 'Role id from roles_list (alternative to role)'),
            'phone' => array('type' => 'string'),
            'address' => array('type' => 'string'),
            'gender' => array('type' => 'string', 'description' => 'male, female or other'),
            'salary' => array('type' => 'number'),
            'salary_term' => array('type' => 'string'),
            'date_of_hire' => array('type' => 'string', 'description' => 'YYYY-MM-DD'),
        );
        $createProps = $memberProps;
        $createProps['password'] = array('type' => 'string', 'description' => 'Optional initial password (hashed, never returned). Omit to create without a password; member can use forgot-password or an invitation instead.');
        $createProps['send_login_details'] = array('type' => 'boolean', 'description' => 'Email the login details to the member (only works when password is given)');
        $tools[] = $this->tool('team_member_create', 'Create a staff team member directly (like Team members > Add team member in the UI).', $createProps, true, array('first_name', 'last_name', 'email', 'job_title'));
        $tools[] = $this->tool('team_member_invite', 'Invite a team member by email (like Team members > Invite): sends a 24-hour signup invitation link with the chosen role. The member sets their own name/password on signup.', array(
            'email' => array('type' => 'string'),
            'role' => array('type' => 'string', 'description' => 'Role title from roles_list or numeric role id as string (admin invitations are not supported, matching the UI)'),
            'role_id' => array('type' => 'integer'),
        ), true, array('email'));
        $updateProps = array_merge(array('id' => array('type' => 'integer')), $memberProps);
        $updateProps['status'] = array('type' => 'string', 'description' => 'active or inactive');
        $updateProps['disable_login'] = array('type' => 'boolean');
        $updateProps['password'] = array('type' => 'string', 'description' => 'Optional new password (hashed, never returned)');
        $tools[] = $this->tool('team_member_update', 'Update a staff team member by id (only given fields change; cannot change your own role/status).', $updateProps, true, array('id'));
        $tools[] = $this->tool('team_member_deactivate', 'Deactivate a team member (status=inactive, login disabled). Requires confirm=true. Cannot deactivate yourself.', array(
            'id' => array('type' => 'integer'),
            'confirm' => array('type' => 'boolean', 'description' => 'Must be true'),
        ), true, array('id', 'confirm'));
        $tools[] = $this->tool('team_member_delete', 'Delete a team member (soft delete, same as UI delete). Requires confirm=true. Cannot delete yourself. Prefer team_member_deactivate to keep history.', array(
            'id' => array('type' => 'integer'),
            'confirm' => array('type' => 'boolean', 'description' => 'Must be true'),
        ), true, array('id', 'confirm'));

        foreach ($this->entities() as $name => $cfg) {
            $singular = rtrim($name, 's');
            $tools[] = $this->tool($name . '_list', "List $name (paginated, optional text search).", array(
                'search' => array('type' => 'string'),
                'limit' => array('type' => 'integer'), 'offset' => array('type' => 'integer'),
            ), false);
            $tools[] = $this->tool($singular . '_get', "Get one $singular by id.", array(
                'id' => array('type' => 'integer'),
            ), false, array('id'));
            $createProps = array();
            foreach ($cfg['fields'] as $f) {
                $createProps[$f] = array('type' => preg_match('/_id$|price|points|amount/', $f) ? 'number' : 'string');
            }
            if ($name === 'invoices') {
                $createProps['items'] = array(
                    'type' => 'array',
                    'description' => 'Line items: [{title, quantity, rate, description?}]',
                    'items' => array('type' => 'object'),
                );
            }
            $tools[] = $this->tool($singular . '_create', "Create a $singular.", $createProps, true, $cfg['required']);
            $updateProps = $createProps;
            unset($updateProps['items']);
            $updateProps = array_merge(array('id' => array('type' => 'integer')), $updateProps);
            $tools[] = $this->tool($singular . '_update', "Update a $singular by id (only given fields change).", $updateProps, true, array('id'));
        }

        $roadmapTopicProps = array(
            'department_id' => array('type' => 'integer', 'description' => 'Department id from roadmap_list'),
            'department' => array('type' => 'string', 'description' => 'Department name or slug, alternative to department_id'),
            'title' => array('type' => 'string'), 'description' => array('type' => 'string'),
            'start_date' => array('type' => 'string', 'description' => 'YYYY-MM-DD'),
            'end_date' => array('type' => 'string', 'description' => 'YYYY-MM-DD'),
            'status' => array('type' => 'string', 'description' => 'auto (by date), completed, current or upcoming'),
            'sort_order' => array('type' => 'integer'),
        );
        $tools[] = $this->tool('roadmap_list', 'Intern Roadmap plugin: departments with ordered topics, dates, effective status (completed/current/upcoming) and progress. Errors if the InternRoadmap plugin is not installed yet.', array(
            'department' => array('type' => 'string', 'description' => 'Optional department name or slug filter'),
        ), false);
        $tools[] = $this->tool('roadmap_topic_create', 'Add a topic to an intern roadmap department.', $roadmapTopicProps, true, array('title'));
        $tools[] = $this->tool('roadmap_topic_update', 'Update an intern roadmap topic by id (only given fields change).', array_merge(array('id' => array('type' => 'integer')), $roadmapTopicProps), true, array('id'));
        $tools[] = $this->tool('roadmap_topic_delete', 'Delete an intern roadmap topic by id (soft delete). Requires confirm=true.', array(
            'id' => array('type' => 'integer'), 'confirm' => array('type' => 'boolean', 'description' => 'Must be true'),
        ), true, array('id', 'confirm'));
        $roadmapDeptProps = array(
            'name' => array('type' => 'string'), 'color' => array('type' => 'string', 'description' => 'Hex colour, e.g. #0000FE'),
            'description' => array('type' => 'string'), 'sort_order' => array('type' => 'integer'),
        );
        $tools[] = $this->tool('roadmap_department_create', 'Add an intern roadmap department.', $roadmapDeptProps, true, array('name'));
        $tools[] = $this->tool('roadmap_department_update', 'Update an intern roadmap department by id (only given fields change).', array_merge(array('id' => array('type' => 'integer')), $roadmapDeptProps), true, array('id'));

        $tools[] = $this->tool('ticket_reply', 'Add a reply/comment to a ticket.', array(
            'ticket_id' => array('type' => 'integer'),
            'description' => array('type' => 'string'),
            'is_note' => array('type' => 'boolean', 'description' => 'true = internal note'),
        ), true, array('ticket_id', 'description'));
        return $tools;
    }

    private function tool($name, $description, $properties, $write, $required = array()) {
        return array(
            'name' => $name,
            'description' => $description,
            'write' => $write,
            'inputSchema' => array(
                'type' => 'object',
                'properties' => $properties ? $properties : new \stdClass(),
                'required' => $required,
            ),
        );
    }

    public function execute($name, array $args, $user) {
        $this->loadSettings($user);
        if ($name === 'dashboard_stats') {
            return $this->dashboardStats();
        }
        if ($name === 'global_search') {
            return $this->globalSearch($args);
        }
        if ($name === 'error_logs_list') {
            return (new ErrorLogs())->listFiles();
        }
        if ($name === 'error_log_read') {
            return (new ErrorLogs())->read(
                isset($args['file']) ? $args['file'] : null,
                isset($args['lines']) ? $args['lines'] : 200,
                isset($args['search']) ? $args['search'] : null
            );
        }
        if ($name === 'email_logs_list') {
            return $this->emailLogs($args);
        }
        if ($name === 'email_settings_get') {
            return $this->emailSettingsGet();
        }
        if ($name === 'email_settings_update') {
            return $this->emailSettingsUpdate($args);
        }
        if ($name === 'team_members_list') {
            return $this->teamMembers($args);
        }
        if ($name === 'team_member_get') {
            return $this->teamMemberGet($args);
        }
        if ($name === 'roles_list') {
            return $this->rolesList();
        }
        if ($name === 'role_get') {
            return $this->roleGet($args);
        }
        if ($name === 'role_permissions_update') {
            return $this->rolePermissionsUpdate($args, $user);
        }
        if ($name === 'team_member_create') {
            return $this->teamMemberCreate($args, $user);
        }
        if ($name === 'team_member_invite') {
            return $this->teamMemberInvite($args, $user);
        }
        if ($name === 'team_member_update') {
            return $this->teamMemberUpdate($args, $user);
        }
        if ($name === 'team_member_deactivate') {
            return $this->teamMemberDeactivate($args, $user);
        }
        if ($name === 'team_member_delete') {
            return $this->teamMemberDelete($args, $user);
        }
        if (strpos($name, 'roadmap_') === 0) {
            return $this->roadmapTool($name, $args);
        }
        if ($name === 'ticket_reply') {
            return $this->ticketReply($args, $user);
        }
        foreach ($this->entities() as $entity => $cfg) {
            $singular = rtrim($entity, 's');
            if ($name === $entity . '_list') {
                return $this->listEntity($cfg, $args);
            }
            if ($name === $singular . '_get') {
                return $this->getEntity($entity, $cfg, $args);
            }
            if ($name === $singular . '_create') {
                return $this->createEntity($entity, $cfg, $args, $user);
            }
            if ($name === $singular . '_update') {
                return $this->updateEntity($entity, $cfg, $args, $user);
            }
        }
        throw new \InvalidArgumentException('Unknown tool: ' . $name);
    }

    // ---- helpers --------------------------------------------------------

    private function page(array $args) {
        $limit = isset($args['limit']) ? (int) $args['limit'] : 25;
        $offset = isset($args['offset']) ? (int) $args['offset'] : 0;
        return array(max(1, min(100, $limit)), max(0, $offset));
    }

    private function table($name) {
        return $this->prefix . $name;
    }

    private function baseQuery($cfg) {
        $q = $this->db->table($this->table($cfg['table']));
        if ($this->db->getFieldNames($this->table($cfg['table'])) && in_array('deleted', $this->db->getFieldNames($this->table($cfg['table'])), true)) {
            $q->where('deleted', 0);
        }
        foreach (isset($cfg['where']) ? $cfg['where'] : array() as $k => $v) {
            $q->where($k, $v);
        }
        return $q;
    }

    private function cleanRow($row) {
        $out = array();
        foreach ((array) $row as $k => $v) {
            if (in_array($k, array('password', 'stripe_customer_id', 'stripe_card_ending_digit'), true)) {
                continue;
            }
            $out[$k] = $v;
        }
        return $out;
    }

    private function pickFields($cfg, array $args) {
        $data = array();
        foreach ($cfg['fields'] as $f) {
            if (array_key_exists($f, $args) && $args[$f] !== null && $args[$f] !== '') {
                $data[$f] = is_string($args[$f]) ? trim($args[$f]) : $args[$f];
            }
        }
        return $data;
    }

    // ---- tools ----------------------------------------------------------

    // ---- Intern Roadmap plugin tools -----------------------------------
    // Reads/writes the InternRoadmap plugin tables directly; the plugin
    // must be installed first (tables are created on install).

    private function roadmapTables() {
        $dept = $this->table('intern_roadmap_departments');
        $topic = $this->table('intern_roadmap_topics');
        if (!$this->db->tableExists($dept) || !$this->db->tableExists($topic)) {
            throw new \RuntimeException('InternRoadmap plugin is not installed yet; install it from Settings > Plugins first.');
        }
        return array($dept, $topic);
    }

    private function roadmapEffectiveStatus($row) {
        if (in_array($row->status, array('completed', 'current', 'upcoming'), true)) {
            return $row->status;
        }
        $today = date('Y-m-d');
        if ($row->end_date && $row->end_date < $today) return 'completed';
        if ($row->start_date && $row->start_date > $today) return 'upcoming';
        if ($row->start_date && $row->start_date <= $today && (!$row->end_date || $row->end_date >= $today)) return 'current';
        return 'upcoming';
    }

    private function roadmapDepartmentId($args, $deptTable) {
        if (!empty($args['department_id'])) {
            $row = $this->db->table($deptTable)->where('id', (int) $args['department_id'])->where('deleted', 0)->get()->getRow();
            if (!$row) throw new \InvalidArgumentException('Roadmap department #' . (int) $args['department_id'] . ' not found; use roadmap_list');
            return (int) $row->id;
        }
        if (!empty($args['department'])) {
            $needle = trim((string) $args['department']);
            $row = $this->db->table($deptTable)->where('deleted', 0)
                ->groupStart()->where('slug', $needle)->orWhere('name', $needle)->groupEnd()
                ->get()->getRow();
            if (!$row) throw new \InvalidArgumentException('Roadmap department "' . $needle . '" not found; use roadmap_list');
            return (int) $row->id;
        }
        return 0;
    }

    private function roadmapTool($name, array $args) {
        list($deptTable, $topicTable) = $this->roadmapTables();
        if ($name === 'roadmap_list') {
            $q = $this->db->table($deptTable)->where('deleted', 0);
            if (!empty($args['department'])) {
                $needle = trim((string) $args['department']);
                $q->groupStart()->where('slug', $needle)->orWhere('name', $needle)->groupEnd();
            }
            $departments = array();
            foreach ($q->orderBy('sort_order')->orderBy('id')->get()->getResult() as $dept) {
                $topics = array();
                $done = 0;
                foreach ($this->db->table($topicTable)->where('department_id', $dept->id)->where('deleted', 0)
                             ->orderBy('sort_order')->orderBy('id')->get()->getResult() as $t) {
                    $effective = $this->roadmapEffectiveStatus($t);
                    if ($effective === 'completed') $done++;
                    $topics[] = array('id' => (int) $t->id, 'title' => $t->title, 'description' => $t->description,
                        'start_date' => $t->start_date, 'end_date' => $t->end_date, 'status' => $t->status,
                        'effective_status' => $effective, 'sort_order' => (int) $t->sort_order);
                }
                $departments[] = array('id' => (int) $dept->id, 'name' => $dept->name, 'slug' => $dept->slug,
                    'color' => $dept->color, 'description' => $dept->description, 'sort_order' => (int) $dept->sort_order,
                    'total_topics' => count($topics), 'completed_topics' => $done,
                    'progress_percent' => count($topics) ? round($done * 100 / count($topics)) : 0,
                    'topics' => $topics);
            }
            return array('departments' => $departments);
        }
        if ($name === 'roadmap_topic_create' || $name === 'roadmap_topic_update') {
            $data = array();
            $deptId = $this->roadmapDepartmentId($args, $deptTable);
            if ($deptId) $data['department_id'] = $deptId;
            foreach (array('title', 'description') as $f) {
                if (array_key_exists($f, $args) && $args[$f] !== null) $data[$f] = trim((string) $args[$f]);
            }
            foreach (array('start_date', 'end_date') as $f) {
                if (array_key_exists($f, $args)) {
                    $v = trim((string) $args[$f]);
                    if ($v !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                        throw new \InvalidArgumentException($f . ' must be YYYY-MM-DD');
                    }
                    $data[$f] = $v !== '' ? $v : null;
                }
            }
            if (isset($data['start_date'], $data['end_date']) && $data['start_date'] && $data['end_date'] && $data['end_date'] < $data['start_date']) {
                throw new \InvalidArgumentException('end_date must not be before start_date');
            }
            if (array_key_exists('status', $args)) {
                if (!in_array($args['status'], array('auto', 'completed', 'current', 'upcoming'), true)) {
                    throw new \InvalidArgumentException('status must be auto, completed, current or upcoming');
                }
                $data['status'] = $args['status'];
            }
            if (array_key_exists('sort_order', $args)) $data['sort_order'] = (int) $args['sort_order'];
            $data['updated_at'] = date('Y-m-d H:i:s');
            if ($name === 'roadmap_topic_create') {
                if (empty($data['department_id'])) throw new \InvalidArgumentException('department_id or department is required');
                if (empty($data['title'])) throw new \InvalidArgumentException('title is required');
                if (!isset($data['status'])) $data['status'] = 'auto';
                if (!isset($data['sort_order'])) $data['sort_order'] = 0;
                $data['deleted'] = 0;
                $data['created_at'] = date('Y-m-d H:i:s');
                $this->db->table($topicTable)->insert($data);
                return array('id' => (int) $this->db->insertID(), 'created' => true);
            }
            $id = isset($args['id']) ? (int) $args['id'] : 0;
            if (!$id) throw new \InvalidArgumentException('id is required');
            if (!$this->db->table($topicTable)->where('id', $id)->where('deleted', 0)->get()->getRow()) {
                throw new \RuntimeException('Roadmap topic #' . $id . ' not found');
            }
            $this->db->table($topicTable)->where('id', $id)->update($data);
            return array('id' => $id, 'updated' => true);
        }
        if ($name === 'roadmap_topic_delete') {
            if (empty($args['confirm'])) throw new \InvalidArgumentException('confirm=true is required to delete a roadmap topic');
            $id = isset($args['id']) ? (int) $args['id'] : 0;
            if (!$id) throw new \InvalidArgumentException('id is required');
            $this->db->table($topicTable)->where('id', $id)->update(array('deleted' => 1));
            return array('id' => $id, 'deleted' => true);
        }
        if ($name === 'roadmap_department_create' || $name === 'roadmap_department_update') {
            $data = array();
            foreach (array('name', 'color', 'description') as $f) {
                if (array_key_exists($f, $args) && $args[$f] !== null) $data[$f] = trim((string) $args[$f]);
            }
            if (array_key_exists('sort_order', $args)) $data['sort_order'] = (int) $args['sort_order'];
            if ($name === 'roadmap_department_create') {
                if (empty($data['name'])) throw new \InvalidArgumentException('name is required');
                $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($data['name'])), '-') ?: 'department';
                $base = $slug; $n = 2;
                while ($this->db->table($deptTable)->where('slug', $slug)->countAllResults() > 0) {
                    $slug = $base . '-' . $n++;
                }
                $data['slug'] = $slug;
                if (empty($data['color'])) $data['color'] = '#0000FE';
                if (!isset($data['sort_order'])) $data['sort_order'] = 0;
                $data['deleted'] = 0;
                $this->db->table($deptTable)->insert($data);
                return array('id' => (int) $this->db->insertID(), 'slug' => $slug, 'created' => true);
            }
            $id = isset($args['id']) ? (int) $args['id'] : 0;
            if (!$id) throw new \InvalidArgumentException('id is required');
            if (!$data) throw new \InvalidArgumentException('No updatable fields given');
            $this->db->table($deptTable)->where('id', $id)->update($data);
            return array('id' => $id, 'updated' => true);
        }
        throw new \InvalidArgumentException('Unknown tool: ' . $name);
    }

    private function dashboardStats() {
        $count = function ($table, $where = array()) {
            $q = $this->db->table($this->table($table))->select('COUNT(*) AS c');
            if (in_array('deleted', $this->db->getFieldNames($this->table($table)), true)) {
                $q->where('deleted', 0);
            }
            foreach ($where as $k => $v) {
                $q->where($k, $v);
            }
            $row = $q->get()->getRow();
            return $row ? (int) $row->c : 0;
        };
        $invoiceRow = $this->db->table($this->table('invoices'))
            ->select('COUNT(*) AS c, COALESCE(SUM(invoice_total),0) AS total')
            ->where('deleted', 0)->get()->getRow();
        return array(
            'projects' => $count('projects'),
            'tasks' => $count('tasks'),
            'clients' => $count('clients', array('is_lead' => 0)),
            'leads' => $count('clients', array('is_lead' => 1)),
            'invoices' => $invoiceRow ? (int) $invoiceRow->c : 0,
            'invoice_total' => $invoiceRow ? (float) $invoiceRow->total : 0,
            'tickets' => $count('tickets'),
            'team_members' => $count('users', array('user_type' => 'staff')),
        );
    }

    private function teamMembers(array $args) {
        list($limit, $offset) = $this->page($args);
        $q = $this->db->table($this->table('users'))
            ->select('id, first_name, last_name, email, job_title, is_admin, role_id, status, disable_login, phone, created_at')
            ->where('user_type', 'staff')->where('deleted', 0);
        if (!empty($args['status']) && in_array($args['status'], array('active', 'inactive'), true)) {
            $q->where('status', $args['status']);
        }
        if (!empty($args['search'])) {
            $q->groupStart()
                ->like('first_name', (string) $args['search'])
                ->orLike('last_name', (string) $args['search'])
                ->orLike('email', (string) $args['search'])
                ->orLike('job_title', (string) $args['search'])
                ->groupEnd();
        }
        $rows = $q->orderBy('id')->get($limit, $offset)->getResult();
        return array('team_members' => array_map(array($this, 'cleanRow'), $rows), 'limit' => $limit, 'offset' => $offset);
    }

    private function staffRow($id) {
        $row = $this->db->table($this->table('users'))
            ->select('id, first_name, last_name, email, job_title, is_admin, role_id, status, disable_login, phone, address, gender, created_at')
            ->where('id', (int) $id)->where('user_type', 'staff')->where('deleted', 0)
            ->get(1)->getRow();
        if (!$row) {
            throw new \RuntimeException('Team member #' . (int) $id . ' not found');
        }
        return $row;
    }

    private function teamMemberGet(array $args) {
        $id = isset($args['id']) ? (int) $args['id'] : 0;
        if (!$id) {
            throw new \InvalidArgumentException('id is required');
        }
        return $this->cleanRow($this->staffRow($id));
    }

    private function rolesList() {
        $rows = $this->db->table($this->table('roles'))
            ->select('id, title')->where('deleted', 0)->orderBy('id')->get()->getResult();
        return array('roles' => array_map(array($this, 'cleanRow'), $rows));
    }


    /** Permission keys + allowed values, mirroring app/Views/roles/permissions.php. */
    public static function permissionSpec() {
        $check = array('', '1');
        $spec = array();
        foreach (array(
            'do_not_show_projects', 'can_manage_all_projects', 'can_create_projects',
            'can_edit_projects', 'can_edit_only_own_created_projects',
            'can_delete_projects', 'can_delete_only_own_created_projects',
            'can_add_remove_project_members', 'can_create_tasks', 'can_edit_tasks',
            'can_delete_tasks', 'can_comment_on_tasks', 'show_assigned_tasks_only',
            'can_update_only_assigned_tasks_status', 'can_create_milestones',
            'can_edit_milestones', 'can_delete_milestones', 'can_delete_files',
            'can_upload_and_edit_files', 'can_view_files',
            'can_manage_all_kinds_of_settings', 'can_manage_user_role_and_permissions',
            'can_add_or_invite_new_team_members', 'can_activate_deactivate_team_members',
            'can_delete_team_members', 'disable_event_sharing', 'hide_team_members_list',
            'hide_team_members_list_from_dropdowns', 'can_view_team_members_contact_info',
            'can_view_team_members_social_links', 'can_delete_leave_application',
            'can_access_quick_assistant', 'can_access_ai_chatbox',
        ) as $k) {
            $spec[$k] = $check;
        }
        $spec['client_feedback_access_permission'] = array('', 'all');
        $spec['can_comment_on_projects'] = array('', 'all');
        $spec['team_members_note_manage_permission'] = array('', 'all');
        $spec['team_member_update_permission'] = array('', 'all', 'specific');
        $spec['job_info_manage_permission'] = array('', 'all');
        $spec['leave'] = array('', 'all', 'specific');
        $spec['attendance'] = array('', 'all', 'specific');
        $spec['timesheet_manage_permission'] = array('', 'own', 'all', 'own_project_members', 'own_project_members_excluding_own', 'specific', 'specific_excluding_own');
        $spec['lead'] = array('', 'all', 'own');
        $spec['client'] = array('', 'all', 'own', 'read_only', 'specific');
        $spec['ticket'] = array('', 'all', 'assigned_only', 'specific');
        $spec['help_and_knowledge_base'] = array('', 'all');
        $spec['announcement'] = array('', 'all');
        $spec['invoice'] = array('', 'all', 'read_only', 'manage_own_client_invoices', 'manage_own_client_invoices_except_delete', 'view_own_client_invoices', 'manage_only_own_created_invoices', 'manage_only_own_created_invoices_except_delete');
        $spec['estimate'] = array('', 'all', 'view_all', 'manage_own_created_estimates', 'manage_own_clients_estimates', 'view_own_clients_estimates', 'manage_own_leads_estimates', 'view_own_leads_estimates', 'manage_own_clients_and_leads_estimates', 'view_own_clients_and_leads_estimates');
        $spec['contract'] = array('', 'all', 'manage_only_own_client_contracts', 'see_only_own_client_contracts');
        $spec['proposal'] = array('', 'all', 'view_all', 'manage_own_created_proposals', 'manage_own_clients_proposals', 'view_own_clients_proposals', 'manage_own_leads_proposals', 'view_own_leads_proposals', 'manage_own_clients_and_leads_proposals', 'view_own_clients_and_leads_proposals');
        $spec['order'] = array('', 'all');
        $spec['subscription'] = array('', 'all', 'read_only');
        $spec['expense'] = array('', 'all', 'manage_own_created_expenses');
        $spec['message_permission'] = array('', 'no', 'specific');
        $spec['timeline_permission'] = array('', 'no', 'specific');
        $spec['accessible_ai_agents_permission'] = array('', 'all', 'specific');
        // Specific-target lists (comma ids from the UI dropdowns); plain string, length-capped.
        foreach (array('leave_specific', 'attendance_specific', 'ticket_specific', 'client_specific',
            'team_member_update_permission_specific', 'timesheet_manage_permission_specific',
            'message_permission_specific', 'timeline_permission_specific',
            'accessible_ai_agents_permission_specific') as $k) {
            $spec[$k] = null;
        }
        return $spec;
    }

    /** Validate + normalize a permission map; throws on unknown key/value. */
    public static function validatePermissions(array $permissions) {
        if (!$permissions) {
            throw new \InvalidArgumentException('permissions must be a non-empty object');
        }
        $spec = self::permissionSpec();
        $out = array();
        foreach ($permissions as $key => $value) {
            if (!array_key_exists($key, $spec)) {
                throw new \InvalidArgumentException('Unknown permission key: ' . $key);
            }
            if (is_bool($value)) {
                $value = $value ? '1' : '';
            } elseif (is_int($value)) {
                $value = (string) $value;
            }
            if (!is_string($value) || strlen($value) > 500) {
                throw new \InvalidArgumentException('Permission ' . $key . ' must be a short string');
            }
            if ($spec[$key] !== null && !in_array($value, $spec[$key], true)) {
                throw new \InvalidArgumentException('Permission ' . $key . ' must be one of: '
                    . implode(', ', array_map(function ($v) { return $v === '' ? '""' : $v; }, $spec[$key])));
            }
            $out[$key] = $value;
        }
        return $out;
    }

    private function roleRow(array $args) {
        $q = $this->db->table($this->table('roles'))->where('deleted', 0);
        if (!empty($args['id'])) {
            $q->where('id', (int) $args['id']);
        } elseif (!empty($args['title'])) {
            $q->where('LOWER(title)', strtolower(trim((string) $args['title'])));
        } else {
            throw new \InvalidArgumentException('Give role id or title');
        }
        $row = $q->get(1)->getRow();
        if (!$row) {
            throw new \RuntimeException('Role not found; use roles_list');
        }
        return $row;
    }

    private function roleGet(array $args) {
        $row = $this->roleRow($args);
        $permissions = $row->permissions ? @unserialize($row->permissions) : array();
        if (!is_array($permissions)) {
            $permissions = array();
        }
        $members = $this->db->table($this->table('users'))
            ->select('COUNT(*) AS c')->where('role_id', (int) $row->id)
            ->where('user_type', 'staff')->where('deleted', 0)->get()->getRow();
        return array(
            'id' => (int) $row->id,
            'title' => $row->title,
            'member_count' => $members ? (int) $members->c : 0,
            'permissions' => $permissions ? $permissions : new \stdClass(),
        );
    }

    private function rolePermissionsUpdate(array $args, $user) {
        if (empty($args['permissions']) || !is_array($args['permissions'])) {
            throw new \InvalidArgumentException('permissions object is required');
        }
        $changes = self::validatePermissions($args['permissions']);
        $row = $this->roleRow($args);
        $current = $row->permissions ? @unserialize($row->permissions) : array();
        if (!is_array($current)) {
            $current = array();
        }
        $merged = array_merge($current, $changes);
        try {
            $merged = app_hooks()->apply_filters('app_filter_role_permissions_save_data', $merged);
        } catch (\Throwable $e) {
            // Plugin filter failure must not block the save (UI parity).
        }
        $roles = new \App\Models\Roles_model();
        $saveData = array('permissions' => serialize($merged));
        $roles->ci_save($saveData, (int) $row->id);
        $out = $this->roleGet(array('id' => (int) $row->id));
        $out['changed_keys'] = array_keys($changes);
        return $out;
    }

    /** Resolve role/role_id args to [is_admin, role_id]; $allowAdmin=false for invitations (UI parity). */
    private function resolveRole(array $args, $allowAdmin = true) {
        if (isset($args['role_id']) && $args['role_id'] !== '' && $args['role_id'] !== null) {
            $roleId = (int) $args['role_id'];
            if ($roleId === 0) {
                return array(0, 0);
            }
            $role = $this->db->table($this->table('roles'))->where('id', $roleId)->where('deleted', 0)->get(1)->getRow();
            if (!$role) {
                throw new \InvalidArgumentException('Role #' . $roleId . ' not found; use roles_list');
            }
            return array(0, $roleId);
        }
        if (isset($args['role']) && $args['role'] !== '' && $args['role'] !== null) {
            $role = trim((string) $args['role']);
            if (strtolower($role) === 'admin') {
                if (!$allowAdmin) {
                    throw new \InvalidArgumentException('Admin invitations are not supported; create the member with team_member_create role="admin" instead');
                }
                return array(1, 0);
            }
            if (is_numeric($role)) {
                return $this->resolveRole(array('role_id' => (int) $role), $allowAdmin);
            }
            $row = $this->db->table($this->table('roles'))->where('deleted', 0)
                ->where('LOWER(title)', strtolower($role))->get(1)->getRow();
            if (!$row) {
                throw new \InvalidArgumentException('Role "' . $role . '" not found; use roles_list');
            }
            return array(0, (int) $row->id);
        }
        return null; // no role given
    }

    private function validEmailArg(array $args) {
        $email = isset($args['email']) ? trim((string) $args['email']) : '';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            throw new \InvalidArgumentException('A valid email (max 100 chars) is required');
        }
        return $email;
    }

    private function teamMemberCreate(array $args, $user) {
        foreach (array('first_name', 'last_name', 'job_title') as $req) {
            if (!isset($args[$req]) || trim((string) $args[$req]) === '') {
                throw new \InvalidArgumentException($req . ' is required');
            }
        }
        $email = $this->validEmailArg($args);
        $users = new \App\Models\Users_model();
        if ($users->is_email_exists($email)) {
            throw new \InvalidArgumentException('Duplicate email: a user with this email already exists');
        }
        $role = $this->resolveRole($args, true);
        list($isAdmin, $roleId) = $role === null ? array(0, 0) : $role;

        $data = array(
            'email' => $email,
            'first_name' => trim((string) $args['first_name']),
            'last_name' => trim((string) $args['last_name']),
            'job_title' => trim((string) $args['job_title']),
            'is_admin' => $isAdmin,
            'role_id' => $roleId,
            'user_type' => 'staff',
            'status' => 'active',
            'created_at' => function_exists('get_current_utc_time') ? get_current_utc_time() : date('Y-m-d H:i:s'),
        );
        foreach (array('phone', 'address') as $f) {
            if (!empty($args[$f])) {
                $data[$f] = trim((string) $args[$f]);
            }
        }
        if (!empty($args['gender']) && in_array($args['gender'], array('male', 'female', 'other'), true)) {
            $data['gender'] = $args['gender'];
        }
        $password = isset($args['password']) ? (string) $args['password'] : '';
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        if (function_exists('clean_data')) {
            $data = clean_data($data);
            // clean_data may mangle the hash's special chars; restore it.
            if ($password !== '') {
                $data['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
        }
        $id = $users->ci_save($data);
        if (!$id) {
            throw new \RuntimeException('Failed to create team member');
        }
        $users->save_job_info(array(
            'user_id' => (int) $id,
            'salary' => isset($args['salary']) ? (float) $args['salary'] : 0,
            'salary_term' => isset($args['salary_term']) ? (string) $args['salary_term'] : '',
            'date_of_hire' => isset($args['date_of_hire']) ? (string) $args['date_of_hire'] : '',
        ));

        $loginDetailsSent = false;
        if (!empty($args['send_login_details']) && $password !== '') {
            $loginDetailsSent = $this->sendLoginDetails($id, $data, $password);
        }
        $out = $this->cleanRow($this->staffRow($id));
        $out['login_details_email_sent'] = $loginDetailsSent;
        return $out;
    }

    private function sendLoginDetails($userId, array $data, $password) {
        try {
            $templates = new \App\Models\Email_templates_model();
            $template = $templates->get_final_template('login_info');
            $parser = \Config\Services::parser();
            $parserData = array(
                'SIGNATURE' => $template->signature,
                'USER_FIRST_NAME' => $data['first_name'],
                'USER_LAST_NAME' => $data['last_name'],
                'USER_LOGIN_EMAIL' => $data['email'],
                'USER_LOGIN_PASSWORD' => $password,
                'DASHBOARD_URL' => base_url(),
                'LOGO_URL' => function_exists('get_logo_url') ? get_logo_url() : '',
                'RECIPIENTS_EMAIL_ADDRESS' => $data['email'],
            );
            $message = $parser->setData($parserData)->renderString($template->message);
            $subject = $parser->setData($parserData)->renderString($template->subject);
            return (bool) send_app_mail($data['email'], $subject, $message, array('email_log' => array('context' => 'team_member', 'context_id' => (int) $userId, 'template_name' => 'login_info', 'hide_message' => true)));
        } catch (\Throwable $e) {
            return false;
        }
    }

    // MCP requests don't go through App_Controller, which loads DB settings
    // into config; without this get_setting('email_protocol') is empty and
    // send_app_mail falls back to PHP mail() instead of the configured protocol.
    private function loadSettings($user) {
        try {
            helper(array('url', 'file', 'form', 'language', 'general', 'date_time', 'app_files', 'widget', 'activity_logs', 'currency', 'reports'));
            $rows = $this->db->table($this->prefix . 'settings')
                ->select('setting_name, setting_value')->where('deleted', 0)->get()->getResult();
            foreach ($rows as $setting) {
                config('Rise')->app_settings_array[$setting->setting_name] = $setting->setting_value;
            }
            config('Rise')->app_settings_array['_mcp_settings_loaded'] = count($rows);
        } catch (\Throwable $e) {
            config('Rise')->app_settings_array['_mcp_settings_error'] = $e->getMessage();
        }
    }

    private function emailLogs(array $args) {
        $limit = isset($args['limit']) ? max(1, min(50, (int) $args['limit'])) : 20;
        $builder = $this->db->table($this->prefix . 'email_logs')
            ->select('id, context, template_name, to_email, from_email, subject, protocol, status, error, created_at, sent_at')
            ->orderBy('id', 'DESC')->limit($limit);
        if (!empty($args['search'])) {
            $builder->like('to_email', (string) $args['search']);
        }
        return array('email_logs' => $builder->get()->getResultArray());
    }

    private function emailSettingsGet() {
        $rows = $this->db->table($this->prefix . 'settings')
            ->select('setting_name, setting_value')
            ->groupStart()->like('setting_name', 'email')->orLike('setting_name', 'resend')->groupEnd()
            ->get()->getResultArray();
        $out = array();
        foreach ($rows as $r) {
            $k = $r['setting_name'];
            $out[$k] = preg_match('/pass|key|secret|token/i', $k) ? ($r['setting_value'] ? '(set)' : '(empty)') : $r['setting_value'];
        }
        $out['_get_setting_email_protocol'] = function_exists('get_setting') ? get_setting('email_protocol') : '(no helper)';
        return array('settings' => $out);
    }

    private function emailSettingsUpdate(array $args) {
        $map = array(
            'protocol' => 'email_protocol', 'from_address' => 'email_sent_from_address',
            'from_name' => 'email_sent_from_name', 'smtp_host' => 'email_smtp_host',
            'smtp_port' => 'email_smtp_port', 'smtp_user' => 'email_smtp_user',
            'smtp_security_type' => 'email_smtp_security_type',
        );
        $model = new \App\Models\Settings_model();
        foreach ($map as $arg => $key) {
            if (isset($args[$arg])) {
                $model->save_setting($key, (string) $args[$arg]);
            }
        }
        return $this->emailSettingsGet();
    }

    private function teamMemberInvite(array $args, $user) {
        $email = $this->validEmailArg($args);
        $users = new \App\Models\Users_model();
        if ($users->is_email_exists($email)) {
            throw new \InvalidArgumentException('Duplicate email: a user with this email already exists');
        }
        $role = $this->resolveRole($args, false);
        $roleId = $role === null ? 0 : $role[1];

        $code = function_exists('make_random_string') ? make_random_string(40, true) : bin2hex(random_bytes(20));
        $verification = new \App\Models\Verification_model();
        $verificationData = array(
            'type' => 'invitation',
            'code' => $code,
            'params' => serialize(array(
                'email' => $email,
                'type' => 'staff',
                'expire_time' => time() + (24 * 60 * 60),
                'role_id' => $roleId,
            )),
        );
        $verification->ci_save($verificationData);

        $sent = false;
        $mailException = '';
        try {
            $templates = new \App\Models\Email_templates_model();
            $template = $templates->get_final_template('team_member_invitation');
            $parser = \Config\Services::parser();
            $parserData = array(
                'INVITATION_SENT_BY' => trim($user->first_name . ' ' . $user->last_name),
                'SIGNATURE' => $template->signature,
                'SITE_URL' => function_exists('get_uri') ? get_uri() : base_url(),
                'LOGO_URL' => function_exists('get_logo_url') ? get_logo_url() : '',
                'INVITATION_URL' => (function_exists('get_uri') ? get_uri('signup/accept_invitation/' . $code) : base_url('signup/accept_invitation/' . $code)),
            );
            $message = $parser->setData($parserData)->renderString($template->message);
            $subject = $parser->setData($parserData)->renderString($template->subject);
            $this->loadSettings($user);
            $sent = (bool) send_app_mail($email, $subject, $message, array('email_log' => array('context' => 'team_member_invitation', 'template_name' => 'team_member_invitation', 'hide_message' => true)));
        } catch (\Throwable $e) {
            $sent = false;
            $mailException = $e->getMessage();
        }
        // Never return the invitation code/URL: it is a signup credential.
        $out = array(
            'invitation_email' => $email,
            'role_id' => $roleId,
            'invitation_email_sent' => $sent,
            'expires_at' => date('Y-m-d H:i:s', time() + (24 * 60 * 60)),
        );
        if (!$sent) {
            if ($mailException) { $out['email_exception'] = $mailException; }
            try {
                $log = $this->db->table($this->prefix . 'email_logs')
                    ->select('protocol, status, error, from_email')
                    ->where('to_email', $email)->orderBy('id', 'DESC')->get()->getRowArray();
                if ($log) {
                    $out['email_protocol'] = $log['protocol'];
                    $out['email_from'] = $log['from_email'];
                    $out['email_error'] = $log['error'];
                }
            } catch (\Throwable $e) {
            }
        }
        return $out;
    }

    private function teamMemberUpdate(array $args, $user) {
        $id = isset($args['id']) ? (int) $args['id'] : 0;
        if (!$id) {
            throw new \InvalidArgumentException('id is required');
        }
        $existing = $this->staffRow($id);
        $data = array();
        foreach (array('first_name', 'last_name', 'job_title', 'phone', 'address') as $f) {
            if (isset($args[$f]) && trim((string) $args[$f]) !== '') {
                $data[$f] = trim((string) $args[$f]);
            }
        }
        if (!empty($args['gender']) && in_array($args['gender'], array('male', 'female', 'other'), true)) {
            $data['gender'] = $args['gender'];
        }
        if (isset($args['email']) && trim((string) $args['email']) !== '' && strtolower(trim((string) $args['email'])) !== strtolower($existing->email)) {
            $email = $this->validEmailArg($args);
            $users = new \App\Models\Users_model();
            if ($users->is_email_exists($email)) {
                throw new \InvalidArgumentException('Duplicate email: a user with this email already exists');
            }
            $data['email'] = $email;
        }
        $role = $this->resolveRole($args, true);
        if ($role !== null) {
            if ($id === (int) $user->id) {
                throw new \InvalidArgumentException('You cannot change your own role');
            }
            $data['is_admin'] = $role[0];
            $data['role_id'] = $role[1];
        }
        if (isset($args['status']) && $args['status'] !== '') {
            if (!in_array($args['status'], array('active', 'inactive'), true)) {
                throw new \InvalidArgumentException('status must be active or inactive');
            }
            if ($id === (int) $user->id && $args['status'] === 'inactive') {
                throw new \InvalidArgumentException('You cannot deactivate yourself');
            }
            $data['status'] = $args['status'];
        }
        if (isset($args['disable_login'])) {
            if ($id === (int) $user->id && !empty($args['disable_login'])) {
                throw new \InvalidArgumentException('You cannot disable your own login');
            }
            $data['disable_login'] = !empty($args['disable_login']) ? 1 : 0;
        }
        $password = isset($args['password']) ? (string) $args['password'] : '';
        if (function_exists('clean_data') && $data) {
            $data = clean_data($data);
        }
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $jobData = array();
        foreach (array('salary', 'salary_term', 'date_of_hire') as $f) {
            if (isset($args[$f]) && $args[$f] !== '') {
                $jobData[$f] = $f === 'salary' ? (float) $args[$f] : (string) $args[$f];
            }
        }
        if (!$data && !$jobData) {
            throw new \InvalidArgumentException('No updatable fields given');
        }
        $users = new \App\Models\Users_model();
        if ($data) {
            $users->ci_save($data, $id);
        }
        if ($jobData) {
            $jobData['user_id'] = $id;
            $users->save_job_info($jobData);
        }
        return $this->cleanRow($this->staffRow($id));
    }

    private function teamMemberDeactivate(array $args, $user) {
        if (empty($args['confirm'])) {
            throw new \InvalidArgumentException('confirm=true is required to deactivate a team member');
        }
        $id = isset($args['id']) ? (int) $args['id'] : 0;
        if (!$id) {
            throw new \InvalidArgumentException('id is required');
        }
        if ($id === (int) $user->id) {
            throw new \InvalidArgumentException('You cannot deactivate yourself');
        }
        $this->staffRow($id);
        $users = new \App\Models\Users_model();
        $deactivateData = array('status' => 'inactive', 'disable_login' => 1);
        $users->ci_save($deactivateData, $id);
        return $this->cleanRow($this->staffRow($id));
    }

    private function teamMemberDelete(array $args, $user) {
        if (empty($args['confirm'])) {
            throw new \InvalidArgumentException('confirm=true is required to delete a team member');
        }
        $id = isset($args['id']) ? (int) $args['id'] : 0;
        if (!$id) {
            throw new \InvalidArgumentException('id is required');
        }
        if ($id === (int) $user->id) {
            throw new \InvalidArgumentException('You cannot delete yourself');
        }
        $existing = $this->staffRow($id);
        $users = new \App\Models\Users_model();
        if (!$users->delete($id)) {
            throw new \RuntimeException('Team member could not be deleted');
        }
        return array('deleted' => true, 'id' => $id, 'email' => $existing->email);
    }

    private function listEntity($cfg, array $args) {
        list($limit, $offset) = $this->page($args);
        $q = $this->baseQuery($cfg);
        if (!empty($args['search'])) {
            $q->groupStart();
            foreach ($cfg['search'] as $i => $field) {
                if ($i === 0) {
                    $q->like($field, (string) $args['search']);
                } else {
                    $q->orLike($field, (string) $args['search']);
                }
            }
            $q->groupEnd();
        }
        $rows = $q->orderBy('id', 'DESC')->get($limit, $offset)->getResult();
        return array('items' => array_map(array($this, 'cleanRow'), $rows), 'limit' => $limit, 'offset' => $offset);
    }

    private function getEntity($entity, $cfg, array $args) {
        $id = isset($args['id']) ? (int) $args['id'] : 0;
        if (!$id) {
            throw new \InvalidArgumentException('id is required');
        }
        $row = $this->baseQuery($cfg)->where('id', $id)->get(1)->getRow();
        if (!$row) {
            throw new \RuntimeException(ucfirst(rtrim($entity, 's')) . ' #' . $id . ' not found');
        }
        $out = $this->cleanRow($row);
        if ($entity === 'invoices') {
            $items = $this->db->table($this->table('invoice_items'))
                ->where('invoice_id', $id)->where('deleted', 0)->get()->getResult();
            $out['items'] = array_map(array($this, 'cleanRow'), $items);
        }
        if ($entity === 'tickets') {
            $comments = $this->db->table($this->table('ticket_comments'))
                ->where('ticket_id', $id)->where('deleted', 0)
                ->orderBy('id')->get(50)->getResult();
            $out['comments'] = array_map(array($this, 'cleanRow'), $comments);
        }
        return $out;
    }

    private function createEntity($entity, $cfg, array $args, $user) {
        foreach ($cfg['required'] as $req) {
            if (!isset($args[$req]) || $args[$req] === '') {
                throw new \InvalidArgumentException($req . ' is required');
            }
        }
        $data = array_merge($cfg['defaults'], $this->pickFields($cfg, $args));
        $now = date('Y-m-d H:i:s');
        $fields = $this->db->getFieldNames($this->table($cfg['table']));
        if (in_array('created_date', $fields, true)) {
            $data['created_date'] = $now;
        }
        if (in_array('created_at', $fields, true)) {
            $data['created_at'] = $now;
        }
        if (in_array('created_by', $fields, true)) {
            $data['created_by'] = (int) $user->id;
        }
        if ($entity === 'invoices') {
            if (empty($data['bill_date'])) {
                $data['bill_date'] = date('Y-m-d');
            }
            if (empty($data['due_date'])) {
                $data['due_date'] = date('Y-m-d', strtotime('+14 days'));
            }
        }
        if ($entity === 'tickets' && empty($data['client_id'])) {
            $data['client_id'] = 0;
        }

        $modelClass = $cfg['model'];
        $model = new $modelClass();
        $id = $model->ci_save($data);
        if (!$id) {
            throw new \RuntimeException('Failed to create ' . rtrim($entity, 's'));
        }

        if ($entity === 'invoices' && !empty($args['items']) && is_array($args['items'])) {
            $subtotal = 0;
            foreach ($args['items'] as $item) {
                if (!is_array($item) || empty($item['title'])) {
                    continue;
                }
                $qty = isset($item['quantity']) ? (float) $item['quantity'] : 1;
                $rate = isset($item['rate']) ? (float) $item['rate'] : 0;
                $total = $qty * $rate;
                $subtotal += $total;
                $this->db->table($this->table('invoice_items'))->insert(array(
                    'title' => (string) $item['title'],
                    'description' => isset($item['description']) ? (string) $item['description'] : '',
                    'quantity' => $qty,
                    'rate' => $rate,
                    'total' => $total,
                    'invoice_id' => (int) $id,
                    'deleted' => 0,
                ));
            }
            $this->db->table($this->table('invoices'))->where('id', (int) $id)->update(array(
                'invoice_subtotal' => $subtotal,
                'invoice_total' => $subtotal,
            ));
        }
        return $this->getEntity($entity, $cfg, array('id' => $id));
    }

    private function updateEntity($entity, $cfg, array $args, $user) {
        $id = isset($args['id']) ? (int) $args['id'] : 0;
        if (!$id) {
            throw new \InvalidArgumentException('id is required');
        }
        // Existence + scope check (e.g. a lead id cannot be edited as client).
        $this->getEntity($entity, $cfg, array('id' => $id));
        $data = $this->pickFields($cfg, $args);
        if (!$data) {
            throw new \InvalidArgumentException('No updatable fields given');
        }
        if ($entity === 'tasks' && isset($data['status_id'])) {
            $data['status_changed_at'] = date('Y-m-d H:i:s');
        }
        $modelClass = $cfg['model'];
        $model = new $modelClass();
        $model->ci_save($data, $id);
        return $this->getEntity($entity, $cfg, array('id' => $id));
    }

    private function ticketReply(array $args, $user) {
        $ticketId = isset($args['ticket_id']) ? (int) $args['ticket_id'] : 0;
        $description = isset($args['description']) ? trim((string) $args['description']) : '';
        if (!$ticketId || $description === '') {
            throw new \InvalidArgumentException('ticket_id and description are required');
        }
        $ticket = $this->db->table($this->table('tickets'))
            ->where('id', $ticketId)->where('deleted', 0)->get(1)->getRow();
        if (!$ticket) {
            throw new \RuntimeException('Ticket #' . $ticketId . ' not found');
        }
        $model = new \App\Models\Ticket_comments_model();
        $data = array(
            'ticket_id' => $ticketId,
            'description' => $description,
            'created_by' => (int) $user->id,
            'created_at' => date('Y-m-d H:i:s'),
            'is_note' => !empty($args['is_note']) ? 1 : 0,
        );
        $id = $model->ci_save($data);
        $this->db->table($this->table('tickets'))->where('id', $ticketId)
            ->update(array('last_activity_at' => date('Y-m-d H:i:s')));
        return array('comment_id' => (int) $id, 'ticket_id' => $ticketId, 'is_note' => $data['is_note']);
    }

    private function globalSearch(array $args) {
        $query = isset($args['query']) ? trim((string) $args['query']) : '';
        if ($query === '') {
            throw new \InvalidArgumentException('query is required');
        }
        $limit = isset($args['limit']) ? max(1, min(25, (int) $args['limit'])) : 10;
        $out = array();
        foreach ($this->entities() as $entity => $cfg) {
            $result = $this->listEntity($cfg, array('search' => $query, 'limit' => $limit));
            if ($result['items']) {
                $out[$entity] = $result['items'];
            }
        }
        return array('query' => $query, 'results' => $out);
    }
}
