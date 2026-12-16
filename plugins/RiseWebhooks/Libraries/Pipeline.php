<?php

namespace RiseWebhooks\Libraries;

/**
 * Multi-action incoming pipeline runner. One webhook payload can create
 * many records in order (client -> project -> task -> ticket ...), each
 * step with its own mapping/conditions/transforms, optional array loop,
 * and linking to ids created by earlier steps (mapping {from_step:key}
 * or automatic client_id/project_id fill).
 */
class Pipeline {

    /** @return array{results:array, created:array} */
    public static function run($endpoint, array $payload) {
        $raw = is_array($endpoint) ? (isset($endpoint['actions']) ? $endpoint['actions'] : null)
            : (isset($endpoint->actions) ? $endpoint->actions : null);
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (is_array($decoded) && isset($decoded['nodes'])) {
            return self::runFlow($endpoint, $payload, Logic::sanitizeFlow($decoded));
        }
        return self::runActions($endpoint, $payload);
    }

    /** Graph execution: trigger -> nodes via wires; condition follows
     *  true/false branch; http sends outgoing request; cycle-safe. */
    public static function runFlow($endpoint, array $payload, array $flow) {
        $flow = Logic::sanitizeFlow($flow);
        $byKey = array();
        foreach ($flow['nodes'] as $n) { $byKey[$n['key']] = $n; }
        $outgoing = array();
        foreach ($flow['connections'] as $c) { $outgoing[$c['from']][] = $c; }
        $steps = array(); $created = array(); $results = array(); $visited = array();
        $queue = array();
        foreach ($flow['nodes'] as $n) { if (in_array($n['type'], array('trigger', 'event_trigger'), true)) { $queue[] = $n['key']; } }
        if (!$queue && $flow['nodes']) { $queue[] = $flow['nodes'][0]['key']; }
        $guard = 0;
        while ($queue && $guard++ < 100) {
            $key = array_shift($queue);
            if (isset($visited[$key]) || !isset($byKey[$key])) { continue; }
            $visited[$key] = true;
            $node = $byKey[$key]; $type = $node['type'];
            $follow = function ($port) use (&$queue, $outgoing, $key) {
                foreach ((isset($outgoing[$key]) ? $outgoing[$key] : array()) as $c) {
                    if ($port === null || $c['port'] === $port || $c['port'] === 'main') { $queue[] = $c['to']; }
                }
            };
            if (empty($node['enabled'])) {
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'disabled');
                continue;
            }
            if ($type === 'trigger' || $type === 'event_trigger') {
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'triggered');
                $follow(null); continue;
            }
            if ($type === 'condition') {
                $ok = Logic::evaluateConditions($payload, $node['conditions']);
                $results[] = array('key' => $key, 'type' => $type, 'status' => $ok ? 'true' : 'false');
                $follow($ok ? 'true' : 'false'); continue;
            }
            if ($type === 'transform') {
                $payload = Logic::applyTransformNode($payload, isset($node['config']) ? $node['config'] : array(), $steps);
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'transformed');
                $follow(null); continue;
            }
            if ($type === 'http') {
                $r = self::sendHttp($node, $payload, $steps);
                $results[] = $r;
                if ($r['status'] === 'sent') { $follow(null); }
                continue;
            }
            if ($type === 'none') {
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'logged');
                $follow(null); continue;
            }
            // Create node (with optional loop), same as pipeline step.
            $items = array($payload);
            if (!empty($node['loop_path'])) {
                $rawItems = Logic::digRaw($payload, $node['loop_path']);
                if (!is_array($rawItems)) {
                    $results[] = array('key' => $key, 'type' => $type, 'status' => 'error',
                        'error' => 'loop_path "' . $node['loop_path'] . '" is not an array in payload');
                    continue;
                }
                $items = array_slice(array_values($rawItems), 0, 100);
            }
            $anyCreated = false;
            foreach ($items as $idx => $item) {
                if (!is_array($item)) { $item = array('value' => $item); }
                $ctx = array_merge($payload, $item);
                if (!Logic::evaluateConditions($ctx, $node['conditions'])) {
                    $results[] = array('key' => $key, 'type' => $type, 'status' => 'skipped',
                        'index' => $idx, 'message' => 'Conditions not matched');
                    continue;
                }
                $r = self::createOne($endpoint, $node, $ctx, $steps, $created, $idx);
                $results[] = $r;
                if ($r['status'] === 'created') { $anyCreated = true; }
            }
            if ($anyCreated) { $follow(null); }
        }
        foreach ($flow['nodes'] as $n) {
            if (!isset($visited[$n['key']])) {
                $results[] = array('key' => $n['key'], 'type' => $n['type'], 'status' => 'not_reached');
            }
        }
        return array('results' => $results, 'created' => $created);
    }

    private static function sendHttp(array $node, array $payload, array $steps) {
        $key = $node['key'];
        $cfg = isset($node['config']) ? $node['config'] : array();
        $url = Logic::resolveExpression($payload, isset($cfg['url']) ? $cfg['url'] : '', $steps);
        if (!Logic::validTargetUrl($url)) {
            return array('key' => $key, 'type' => 'http', 'status' => 'error', 'error' => 'Invalid or missing URL');
        }
        $method = isset($cfg['method']) ? $cfg['method'] : 'POST';
        $bodyTpl = isset($cfg['body']) && trim((string) $cfg['body']) !== '' ? (string) $cfg['body'] : null;
        $body = $bodyTpl !== null ? (string) Logic::resolveExpression($payload, $bodyTpl, $steps)
            : json_encode($payload);
        $headers = array('Content-Type: application/json', 'X-Rise-Flow: ' . $key);
        $authType = isset($cfg['auth_type']) ? $cfg['auth_type'] : 'none';
        $cred = isset($cfg['auth_credential']) ? (string) $cfg['auth_credential'] : '';
        if ($authType === 'bearer' && $cred !== '') { $headers[] = 'Authorization: Bearer ' . $cred; }
        if ($authType === 'basic') { $headers[] = 'Authorization: Basic ' . base64_encode((isset($cfg['auth_username']) ? $cfg['auth_username'] : '') . ':' . $cred); }
        if ($authType === 'apikey' && $cred !== '') { $headers[] = (isset($cfg['auth_header']) ? $cfg['auth_header'] : 'X-Api-Key') . ': ' . $cred; }
        if ($authType === 'hmac' && $cred !== '') {
            $headers[] = (isset($cfg['auth_header']) ? $cfg['auth_header'] : 'X-Signature') . ': sha256=' . hash_hmac('sha256', $body, $cred);
        }
        foreach ((isset($cfg['headers']) && is_array($cfg['headers']) ? $cfg['headers'] : array()) as $hn => $hv) {
            $headers[] = $hn . ': ' . Logic::resolveExpression($payload, $hv, $steps);
        }
        $code = 0; $error = null;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers, CURLOPT_TIMEOUT => 15,
                CURLOPT_POSTFIELDS => in_array($method, array('GET', 'DELETE'), true) ? null : $body,
            ));
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $error = curl_error($ch) ?: null;
            curl_close($ch);
        } else {
            $ctx = stream_context_create(array('http' => array(
                'method' => $method, 'header' => implode("\r\n", $headers),
                'content' => in_array($method, array('GET', 'DELETE'), true) ? '' : $body,
                'timeout' => 15, 'ignore_errors' => true,
            )));
            @file_get_contents($url, false, $ctx);
            if (!empty($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
                $code = (int) $m[1];
            }
        }
        $ok = $code >= 200 && $code < 300;
        return array('key' => $key, 'type' => 'http', 'status' => $ok ? 'sent' : 'error',
            'http_code' => $code, 'error' => $ok ? null : ($error ?: ('HTTP ' . $code)));
    }

    private static function runActions($endpoint, array $payload) {
        $steps = array();   // key/type => last created id
        $created = array(); // key => [ids]
        $results = array();
        foreach (Logic::endpointActions($endpoint) as $action) {
            $key = $action['key']; $type = $action['type'];
            if (empty($action['enabled'])) {
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'disabled');
                continue;
            }
            if ($type === 'none') {
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'logged');
                continue;
            }
            $items = array($payload);
            if (!empty($action['loop_path'])) {
                $raw = Logic::digRaw($payload, $action['loop_path']);
                if (!is_array($raw)) {
                    $results[] = array('key' => $key, 'type' => $type, 'status' => 'error',
                        'error' => 'loop_path "' . $action['loop_path'] . '" is not an array in payload');
                    continue;
                }
                $items = array_slice(array_values($raw), 0, 100);
            }
            foreach ($items as $idx => $item) {
                if (!is_array($item)) { $item = array('value' => $item); }
                // Item fields win; root payload fields remain visible.
                $ctx = array_merge($payload, $item);
                if (!Logic::evaluateConditions($ctx, $action['conditions'])) {
                    $results[] = array('key' => $key, 'type' => $type, 'status' => 'skipped',
                        'index' => $idx, 'message' => 'Conditions not matched');
                    continue;
                }
                $results[] = self::createOne($endpoint, $action, $ctx, $steps, $created, $idx);
            }
        }
        return array('results' => $results, 'created' => $created);
    }

    private static function createOne($endpoint, array $action, array $ctx, array &$steps, array &$created, $idx) {
        $key = $action['key']; $type = $action['type'];
        $cfg = Logic::incomingActions()[$type];
        $data = Logic::mapPayload($ctx, $action['mapping'], $cfg['fields'], $steps);
        // Automatic linking from earlier steps when not mapped explicitly.
        if (empty($data['client_id']) && in_array('client_id', $cfg['fields'], true)) {
            foreach (array('client', 'lead') as $t) {
                if (!empty($steps[$t])) { $data['client_id'] = $steps[$t]; break; }
            }
        }
        if (empty($data['project_id']) && in_array('project_id', $cfg['fields'], true) && !empty($steps['project'])) {
            $data['project_id'] = $steps['project'];
        }
        if (empty($data[$cfg['required']])) {
            return array('key' => $key, 'type' => $type, 'status' => 'error', 'index' => $idx,
                'error' => 'Missing required field: ' . $cfg['required']);
        }
        $data = array_merge($cfg['defaults'], $data);
        $db = db_connect('default');
        $table = $db->getPrefix() . (($type === 'lead' || $type === 'client') ? 'clients' : $type . 's');
        try {
            $fields = $db->getFieldNames($table);
        } catch (\Throwable $e) {
            $fields = array();
        }
        if ($fields) {
            $data = array_intersect_key($data, array_flip($fields));
            $now = date('Y-m-d H:i:s');
            if (in_array('created_date', $fields, true)) { $data['created_date'] = $now; }
            if (in_array('created_at', $fields, true)) { $data['created_at'] = $now; }
            $createdBy = is_array($endpoint) ? (isset($endpoint['created_by']) ? $endpoint['created_by'] : null)
                : (isset($endpoint->created_by) ? $endpoint->created_by : null);
            if (in_array('created_by', $fields, true) && $createdBy) { $data['created_by'] = (int) $createdBy; }
        }
        try {
            $modelClass = $cfg['model'];
            $id = (new $modelClass())->ci_save($data);
        } catch (\Throwable $e) {
            return array('key' => $key, 'type' => $type, 'status' => 'error', 'index' => $idx,
                'error' => $e->getMessage());
        }
        if (!$id) {
            return array('key' => $key, 'type' => $type, 'status' => 'error', 'index' => $idx,
                'error' => 'Create returned no id');
        }
        $steps[$key] = (int) $id;
        $steps[$type] = (int) $id;
        $created[$key][] = (int) $id;
        return array('key' => $key, 'type' => $type, 'status' => 'created', 'index' => $idx, 'id' => (int) $id);
    }

    /** Short human summary for the receive log. */
    public static function summarize(array $results) {
        $parts = array();
        foreach ($results as $r) {
            $parts[] = $r['key'] . ':' . $r['type'] . '=' . $r['status']
                . (isset($r['id']) ? '#' . $r['id'] : '')
                . (!empty($r['error']) ? '(' . $r['error'] . ')' : '');
        }
        return substr(implode('; ', $parts), 0, 255);
    }
}
