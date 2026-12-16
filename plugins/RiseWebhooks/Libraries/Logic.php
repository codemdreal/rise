<?php

namespace RiseWebhooks\Libraries;

/**
 * Pure, DB-free logic for the Rise Webhooks plugin: event catalogue,
 * table -> event derivation, HMAC signing, retry schedule and incoming
 * payload field mapping. Kept separate so it is unit-testable standalone
 * (tests/run_tests.php) without booting CodeIgniter.
 */
class Logic {

    /** CRM table (without prefix) => event entity name. */
    public static function entityForTable($table) {
        $map = array(
            'projects' => 'project',
            'tasks' => 'task',
            'clients' => 'client', // leads are clients.is_lead=1; refined below
            'invoices' => 'invoice',
            'tickets' => 'ticket',
            'invoice_payments' => 'payment',
        );
        return isset($map[$table]) ? $map[$table] : null;
    }

    /** All subscribable outgoing events. */
    public static function events() {
        $events = array();
        foreach (array('project', 'task', 'client', 'lead', 'invoice', 'ticket') as $entity) {
            foreach (array('created', 'updated', 'deleted', 'status_changed') as $verb) {
                $events[] = $entity . '.' . $verb;
            }
        }
        $events[] = 'payment.received';
        $events[] = 'webhook.test';
        return $events;
    }

    /**
     * Derive event names from a Crud_model hook payload.
     * $kind: insert|update|delete. Returns array of event strings
     * (an update touching status also yields *.status_changed).
     */
    public static function eventsForHook($kind, $table, array $data) {
        $entity = self::entityForTable($table);
        if (!$entity) {
            return array();
        }
        if ($entity === 'client' && !empty($data['is_lead'])) {
            $entity = 'lead';
        }
        if ($entity === 'payment') {
            return $kind === 'insert' ? array('payment.received') : array();
        }
        $verb = $kind === 'insert' ? 'created' : ($kind === 'delete' ? 'deleted' : 'updated');
        $events = array($entity . '.' . $verb);
        if ($kind === 'update' && (array_key_exists('status', $data) || array_key_exists('status_id', $data))) {
            $events[] = $entity . '.status_changed';
        }
        return $events;
    }

    /** Strip secrets/internal fields before a row leaves the CRM. */
    public static function cleanData(array $data) {
        foreach (array('password', 'stripe_customer_id', 'stripe_card_ending_digit', 'activity_log_id') as $k) {
            unset($data[$k]);
        }
        return $data;
    }

    public static function payload($event, $id, array $data) {
        return array(
            'event' => $event,
            'id' => $id !== null ? (int) $id : null,
            'data' => self::cleanData($data),
            'occurred_at' => date('c'),
            'source' => 'rise-crm',
        );
    }

    public static function sign($secret, $body) {
        return 'sha256=' . hash_hmac('sha256', $body, (string) $secret);
    }

    public static function verify($secret, $body, $signature) {
        return is_string($signature) && hash_equals(self::sign($secret, $body), $signature);
    }

    /** Seconds to wait before retry attempt N (1-based, after first failure). */
    public static function retryDelay($attempt) {
        $delays = array(60, 300, 1800, 7200, 43200); // 1m 5m 30m 2h 12h
        return isset($delays[$attempt - 1]) ? $delays[$attempt - 1] : null; // null = give up
    }

    public static function maxAttempts() {
        return 6; // initial try + 5 retries
    }

    /** Read a dot-path ("contact.email") out of a decoded payload. */
    public static function dig(array $payload, $path) {
        $cur = $payload;
        foreach (explode('.', (string) $path) as $part) {
            if (!is_array($cur) || !array_key_exists($part, $cur)) {
                return null;
            }
            $cur = $cur[$part];
        }
        return is_scalar($cur) ? $cur : null;
    }

