<?php

namespace RiseWebhooks\Controllers;

use CodeIgniter\Controller;
use RiseWebhooks\Libraries\Logic;
use RiseWebhooks\Libraries\Store;

/**
 * Public incoming webhook receiver: POST /webhook/in/{token}
 * The token in the URL is the secret (only its hash is stored).
 * CSRF-exempt via app_filter_app_csrf_exclude_uris in index.php.
 * Payload: JSON object (form-encoded also accepted). The endpoint's
 * configured action maps payload fields to a new lead/client/task/ticket,
 * or just logs the payload (action = none).
 */
class Webhook_incoming extends Controller {

    public function receive($token = '') {
        $store = new Store();
        $endpoint = $store->findIncomingByToken($token);
        if (!$endpoint) {
            return $this->json(401, array('success' => false, 'error' => 'Invalid webhook token'));
        }
        if (!$endpoint->enabled) {
            return $this->json(403, array('success' => false, 'error' => 'Webhook endpoint is disabled'));
        }

        $raw = (string) $this->request->getBody();
        $payload = json_decode($raw, true);
        if (!is_array($payload)) {
            $payload = $this->request->getPost();
            if (!is_array($payload) || !$payload) {
                $store->logIncoming($endpoint->id, $raw, 'Rejected: payload is not a JSON object', null, $this->request->getIPAddress());
                return $this->json(400, array('success' => false, 'error' => 'Payload must be a JSON object'));
            }
            $raw = json_encode($payload);
        }

        $headers = array();
        foreach ($this->request->headers() as $name => $header) {
            $headers[$name] = method_exists($header, 'getValueLine') ? $header->getValueLine() : (string) $header;
        }
        unset($headers['Cookie'], $headers['cookie']);
        $conditions = isset($endpoint->conditions) ? json_decode((string) $endpoint->conditions, true) : null;
        if (!Logic::evaluateConditions($payload, $conditions)) {
            $store->logIncoming($endpoint->id, $raw, 'Skipped: conditions not matched', null, $this->request->getIPAddress(), $headers);
            return $this->json(200, array('success' => true, 'action' => 'skipped', 'message' => 'Conditions not matched'));
        }
        $dedupeHash = Logic::dedupeHash($payload, isset($endpoint->dedupe_path) ? $endpoint->dedupe_path : null);
        if (!empty($endpoint->dedupe_path) && $store->isDuplicate($endpoint->id, $dedupeHash)) {
            $store->logIncoming($endpoint->id, $raw, 'Duplicate: already received', null, $this->request->getIPAddress(), $headers, $dedupeHash);
            return $this->json(200, array('success' => true, 'action' => 'duplicate', 'message' => 'Duplicate payload ignored'));
        }

        $action = $endpoint->action;
        $actions = Logic::incomingActions();
        if ($action === 'none' || !isset($actions[$action]) || !$actions[$action]) {
            $store->logIncoming($endpoint->id, $raw, 'Logged only (no action)', null, $this->request->getIPAddress(), $headers, $dedupeHash);
            return $this->json(200, array('success' => true, 'action' => 'none', 'message' => 'Payload received and logged'));
        }

        $cfg = $actions[$action];
        $mapping = json_decode((string) $endpoint->mapping, true);
        $data = Logic::mapPayload($payload, is_array($mapping) ? $mapping : array(), $cfg['fields']);
        if (empty($data[$cfg['required']])) {
            $store->logIncoming($endpoint->id, $raw, 'Rejected: missing required field ' . $cfg['required'], null, $this->request->getIPAddress(), $headers, $dedupeHash);
            return $this->json(422, array(
                'success' => false,
                'error' => 'Missing required field: ' . $cfg['required'],
                'hint' => 'Send it in the payload or fix the field mapping for this endpoint',
            ));
        }

        $data = array_merge($cfg['defaults'], $data);
        $now = date('Y-m-d H:i:s');
        $db = db_connect('default');
        $table = $db->getPrefix() . ($action === 'lead' || $action === 'client' ? 'clients' : $action . 's');
        $fields = $db->getFieldNames($table);
        if (in_array('created_date', $fields, true)) {
            $data['created_date'] = $now;
        }
        if (in_array('created_at', $fields, true)) {
            $data['created_at'] = $now;
        }
        if (in_array('created_by', $fields, true) && $endpoint->created_by) {
            $data['created_by'] = (int) $endpoint->created_by;
        }

        try {
            $modelClass = $cfg['model'];
            $model = new $modelClass();
            $id = $model->ci_save($data);
        } catch (\Throwable $e) {
            $store->logIncoming($endpoint->id, $raw, 'Error: ' . $e->getMessage(), null, $this->request->getIPAddress(), $headers, $dedupeHash);
            return $this->json(500, array('success' => false, 'error' => 'Could not create ' . $action));
        }
        if (!$id) {
            $store->logIncoming($endpoint->id, $raw, 'Error: create returned no id', null, $this->request->getIPAddress(), $headers, $dedupeHash);
            return $this->json(500, array('success' => false, 'error' => 'Could not create ' . $action));
        }

        $store->logIncoming($endpoint->id, $raw, 'Created ' . $action . ' #' . $id, $id, $this->request->getIPAddress(), $headers, $dedupeHash);
        return $this->json(201, array('success' => true, 'action' => $action, 'id' => (int) $id));
    }

    private function json($status, array $body) {
        return $this->response->setStatusCode($status)
            ->setHeader('Content-Type', 'application/json')
            ->setBody(json_encode($body));
    }
}
