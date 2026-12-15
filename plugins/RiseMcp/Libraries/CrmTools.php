<?php

namespace RiseMcp\Libraries;

/**
 * MCP tool definitions + execution against the Rise CRM database.
 * Reads use the query builder (prefixed tables); writes go through the
 * app's own models (ci_save) where one exists, so model hooks/activity
 * logging fire as they do in the UI. No delete tools: deletes in Rise
 * cascade through UI logic, so they stay a human action.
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
        $tools[] = $this->tool('team_members_list', 'List staff team members (id, name, email, job title, is_admin).', array(
            'limit' => array('type' => 'integer'), 'offset' => array('type' => 'integer'),
        ), false);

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
        if ($name === 'team_members_list') {
            return $this->teamMembers($args);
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
        $rows = $this->db->table($this->table('users'))
            ->select('id, first_name, last_name, email, job_title, is_admin, status')
            ->where('user_type', 'staff')->where('deleted', 0)
            ->orderBy('id')->get($limit, $offset)->getResult();
        return array('team_members' => array_map(array($this, 'cleanRow'), $rows));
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