    /**
     * Apply a mapping {target_field: payload.path} to a payload.
     * With an empty mapping, fall back to same-name fields plus a few
     * common aliases (name -> company_name/title).
     */
    public static function mapPayload(array $payload, array $mapping, array $allowedFields, array $steps = array()) {
        $out = array();
        if ($mapping) {
            foreach ($mapping as $target => $spec) {
                if (!in_array($target, $allowedFields, true)) {
                    continue;
                }
                $value = self::applyTransform($payload, $spec, $steps);
                if ($value !== null && $value !== '') {
                    $out[$target] = is_string($value) ? trim($value) : $value;
                }
            }
            return $out;
        }
        foreach ($allowedFields as $field) {
            $value = self::dig($payload, $field);
            if ($value !== null && $value !== '') {
                $out[$field] = is_string($value) ? trim($value) : $value;
            }
        }
        if (empty($out['company_name']) && in_array('company_name', $allowedFields, true)) {
            $name = self::dig($payload, 'name');
            if ($name) {
                $out['company_name'] = trim((string) $name);
            }
        }
        if (empty($out['title']) && in_array('title', $allowedFields, true)) {
            $name = self::dig($payload, 'name');
            if ($name) {
                $out['title'] = trim((string) $name);
            }
        }
        if (empty($out['description']) && in_array('description', $allowedFields, true)) {
            foreach (array('message', 'note', 'details') as $alias) {
                $value = self::dig($payload, $alias);
                if ($value) {
                    $out['description'] = trim((string) $value);
                    break;
                }
            }
        }
        return $out;
    }

