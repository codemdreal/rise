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
