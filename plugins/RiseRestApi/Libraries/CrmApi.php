<?php

namespace RiseRestApi\Libraries;

/**
 * Entity reads/writes for the REST API, following the RiseMcp CrmTools
 * entity-config approach (fields/search/required/defaults, model ci_save
 * writes so RISE model hooks fire, cleanRow stripping secrets), plus
 * permission row-scoping from Permissions::scopeType().
 * There are deliberately no delete operations.
 */
class CrmApi {

    private $db;
    private $prefix;
    private $fieldCache = array();

    public function __construct($db = null) {
        $this->db = $db ?: db_connect('default');
        $this->prefix = $this->db->getPrefix();
    }

    public static function entities() {
        return array(
            'projects' => array(
                'table' => 'projects', 'model' => 'App\Models\Projects_model',
                'search' => array('title', 'description'),
                'fields' => array('title', 'description', 'client_id', 'start_date', 'deadline', 'price', 'status_id', 'labels', 'project_type'),
                'required' => array('title'),
                'defaults' => array('project_type' => 'client_project'),
                'filters' => array('client_id', 'status_id'),
            ),
            'tasks' => array(
                'table' => 'tasks', 'model' => 'App\Models\Tasks_model',
                'search' => array('title', 'description'),
                'fields' => array('title', 'description', 'project_id', 'assigned_to', 'collaborators', 'deadline', 'start_date', 'status_id', 'priority_id', 'points', 'labels', 'milestone_id'),
                'required' => array('title'),
                'defaults' => array(),
                'filters' => array('project_id', 'status_id', 'assigned_to', 'priority_id'),
            ),
            'clients' => array(
                'table' => 'clients', 'model' => 'App\Models\Clients_model',
                'search' => array('company_name', 'city', 'country', 'phone', 'website'),
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'vat_number', 'gst_number', 'owner_id', 'group_ids'),
                'required' => array('company_name'),
                'where' => array('is_lead' => 0),
                'defaults' => array('is_lead' => 0, 'type' => 'organization'),
                'filters' => array('owner_id'),
            ),
            'leads' => array(
                'table' => 'clients', 'model' => 'App\Models\Clients_model',
                'search' => array('company_name', 'city', 'country', 'phone', 'website'),
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'lead_status_id', 'lead_source_id', 'owner_id'),
                'required' => array('company_name'),
                'where' => array('is_lead' => 1),
                'defaults' => array('is_lead' => 1, 'type' => 'organization'),
                'filters' => array('owner_id', 'lead_status_id', 'lead_source_id'),
            ),
            'invoices' => array(
                'table' => 'invoices', 'model' => 'App\Models\Invoices_model',
                'search' => array('note'),
                'fields' => array('client_id', 'project_id', 'bill_date', 'due_date', 'note', 'status'),
                'required' => array('client_id'),
                'defaults' => array('status' => 'draft', 'type' => 'invoice'),
                'filters' => array('client_id', 'project_id', 'status'),
            ),
            'tickets' => array(
                'table' => 'tickets', 'model' => 'App\Models\Tickets_model',
                'search' => array('title'),
                'fields' => array('title', 'client_id', 'project_id', 'ticket_type_id', 'assigned_to', 'status', 'labels'),
                'required' => array('title'),
                'defaults' => array('status' => 'new'),
                'filters' => array('client_id', 'project_id', 'assigned_to', 'status', 'ticket_type_id'),
            ),
        );
    }

    public static function cleanRow($row) {
        $strip = array('password', 'stripe_customer_id', 'stripe_card_ending_digit',
            'public_key', 'client_permissions', 'sticky_note');
        $out = array();
        foreach ((array) $row as $k => $v) {
            if (in_array($k, $strip, true)) {
                continue;
            }
            $out[$k] = $v;
        }
        return $out;
    }

    public static function pickFields(array $cfg, array $args) {
        $data = array();
        foreach ($cfg['fields'] as $f) {
            if (array_key_exists($f, $args) && $args[$f] !== null && $args[$f] !== '') {
                $data[$f] = is_string($args[$f]) ? trim($args[$f]) : $args[$f];
            }
        }
        return $data;
    }

    // ---- query plumbing ---------------------------------------------------

    private function table($name) {
        return $this->prefix . $name;
    }

    private function fields($table) {
        if (!isset($this->fieldCache[$table])) {
            try {
                $this->fieldCache[$table] = $this->db->getFieldNames($this->table($table)) ?: array();
            } catch (\Throwable $e) {
                $this->fieldCache[$table] = array();
            }
        }
        return $this->fieldCache[$table];
    }

    private function baseQuery($entity, array $cfg, $user, array $perms) {
        $table = $this->table($cfg['table']);
        $q = $this->db->table($table);
        if (in_array('deleted', $this->fields($cfg['table']), true)) {
            $q->where($table . '.deleted', 0);
        }
        foreach (isset($cfg['where']) ? $cfg['where'] : array() as $k => $v) {
            $q->where($table . '.' . $k, $v);
        }
        $this->applyScope($q, $entity, $cfg, $user, $perms);
        return $q;
    }

    /** Permission row-scoping; see Permissions::scopeType(). */
    private function applyScope($q, $entity, array $cfg, $user, array $perms) {
        $scope = Permissions::scopeType($user, $perms, $entity);
        $t = $this->table($cfg['table']);
        $uid = (int) $user->id;
        switch ($scope) {
            case 'all':
                return;
            case 'none':
                $q->where('1 = 0', null, false);
                return;
            case 'client_own':
                $q->where($t . '.client_id', (int) $user->client_id);
                return;
            case 'member':
                if ($entity === 'projects') {
                    $members = $this->table('project_members');
                    $q->groupStart()
                        ->where("$t.id IN (SELECT project_id FROM `$members` WHERE user_id = $uid AND deleted = 0)", null, false)
                        ->orWhere($t . '.created_by', $uid)
                        ->groupEnd();
                } else { // tasks in member projects, or mine
                    $members = $this->table('project_members');
                    $q->groupStart()
                        ->where("$t.project_id IN (SELECT project_id FROM `$members` WHERE user_id = $uid AND deleted = 0)", null, false)
                        ->orWhere($t . '.assigned_to', $uid)
                        ->orWhere("FIND_IN_SET($uid, $t.collaborators) !=", 0)
                        ->orWhere($t . '.created_by', $uid)
                        ->groupEnd();
                }
                return;
            case 'assigned': // tasks, show_assigned_tasks_only
                $q->groupStart()
                    ->where($t . '.assigned_to', $uid)
                    ->orWhere("FIND_IN_SET($uid, $t.collaborators) !=", 0)
                    ->groupEnd();
                return;
            case 'own':
                if ($entity === 'leads') {
                    // Mirrors can_access_this_lead: owner or manager.
                    $q->groupStart()->where($t . '.owner_id', $uid)
                        ->orWhere("FIND_IN_SET($uid, $t.managers) !=", 0)->groupEnd();
                } else { // clients: creator, owner or manager
                    $q->groupStart()->where($t . '.created_by', $uid)
                        ->orWhere($t . '.owner_id', $uid)
                        ->orWhere("FIND_IN_SET($uid, $t.managers) !=", 0)->groupEnd();
                }
                return;
            case 'specific':
                if ($entity === 'clients') {
                    $groups = array_filter(array_map('intval',
                        explode(',', (string) Permissions::perm($perms, 'client_specific'))));
                    if (!$groups) {
                        $q->where('1 = 0', null, false);
                        return;
                    }
                    $q->groupStart();
                    foreach ($groups as $i => $g) {
                        if ($i === 0) {
                            $q->where("FIND_IN_SET($g, $t.group_ids) !=", 0);
                        } else {
                            $q->orWhere("FIND_IN_SET($g, $t.group_ids) !=", 0);
                        }
                    }
                    $q->groupEnd();
                } else { // tickets by allowed ticket types
                    $types = array_filter(array_map('intval',
                        explode(',', (string) Permissions::perm($perms, 'ticket_specific'))));
                    if (!$types) {
                        $q->where('1 = 0', null, false);
                        return;
                    }
                    $q->whereIn($t . '.ticket_type_id', $types);
                }
                return;
            case 'assigned_only': // tickets
                $q->where($t . '.assigned_to', $uid);
                return;
            case 'own_client': // invoices of clients I own (mirrors RISE)
                $clients = $this->table('clients');
                $q->where("$t.client_id IN (SELECT id FROM `$clients` WHERE owner_id = $uid AND deleted = 0)", null, false);
                return;
            case 'own_created': // invoices I created
                $q->where($t . '.created_by', $uid);
                return;
        }
    }

    private function gate($user, array $perms, $entity, $action) {
        if (!Permissions::can($user, $perms, $entity, $action)) {
            throw new ApiException(403, 'You do not have permission to ' . $action . ' ' . $entity);
        }
    }

    // ---- generic entity endpoints ------------------------------------------

    public function listEntity($entity, array $args, $user, array $perms) {
        $this->gate($user, $perms, $entity, 'read');
        $cfg = self::entities()[$entity];
        list($limit, $offset) = Store::pagination(
            isset($args['limit']) ? $args['limit'] : null,
            isset($args['offset']) ? $args['offset'] : null);
        $t = $this->table($cfg['table']);

        $applyFilters = function ($q) use ($cfg, $args, $t) {
            if (!empty($args['search'])) {
                $q->groupStart();
                foreach ($cfg['search'] as $i => $field) {
                    if ($i === 0) {
                        $q->like($t . '.' . $field, (string) $args['search']);
                    } else {
                        $q->orLike($t . '.' . $field, (string) $args['search']);
                    }
                }
                $q->groupEnd();
            }
            foreach (isset($cfg['filters']) ? $cfg['filters'] : array() as $f) {
                if (isset($args[$f]) && $args[$f] !== '') {
                    $q->where($t . '.' . $f, $args[$f]);
                }
            }
            return $q;
        };

        $totalRow = $applyFilters($this->baseQuery($entity, $cfg, $user, $perms))
            ->select('COUNT(*) AS c')->get()->getRow();
        $rows = $applyFilters($this->baseQuery($entity, $cfg, $user, $perms))
            ->orderBy($t . '.id', 'DESC')->get($limit, $offset)->getResult();
        return array(
            'items' => array_map(array(__CLASS__, 'cleanRow'), $rows),
            'total' => $totalRow ? (int) $totalRow->c : 0,
            'limit' => $limit, 'offset' => $offset,
        );
    }

    public function getEntity($entity, $id, $user, array $perms) {
        $this->gate($user, $perms, $entity, 'read');
        $cfg = self::entities()[$entity];
        $id = (int) $id;
        $row = $this->baseQuery($entity, $cfg, $user, $perms)
            ->where($this->table($cfg['table']) . '.id', $id)->get(1)->getRow();
        if (!$row) {
            // Out-of-scope rows are indistinguishable from missing ones.
            throw new ApiException(404, ucfirst(rtrim($entity, 's')) . ' not found');
        }
        $out = self::cleanRow($row);
        if ($entity === 'invoices') {
            $items = $this->db->table($this->table('invoice_items'))
                ->where('invoice_id', $id)->where('deleted', 0)->get()->getResult();
            $out['items'] = array_map(array(__CLASS__, 'cleanRow'), $items);
        }
        if ($entity === 'tickets') {
            $comments = $this->db->table($this->table('ticket_comments'))
                ->where('ticket_id', $id)->where('deleted', 0);
            if (Permissions::isClient($user)) {
                $comments->where('is_note', 0); // internal notes stay internal
            }
            $out['comments'] = array_map(array(__CLASS__, 'cleanRow'),
                $comments->orderBy('id')->get(100)->getResult());
        }
        return $out;
    }

    public function createEntity($entity, array $args, $user, array $perms) {
        $this->gate($user, $perms, $entity, 'create');
        $cfg = self::entities()[$entity];
        foreach ($cfg['required'] as $req) {
            if (!isset($args[$req]) || $args[$req] === '') {
                throw new ApiException(422, $req . ' is required');
            }
        }
        $data = array_merge($cfg['defaults'], self::pickFields($cfg, $args));

        if ($entity === 'tickets' && Permissions::isClient($user)) {
            $data['client_id'] = (int) $user->client_id; // never trust the body
            unset($data['assigned_to']);
        }
        if ($entity === 'leads' && empty($data['owner_id'])) {
            $data['owner_id'] = (int) $user->id;
        }
        if ($entity === 'clients' && empty($data['owner_id'])) {
            $data['owner_id'] = (int) $user->id;
        }
        if ($entity === 'tasks') {
            if (empty($data['assigned_to'])) {
                $data['assigned_to'] = (int) $user->id;
            }
            if (!empty($data['project_id'])) {
                // Must be a project the user can see.
                $this->getEntity('projects', (int) $data['project_id'], $user, $perms);
            }
        }
        if ($entity === 'tickets' && empty($data['client_id'])) {
            $data['client_id'] = 0;
        }

        $now = date('Y-m-d H:i:s');
        $fields = $this->fields($cfg['table']);
        if (in_array('created_date', $fields, true)) {
            $data['created_date'] = $now;
        }
        if (in_array('created_at', $fields, true)) {
            $data['created_at'] = $now;
        }
        if (in_array('created_by', $fields, true)) {
            $data['created_by'] = (int) $user->id;
        }

        // RISE tables have NOT NULL columns without DB defaults (tasks:
        // status_id/priority_id/collaborators/...; projects: client_id/
        // starred_by/...; tickets: creator_name/display_id/...). Under
        // strict SQL mode omitting them 500s, so fill sensible defaults.
        if ($entity === 'tasks') {
            if (empty($data['status_id'])) {
                $row = $this->db->table($this->table('task_status'))
                    ->where('deleted', 0)->orderBy('sort')->get(1)->getRow();
                $data['status_id'] = $row ? (int) $row->id : 1;
            }
            if (empty($data['priority_id'])) {
                $data['priority_id'] = 1;
            }
            if (!isset($data['project_id'])) {
                $data['project_id'] = 0;
            }
        }
        if ($entity === 'tickets') {
            $data['creator_name'] = trim($user->first_name . ' ' . $user->last_name);
            $data['creator_email'] = isset($user->email) ? $user->email : '';
        }
        $data = $this->fillNotNullDefaults($cfg['table'], $data);

        $modelClass = $cfg['model'];
        $model = new $modelClass();
        $id = $model->ci_save($data);
        if (!$id) {
            throw new ApiException(500, 'Failed to create ' . rtrim($entity, 's'));
        }
        if ($entity === 'tickets' && !empty($args['description'])) {
            $this->insertTicketComment((int) $id, (string) $args['description'], $user, false);
        }
        return $this->getEntity($entity, (int) $id, $user, $perms);
    }

    /** Fill NOT NULL/no-default columns with type-appropriate empties. */
    private function fillNotNullDefaults($table, array $data) {
        try {
            $cols = $this->db->query('SHOW COLUMNS FROM `' . $this->table($table) . '`')->getResult();
        } catch (\Throwable $e) {
            return $data;
        }
        foreach ($cols as $col) {
            $name = $col->Field;
            if ($name === 'id' || isset($data[$name])) {
                continue;
            }
            if (strtoupper((string) $col->Null) !== 'NO' || $col->Default !== null) {
                continue;
            }
            $type = strtolower((string) $col->Type);
            if (preg_match('/int|decimal|float|double|bit/', $type)) {
                $data[$name] = 0;
            } elseif (preg_match('/date|time/', $type)) {
                $data[$name] = date('Y-m-d H:i:s');
            } else {
                $data[$name] = '';
            }
        }
        return $data;
    }

    public function updateEntity($entity, $id, array $args, $user, array $perms) {
        $this->gate($user, $perms, $entity, 'update');
        $cfg = self::entities()[$entity];
        $existing = $this->getEntity($entity, (int) $id, $user, $perms); // scope check
        if ($entity === 'projects'
            && !Permissions::canUpdateProjectRow($user, $perms, (object) $existing)) {
            throw new ApiException(403, 'You may only edit your own created projects');
        }
        $data = self::pickFields($cfg, $args);
        if (!$data) {
            throw new ApiException(422, 'No updatable fields given');
        }
        if ($entity === 'tasks' && isset($data['status_id'])) {
            $data['status_changed_at'] = date('Y-m-d H:i:s');
        }
        $modelClass = $cfg['model'];
        $model = new $modelClass();
        $model->ci_save($data, (int) $id);
        return $this->getEntity($entity, (int) $id, $user, $perms);
    }

    public function updateTaskStatus($id, array $args, $user, array $perms) {
        $this->gate($user, $perms, 'tasks', 'status');
        if (!isset($args['status_id']) || $args['status_id'] === '') {
            throw new ApiException(422, 'status_id is required');
        }
        $existing = $this->getEntity('tasks', (int) $id, $user, $perms);
        if (!Permissions::canUpdateTaskStatusRow($user, $perms, (object) $existing)) {
            throw new ApiException(403, 'You may only update the status of tasks assigned to you');
        }
        $status = $this->db->table($this->table('task_status'))
            ->where('id', (int) $args['status_id'])->where('deleted', 0)->get(1)->getRow();
        if (!$status) {
            throw new ApiException(422, 'Unknown status_id');
        }
        $model = new \App\Models\Tasks_model();
        $model->ci_save(array(
            'status_id' => (int) $args['status_id'],
            'status_changed_at' => date('Y-m-d H:i:s'),
        ), (int) $id);
        return $this->getEntity('tasks', (int) $id, $user, $perms);
    }

    public function replyTicket($id, array $args, $user, array $perms) {
        $this->gate($user, $perms, 'tickets', 'reply');
        $description = isset($args['description']) ? trim((string) $args['description']) : '';
        if ($description === '') {
            throw new ApiException(422, 'description is required');
        }
        $this->getEntity('tickets', (int) $id, $user, $perms); // scope check
        $isNote = !empty($args['is_note']) && !Permissions::isClient($user);
        $commentId = $this->insertTicketComment((int) $id, $description, $user, $isNote);
        return array('comment_id' => $commentId, 'ticket_id' => (int) $id,
            'is_note' => $isNote ? 1 : 0);
    }

    private function insertTicketComment($ticketId, $description, $user, $isNote) {
        $model = new \App\Models\Ticket_comments_model();
        $id = $model->ci_save(array(
            'ticket_id' => $ticketId,
            'description' => $description,
            'created_by' => (int) $user->id,
            'created_at' => date('Y-m-d H:i:s'),
            'is_note' => $isNote ? 1 : 0,
        ));
        $this->db->table($this->table('tickets'))->where('id', $ticketId)
            ->update(array('last_activity_at' => date('Y-m-d H:i:s')));
        return (int) $id;
    }

    // ---- non-entity endpoints ----------------------------------------------

    public function dashboardStats($user, array $perms) {
        $this->gate($user, $perms, 'dashboard', 'read');
        $out = array('scope' => Permissions::isAdmin($user) ? 'admin' : 'staff_scoped');
        foreach (array('projects', 'tasks', 'clients', 'leads', 'invoices', 'tickets') as $entity) {
            if (!Permissions::can($user, $perms, $entity, 'read')) {
                $out[$entity] = null; // no access to this module
                continue;
            }
            $cfg = self::entities()[$entity];
            $row = $this->baseQuery($entity, $cfg, $user, $perms)
                ->select('COUNT(*) AS c')->get()->getRow();
            $out[$entity] = $row ? (int) $row->c : 0;
        }
        if ($out['invoices'] !== null) {
            $cfg = self::entities()['invoices'];
            $row = $this->baseQuery('invoices', $cfg, $user, $perms)
                ->select('COALESCE(SUM(' . $this->table('invoices') . '.invoice_total),0) AS total')
                ->get()->getRow();
            $out['invoice_total'] = $row ? (float) $row->total : 0;
        } else {
            $out['invoice_total'] = null;
        }
        if (Permissions::can($user, $perms, 'team-members', 'read')) {
            $row = $this->db->table($this->table('users'))
                ->select('COUNT(*) AS c')->where('user_type', 'staff')
                ->where('deleted', 0)->get()->getRow();
            $out['team_members'] = $row ? (int) $row->c : 0;
        } else {
            $out['team_members'] = null;
        }
        return $out;
    }

    public function teamMembers(array $args, $user, array $perms) {
        $this->gate($user, $perms, 'team-members', 'read');
        list($limit, $offset) = Store::pagination(
            isset($args['limit']) ? $args['limit'] : null,
            isset($args['offset']) ? $args['offset'] : null);
        $q = $this->db->table($this->table('users'))
            ->where('user_type', 'staff')->where('deleted', 0);
        if (!empty($args['search'])) {
            $q->groupStart()->like('first_name', (string) $args['search'])
                ->orLike('last_name', (string) $args['search'])
                ->orLike('email', (string) $args['search'])->groupEnd();
        }
        $totalRow = (clone $q)->select('COUNT(*) AS c')->get()->getRow();
        $rows = $q->select('id, first_name, last_name, email, job_title, is_admin, status, image')
            ->orderBy('id')->get($limit, $offset)->getResult();
        return array('items' => array_map(array(__CLASS__, 'cleanRow'), $rows),
            'total' => $totalRow ? (int) $totalRow->c : 0,
            'limit' => $limit, 'offset' => $offset);
    }

    public function taskStatuses($user, array $perms) {
        $this->gate($user, $perms, 'task-statuses', 'read');
        $rows = $this->db->table($this->table('task_status'))
            ->where('deleted', 0)->orderBy('sort')->get()->getResult();
        return array_map(array(__CLASS__, 'cleanRow'), $rows);
    }

    /**
     * Own notifications: rows whose notify_to CSV contains the user
     * (same shape Notifications_model uses; read_by CSV tracks readers).
     */
    public function notifications(array $args, $user, array $perms) {
        $this->gate($user, $perms, 'notifications', 'read');
        list($limit, $offset) = Store::pagination(
            isset($args['limit']) ? $args['limit'] : null,
            isset($args['offset']) ? $args['offset'] : null);
        $uid = (int) $user->id;
        $base = function () use ($uid) {
            return $this->db->table($this->table('notifications'))
                ->where('deleted', 0)
                ->where("FIND_IN_SET($uid, notify_to) !=", 0);
        };
        $totalRow = $base()->select('COUNT(*) AS c')->get()->getRow();
        $wanted = array('id', 'event', 'user_id', 'to_user_id', 'project_id', 'task_id',
            'ticket_id', 'client_id', 'lead_id', 'invoice_id', 'read_by', 'created_at');
        $cols = array_values(array_intersect($wanted, $this->fields('notifications')));
        $rows = $base()->select(implode(', ', $cols ?: array('id')))
            ->orderBy('id', 'DESC')->get($limit, $offset)->getResult();
        $items = array();
        foreach ($rows as $row) {
            $item = self::cleanRow($row);
            $readBy = isset($item['read_by']) ? explode(',', (string) $item['read_by']) : array();
            $item['is_read'] = in_array((string) $uid, $readBy, true) ? 1 : 0;
            unset($item['read_by']);
            $items[] = $item;
        }
        return array('items' => $items, 'total' => $totalRow ? (int) $totalRow->c : 0,
            'limit' => $limit, 'offset' => $offset);
    }

    public function markNotificationRead($id, $user, array $perms) {
        $this->gate($user, $perms, 'notifications', 'update');
        $uid = (int) $user->id;
        $row = $this->db->table($this->table('notifications'))
            ->where('id', (int) $id)->where('deleted', 0)
            ->where("FIND_IN_SET($uid, notify_to) !=", 0)->get(1)->getRow();
        if (!$row) {
            throw new ApiException(404, 'Notification not found');
        }
        $readBy = array_filter(explode(',', (string) (isset($row->read_by) ? $row->read_by : '')));
        if (!in_array((string) $uid, $readBy, true)) {
            $readBy[] = (string) $uid;
            $this->db->table($this->table('notifications'))->where('id', (int) $id)
                ->update(array('read_by' => implode(',', $readBy)));
        }
        return array('id' => (int) $id, 'is_read' => 1);
    }
}