    /** Incoming actions: action => [model, allowed fields, required, defaults]. */
    public static function incomingActions() {
        return array(
            'none' => null,
            'lead' => array(
                'model' => 'App\\Models\\Clients_model',
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'lead_status_id', 'lead_source_id', 'owner_id'),
                'required' => 'company_name',
                'defaults' => array('is_lead' => 1, 'type' => 'organization'),
            ),
            'client' => array(
                'model' => 'App\\Models\\Clients_model',
                'fields' => array('company_name', 'address', 'city', 'state', 'zip', 'country', 'website', 'phone', 'currency', 'vat_number', 'gst_number'),
                'required' => 'company_name',
                'defaults' => array('is_lead' => 0, 'type' => 'organization'),
            ),
            'task' => array(
                'model' => 'App\\Models\\Tasks_model',
                'fields' => array('title', 'description', 'project_id', 'assigned_to', 'deadline', 'start_date', 'status_id', 'priority_id', 'points', 'labels', 'milestone_id'),
                'required' => 'title',
                'defaults' => array(),
            ),
            'project' => array(
                'model' => 'App\\Models\\Projects_model',
                'fields' => array('title', 'description', 'client_id', 'start_date', 'deadline', 'price', 'labels', 'status'),
                'required' => 'title',
                'defaults' => array('project_type' => 'client_project', 'status' => 'open', 'client_id' => 0, 'estimate_id' => 0, 'order_id' => 0, 'starred_by' => ''),
            ),
            'ticket' => array(
                'model' => 'App\\Models\\Tickets_model',
                'fields' => array('title', 'client_id', 'project_id', 'ticket_type_id', 'assigned_to', 'status', 'labels'),
                'required' => 'title',
                'defaults' => array('status' => 'new', 'client_id' => 0),
            ),
        );
    }

    /** Only http/https targets; block cloud metadata endpoint. */
    public static function validTargetUrl($url) {
        $parts = parse_url((string) $url);
        if (!$parts || !in_array(isset($parts['scheme']) ? $parts['scheme'] : '', array('http', 'https'), true)) {
            return false;
        }
        if (empty($parts['host']) || $parts['host'] === '169.254.169.254' || $parts['host'] === 'metadata.google.internal') {
            return false;
        }
        return true;
    }

    /** Flatten a decoded payload into mappable leaf fields for the visual builder.
     *  Returns list of {path, type, sample}. Nested objects use dot paths;
     *  arrays of scalars use path.0 etc. Depth/size capped for safety. */
    public static function flattenPayload($payload, $prefix = '', $depth = 0) {
        $out = array();
        if (!is_array($payload) || $depth > 6) {
            return $out;
        }
        foreach ($payload as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix . '.' . $key;
            if (is_array($value) && $value) {
                $out = array_merge($out, self::flattenPayload($value, $path, $depth + 1));
            } else {
                $type = is_array($value) ? 'array' : (is_bool($value) ? 'boolean' : (is_int($value) || is_float($value) ? 'number' : ($value === null ? 'null' : 'string')));
                $sample = is_scalar($value) ? mb_substr((string) $value, 0, 80) : ($value === null ? 'null' : '[]');
                $out[] = array('path' => $path, 'type' => $type, 'sample' => $sample);
            }
            if (count($out) >= 200) { break; }
        }
        return array_slice($out, 0, 200);
    }

    /** Target CRM fields for an incoming action: field => human label. */
    public static function targetFields($action) {
        $labels = array(
            'company_name' => 'Company name', 'address' => 'Address', 'city' => 'City',
            'state' => 'State', 'zip' => 'ZIP / Postcode', 'country' => 'Country',
            'website' => 'Website', 'phone' => 'Phone', 'currency' => 'Currency',
            'vat_number' => 'VAT number', 'gst_number' => 'GST number',
            'lead_status_id' => 'Lead status ID', 'lead_source_id' => 'Lead source ID',
            'owner_id' => 'Owner ID', 'title' => 'Title', 'description' => 'Description',
            'project_id' => 'Project ID', 'assigned_to' => 'Assigned to (user ID)',
            'deadline' => 'Deadline', 'start_date' => 'Start date',
            'status_id' => 'Status ID', 'priority_id' => 'Priority ID',
            'points' => 'Points', 'labels' => 'Labels', 'milestone_id' => 'Milestone ID',
            'client_id' => 'Client ID (or earlier step)', 'price' => 'Price', 'ticket_type_id' => 'Ticket type ID', 'status' => 'Status',
        );
        $actions = self::incomingActions();
        if (!isset($actions[$action]) || !$actions[$action]) {
            return array();
        }
        $out = array();
        foreach ($actions[$action]['fields'] as $field) {
            $out[$field] = isset($labels[$field]) ? $labels[$field] : $field;
        }
        return $out;
    }

    /** Keep only valid {target: payload.path} pairs from the visual builder. */
    public static function sanitizeMapping($mapping, $action) {
        $allowed = array_keys(self::targetFields($action));
        $out = array();
        if (!is_array($mapping)) {
            return $out;
        }
        foreach ($mapping as $target => $spec) {
            if (!in_array($target, $allowed, true)) { continue; }
            if (is_array($spec)) {
                $clean = array();
                $path = isset($spec['path']) ? trim((string) $spec['path']) : '';
                if ($path !== '' && strlen($path) <= 200 && preg_match('/^[A-Za-z0-9_\-\.]+$/', $path)) {
                    $clean['path'] = $path;
                }
                if (isset($spec['default']) && (string) $spec['default'] !== '') {
                    $clean['default'] = mb_substr((string) $spec['default'], 0, 500);
                }
                if (!empty($spec['concat']) && is_array($spec['concat'])) {
                    $parts = array();
                    foreach ($spec['concat'] as $cp) {
                        $cp = trim((string) $cp);
                        if ($cp !== '' && preg_match('/^[A-Za-z0-9_\-\.]+$/', $cp)) { $parts[] = $cp; }
                    }
                    if ($parts) {
                        $clean['concat'] = array_slice($parts, 0, 6);
                        $clean['separator'] = isset($spec['separator']) ? mb_substr((string) $spec['separator'], 0, 10) : ' ';
                    }
                }
                if (isset($spec['expression']) && trim((string) $spec['expression']) !== '') {
                    $expr = self::sanitizeExpression((string) $spec['expression']);
                    if ($expr !== '') { $clean['expression'] = $expr; }
                }
                if (!empty($spec['from_step'])) {
                    $step = preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $spec['from_step']);
                    if ($step !== '') { $clean['from_step'] = $step; }
                }
                if ($clean) { $out[$target] = $clean; }
                continue;
            }
            $path = trim((string) $spec);
            if (strpos($path, '{{') !== false) {
                $expr = self::sanitizeExpression($path);
                if ($expr !== '') { $out[$target] = array('expression' => $expr); }
            } elseif ($path !== '' && strlen($path) <= 200
                && preg_match('/^[A-Za-z0-9_\-\.]+$/', $path)) {
                $out[$target] = $path;
            }
        }
        return $out;
    }

    /** Example incoming payload so mapping can be built before real data arrives. */
    public static function sampleIncomingPayload() {
        return array(
            'name' => 'Acme Ltd',
            'company_name' => 'Acme Ltd',
            'contact' => array('email' => 'hello@acme.example', 'phone' => '+8801700000000'),
            'phone' => '+8801700000000',
            'website' => 'https://acme.example',
            'address' => '12 Example Road', 'city' => 'Dhaka', 'country' => 'Bangladesh',
            'title' => 'New enquiry from website',
            'message' => 'We need a quote for your service.',
            'source' => 'website-form',
        );
    }

    /** Example outgoing payload for a given event (visual preview). */
    public static function sampleOutgoingPayload($event) {
        $entity = explode('.', (string) $event)[0];
        $data = array('id' => 123, 'title' => 'Example ' . $entity,
            'company_name' => 'Acme Ltd', 'status' => 'new',
            'created_at' => date('Y-m-d H:i:s'));
        if ($entity === 'payment') {
            $data = array('id' => 123, 'invoice_id' => 45, 'amount' => '500.00',
                'payment_date' => date('Y-m-d'), 'payment_method_id' => 1);
        }
        return self::payload($event, 123, $data);
    }

    /** Apply one mapping spec: "path" or {path, default, concat[], separator}. */
    public static function applyTransform(array $payload, $spec, array $steps = array()) {
        if (!is_array($spec)) {
            if (strpos((string) $spec, '{{') !== false) {
                return self::resolveExpression($payload, (string) $spec, $steps);
            }
            return self::dig($payload, (string) $spec);
        }
        if (!empty($spec['expression'])) {
            $value = self::resolveExpression($payload, (string) $spec['expression'], $steps);
            if (($value === null || $value === '') && isset($spec['default'])) {
                return $spec['default'];
            }
            return $value;
        }
        if (!empty($spec['from_step']) && isset($steps[$spec['from_step']])) {
            return $steps[$spec['from_step']];
        }
        if (!empty($spec['concat']) && is_array($spec['concat'])) {
            $parts = array();
            foreach ($spec['concat'] as $path) {
                $v = self::dig($payload, $path);
                if ($v !== null && $v !== '') { $parts[] = (string) $v; }
            }
            if ($parts) {
                return implode(isset($spec['separator']) ? (string) $spec['separator'] : ' ', $parts);
            }
        }
        $value = !empty($spec['path']) ? self::dig($payload, $spec['path']) : null;
        if (($value === null || $value === '') && isset($spec['default'])) {
            return $spec['default'];
        }
        return $value;
    }

    /** Conditions: list of {path, op, value}; ALL must pass. Ops:
     *  equals, not_equals, contains, exists, not_exists, gt, lt. */
    public static function evaluateConditions(array $payload, $conditions) {
        if (!is_array($conditions) || !$conditions) {
            return true;
        }
        foreach ($conditions as $c) {
            if (!is_array($c) || empty($c['path'])) { continue; }
            $actual = self::dig($payload, $c['path']);
            $op = isset($c['op']) ? $c['op'] : 'equals';
            $expected = isset($c['value']) ? (string) $c['value'] : '';
            switch ($op) {
                case 'exists': $ok = $actual !== null && $actual !== ''; break;
                case 'not_exists': $ok = $actual === null || $actual === ''; break;
                case 'not_equals': $ok = (string) $actual !== $expected; break;
                case 'contains': $ok = $actual !== null && stripos((string) $actual, $expected) !== false; break;
                case 'gt': $ok = is_numeric($actual) && is_numeric($expected) && $actual > $expected; break;
                case 'lt': $ok = is_numeric($actual) && is_numeric($expected) && $actual < $expected; break;
                default: $ok = (string) $actual === $expected;
            }
            if (!$ok) { return false; }
        }
        return true;
    }

    public static function sanitizeConditions($conditions) {
        $ops = array('equals', 'not_equals', 'contains', 'exists', 'not_exists', 'gt', 'lt');
        $out = array();
        if (!is_array($conditions)) { return $out; }
        foreach ($conditions as $c) {
            if (!is_array($c)) { continue; }
            $path = isset($c['path']) ? trim((string) $c['path']) : '';
            $op = isset($c['op']) && in_array($c['op'], $ops, true) ? $c['op'] : 'equals';
            if ($path !== '' && preg_match('/^[A-Za-z0-9_\-\.]+$/', $path)) {
                $out[] = array('path' => $path, 'op' => $op,
                    'value' => isset($c['value']) ? mb_substr((string) $c['value'], 0, 500) : '');
            }
            if (count($out) >= 10) { break; }
        }
        return $out;
    }

    /** Duplicate-detection fingerprint from a payload path (or whole payload). */
    public static function dedupeHash(array $payload, $path) {
        if ($path) {
            $v = self::dig($payload, $path);
            if ($v === null || $v === '') { return null; }
            return hash('sha256', (string) $v);
        }
        return hash('sha256', json_encode($payload));
    }

    /** Raw dot-path read (arrays allowed) — used for loop_path. */
    public static function digRaw(array $payload, $path) {
        $cur = $payload;
        foreach (explode('.', (string) $path) as $part) {
            if (!is_array($cur) || !array_key_exists($part, $cur)) { return null; }
            $cur = $cur[$part];
        }
        return $cur;
    }

    /** Sanitize a multi-action pipeline: ordered steps, each own
     *  type/mapping/conditions/transforms/loop. Keys unique slugs. */
    public static function sanitizeActions($actions) {
        $out = array(); $seen = array();
        if (!is_array($actions)) { return $out; }
        foreach ($actions as $i => $a) {
            if (!is_array($a)) { continue; }
            $type = isset($a['type']) ? (string) $a['type'] : 'none';
            if (!array_key_exists($type, self::incomingActions())) { continue; }
            $key = isset($a['key']) ? preg_replace('/[^A-Za-z0-9_\-]/', '', (string) $a['key']) : '';
            if ($key === '' || isset($seen[$key])) { $key = 'step' . ($i + 1); }
            while (isset($seen[$key])) { $key .= '_'; }
            $seen[$key] = true;
            $loop = isset($a['loop_path']) ? trim((string) $a['loop_path']) : '';
            if ($loop !== '' && !preg_match('/^[A-Za-z0-9_\-\.]+$/', $loop)) { $loop = ''; }
            $out[] = array(
                'key' => $key, 'type' => $type,
                'enabled' => !isset($a['enabled']) || (bool) $a['enabled'],
                'loop_path' => $loop,
                'mapping' => self::sanitizeMapping(isset($a['mapping']) && is_array($a['mapping']) ? $a['mapping'] : array(), $type),
                'conditions' => self::sanitizeConditions(isset($a['conditions']) ? $a['conditions'] : array()),
            );
            if (count($out) >= 20) { break; }
        }
        return $out;
    }


    /** n8n-style expression: {{ $json.contact.email }}, mixed text like
     *  "Lead from {{ $json.source }}", and {{ $steps.client }} for ids
     *  created by earlier pipeline steps. Unknown/missing -> empty.
     *  A lone expression keeps the raw scalar type (numbers stay numbers). */
    public static function resolveExpression(array $payload, $expression, array $steps = array()) {
        $expr = trim((string) $expression);
        $pattern = '/\{\{\s*\$(json|steps?)(?:\.([A-Za-z0-9_\-\.]+)|\[\s*[\'"]([^\'"]+)[\'"]\s*\])?\s*\}\}/';
        if (preg_match('/^' . substr($pattern, 1, -1) . '$/', $expr, $m)) {
            return self::expressionValue($payload, $m, $steps);
        }
        $out = preg_replace_callback($pattern, function ($m) use ($payload, $steps) {
            $v = self::expressionValue($payload, $m, $steps);
            return $v === null ? '' : (string) $v;
        }, $expr);
        // Any leftover {{ ... }} is not a supported expression: drop it.
        $out = preg_replace('/\{\{.*?\}\}/s', '', $out);
        return trim($out);
    }

    private static function expressionValue(array $payload, array $m, array $steps) {
        $root = $m[1];
        $path = isset($m[2]) && $m[2] !== '' ? $m[2] : (isset($m[3]) ? $m[3] : '');
        if ($root === 'json') {
            return $path === '' ? null : self::dig($payload, $path);
        }
        $key = explode('.', $path)[0];
        return isset($steps[$key]) ? $steps[$key] : null;
    }

    /** Keep an expression template safe: plain text + supported chips only. */
    public static function sanitizeExpression($expression) {
        $expr = mb_substr(trim((string) $expression), 0, 1000);
        $expr = preg_replace('/[<>]/', '', $expr);
        // Remove unsupported {{ ... }} blocks, keep supported chips.
        $expr = preg_replace_callback('/\{\{(.*?)\}\}/s', function ($m) {
            return preg_match('/^\s*\$(json|steps?)(?:\.[A-Za-z0-9_\-\.]+|\[\s*[\'"][^\'"]+[\'"]\s*\])?\s*$/', $m[1])
                ? '{{' . $m[1] . '}}' : '';
        }, $expr);
        return trim($expr);
    }

    /** Dry-run preview of a pipeline against a payload (no DB writes):
     *  per step the resolved record, condition result and problems.
     *  Earlier-step ids are shown as placeholders like "(client id)". */
    public static function previewPipeline(array $payload, array $actions) {
        $steps = array();
        $out = array();
        foreach (self::sanitizeActions($actions) as $action) {
            $key = $action['key']; $type = $action['type'];
            if (empty($action['enabled'])) {
                $out[] = array('key' => $key, 'type' => $type, 'status' => 'disabled', 'data' => array());
                continue;
            }
            if ($type === 'none') {
                $out[] = array('key' => $key, 'type' => $type, 'status' => 'logged', 'data' => array());
                continue;
            }
            $cfg = self::incomingActions()[$type];
            $items = array($payload);
            $loopCount = null;
            if (!empty($action['loop_path'])) {
                $raw = self::digRaw($payload, $action['loop_path']);
                if (!is_array($raw)) {
                    $out[] = array('key' => $key, 'type' => $type, 'status' => 'error',
                        'error' => 'loop_path "' . $action['loop_path'] . '" is not an array in payload', 'data' => array());
                    continue;
                }
                $loopCount = count($raw);
                $items = array_slice(array_values($raw), 0, 100);
                if (!$items) { $items = array(array()); }
            }
            $first = is_array($items[0]) ? array_merge($payload, $items[0]) : $payload;
            if (!self::evaluateConditions($first, $action['conditions'])) {
                $out[] = array('key' => $key, 'type' => $type, 'status' => 'skipped',
                    'message' => 'Conditions not matched', 'data' => array(), 'loop_count' => $loopCount);
                continue;
            }
            $data = self::mapPayload($first, $action['mapping'], $cfg['fields'], $steps);
            if (empty($data['client_id']) && in_array('client_id', $cfg['fields'], true)) {
                foreach (array('client', 'lead') as $t) {
                    if (!empty($steps[$t])) { $data['client_id'] = $steps[$t]; break; }
                }
            }
            if (empty($data['project_id']) && in_array('project_id', $cfg['fields'], true) && !empty($steps['project'])) {
                $data['project_id'] = $steps['project'];
            }
            $missing = empty($data[$cfg['required']]) ? $cfg['required'] : null;
            $out[] = array('key' => $key, 'type' => $type,
                'status' => $missing ? 'error' : 'would_create',
                'error' => $missing ? 'Missing required field: ' . $missing : null,
                'data' => array_merge($cfg['defaults'], $data), 'loop_count' => $loopCount);
            $steps[$key] = '(' . $key . ' id)';
            $steps[$type] = '(' . $type . ' id)';
        }
        return $out;
    }

    /** Pipeline for an endpoint row/array; legacy single action becomes
     *  a one-step pipeline (backward compatible). */
    public static function endpointActions($endpoint) {
        $get = function ($k) use ($endpoint) {
            if (is_array($endpoint)) { return isset($endpoint[$k]) ? $endpoint[$k] : null; }
            return isset($endpoint->$k) ? $endpoint->$k : null;
        };
        $raw = $get('actions');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (is_array($decoded) && $decoded) {
            $clean = self::sanitizeActions($decoded);
            if ($clean) { return $clean; }
        }
        $mapping = $get('mapping');
        $mapping = is_string($mapping) ? json_decode($mapping, true) : $mapping;
        return array(array(
            'key' => 'step1', 'type' => $get('action') ?: 'none', 'enabled' => true,
            'loop_path' => '',
            'mapping' => is_array($mapping) ? $mapping : array(),
            'conditions' => array(),
        ));
    }
}
