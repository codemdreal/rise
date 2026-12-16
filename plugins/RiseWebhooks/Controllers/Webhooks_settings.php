<?php

namespace RiseWebhooks\Controllers;

use App\Controllers\Security_Controller;
use RiseWebhooks\Libraries\Dispatcher;
use RiseWebhooks\Libraries\Logic;
use RiseWebhooks\Libraries\Store;

/**
 * Admin-only webhooks settings: incoming endpoints, outgoing
 * subscriptions, receive/delivery logs. Route: /webhooks_settings
 * (linked from Settings sidebar via hook in index.php).
 */
class Webhooks_settings extends Security_Controller {

    private $store;

    public function __construct() {
        parent::__construct();
        if (!$this->login_user->is_admin) {
            app_redirect('forbidden');
        }
        $this->store = new Store();
        $this->store->install(); // idempotent; covers manual plugin copy
    }

    public function index() {
        $incoming = $this->store->listIncoming();
        $payloadsByEndpoint = array();
        foreach ($incoming as $ep) {
            $payloadsByEndpoint[(int) $ep->id] = $this->store->incomingLogFor($ep->id, 10);
        }
        $targetFields = array();
        foreach (array('lead', 'client', 'task', 'ticket') as $act) {
            $targetFields[$act] = Logic::targetFields($act);
        }
        $outgoingSamples = array();
        foreach (Logic::events() as $event) {
            $outgoingSamples[$event] = Logic::sampleOutgoingPayload($event);
        }
        $viewData = array(
            'incoming' => $incoming,
            'payloads_by_endpoint' => $payloadsByEndpoint,
            'target_fields' => $targetFields,
            'sample_payload' => Logic::sampleIncomingPayload(),
            'outgoing_samples' => $outgoingSamples,
            'outgoing' => $this->store->listOutgoing(),
            'incoming_log' => $this->store->searchIncomingLog(trim((string) $this->request->getGet('q_in')), (int) $this->request->getGet('endpoint'), 50),
            'deliveries' => $this->store->searchDeliveries(trim((string) $this->request->getGet('q_out')), (string) $this->request->getGet('status'), (string) $this->request->getGet('event'), 50),
            'stats' => $this->store->stats(),
            'filters' => array('q_in' => (string) $this->request->getGet('q_in'), 'endpoint' => (int) $this->request->getGet('endpoint'),
                'q_out' => (string) $this->request->getGet('q_out'), 'status' => (string) $this->request->getGet('status'), 'event' => (string) $this->request->getGet('event')),
            'events' => Logic::events(),
            'actions' => array_keys(Logic::incomingActions()),
            'new_endpoint_url' => session()->getFlashdata('rise_webhooks_new_url'),
            'new_secret' => session()->getFlashdata('rise_webhooks_new_secret'),
            'message' => session()->getFlashdata('rise_webhooks_message'),
            'login_user' => $this->login_user,
        );
        return $this->template->rander('RiseWebhooks\\Views\\settings', $viewData);
    }

    private function done($message) {
        session()->setFlashdata('rise_webhooks_message', $message);
        return redirect()->to(get_uri('webhooks_settings'));
    }

    // ---- incoming -------------------------------------------------------

    public function create_incoming() {
        $name = trim((string) $this->request->getPost('name'));
        $action = (string) $this->request->getPost('action');
        if (!array_key_exists($action, Logic::incomingActions())) {
            $action = 'none';
        }
        $mappingRaw = trim((string) $this->request->getPost('mapping'));
        $mappingJson = null;
        if ($mappingRaw !== '') {
            $decoded = json_decode($mappingRaw, true);
            if (!is_array($decoded)) {
                return $this->done('Mapping must be a JSON object like {"company_name":"name","phone":"contact.phone"}. Endpoint not created.');
            }
            $mappingJson = json_encode($decoded);
        }
        list($id, $token) = $this->store->createIncoming(
            $name !== '' ? $name : 'Incoming webhook', $action, $mappingJson, $this->login_user->id
        );
        session()->setFlashdata('rise_webhooks_new_url', rtrim(base_url(), '/') . '/webhook/in/' . $token);
        return $this->done('Incoming endpoint created. Copy its URL now — the token is shown only once.');
    }

    public function toggle_incoming() {
        $this->store->setIncomingEnabled((int) $this->request->getPost('id'), (bool) $this->request->getPost('enabled'));
        return $this->done('Incoming endpoint updated.');
    }

    public function delete_incoming() {
        $this->store->deleteIncoming((int) $this->request->getPost('id'));
        return $this->done('Incoming endpoint deleted. Its URL no longer works.');
    }


    /** Visual mapping builder save (AJAX). Body: id, action, mapping{target:path}. */
    public function save_mapping() {
        $id = (int) $this->request->getPost('id');
        $action = (string) $this->request->getPost('action');
        if (!array_key_exists($action, Logic::incomingActions())) {
            return $this->jsonOut(422, array('success' => false, 'error' => 'Unknown action'));
        }
        if (!$this->store->getIncoming($id)) {
            return $this->jsonOut(404, array('success' => false, 'error' => 'Endpoint not found'));
        }
        $raw = $this->request->getPost('mapping');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $clean = Logic::sanitizeMapping(is_array($decoded) ? $decoded : array(), $action);
        $this->store->updateIncomingMapping($id, $clean ? json_encode($clean) : null, $action);
        return $this->jsonOut(200, array('success' => true, 'mapping' => $clean, 'action' => $action));
    }

    /** Capture-mode polling: newest payload for endpoint after a log id. */
    public function capture_status() {
        $id = (int) $this->request->getGet('id');
        $since = (int) $this->request->getGet('since');
        $row = $this->store->latestIncomingAfter($id, $since);
        if (!$row) {
            return $this->jsonOut(200, array('success' => true, 'found' => false));
        }
        $payload = json_decode((string) $row->payload, true);
        return $this->jsonOut(200, array(
            'success' => true, 'found' => true,
            'log_id' => (int) $row->id, 'result' => $row->result,
            'created_at' => $row->created_at,
            'payload' => is_array($payload) ? $payload : array(),
            'fields' => Logic::flattenPayload(is_array($payload) ? $payload : array()),
        ));
    }

    private function jsonOut($status, array $body) {
        return $this->response->setStatusCode($status)
            ->setHeader('Content-Type', 'application/json')
            ->setBody(json_encode($body));
    }


    /** Save conditions + dedupe path for an incoming endpoint (AJAX). */
    public function save_incoming_advanced() {
        $id = (int) $this->request->getPost('id');
        if (!$this->store->getIncoming($id)) {
            return $this->jsonOut(404, array('success' => false, 'error' => 'Endpoint not found'));
        }
        $raw = $this->request->getPost('conditions');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $conditions = Logic::sanitizeConditions(is_array($decoded) ? $decoded : array());
        $dedupe = trim((string) $this->request->getPost('dedupe_path'));
        if ($dedupe !== '' && !preg_match('/^[A-Za-z0-9_\-\.]+$/', $dedupe)) { $dedupe = ''; }
        $this->store->updateIncomingAdvanced($id, $conditions ? json_encode($conditions) : null, $dedupe);
        return $this->jsonOut(200, array('success' => true, 'conditions' => $conditions, 'dedupe_path' => $dedupe));
    }

    /** Save conditions + custom headers for an outgoing subscription (AJAX). */
    public function save_outgoing_advanced() {
        $id = (int) $this->request->getPost('id');
        if (!$this->store->getOutgoing($id)) {
            return $this->jsonOut(404, array('success' => false, 'error' => 'Subscription not found'));
        }
        $raw = $this->request->getPost('conditions');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        $conditions = Logic::sanitizeConditions(is_array($decoded) ? $decoded : array());
        $hraw = $this->request->getPost('custom_headers');
        $hdecoded = is_string($hraw) ? json_decode($hraw, true) : $hraw;
        $headers = array();
        if (is_array($hdecoded)) {
            foreach ($hdecoded as $name => $value) {
                if (preg_match('/^[A-Za-z0-9\-]+$/', (string) $name)) {
                    $headers[$name] = mb_substr(str_replace(array("\r", "\n"), '', (string) $value), 0, 500);
                }
            }
        }
        $this->store->updateOutgoingAdvanced($id, $conditions ? json_encode($conditions) : null,
            $headers ? json_encode($headers) : null);
        return $this->jsonOut(200, array('success' => true, 'conditions' => $conditions, 'custom_headers' => $headers));
    }

    public function replay_delivery() {
        list($ok, $code) = (new Dispatcher($this->store))->replay((int) $this->request->getPost('id'));
        return $this->done($ok ? 'Delivery replayed successfully (HTTP ' . $code . ').'
            : 'Replay failed (HTTP ' . ($code ?: 'no response') . '). It will retry automatically.');
    }

    /** Re-process a received payload through its endpoint action again. */
    public function replay_incoming() {
        $log = $this->store->getIncomingLog((int) $this->request->getPost('id'));
        if (!$log || !$log->endpoint_id) {
            return $this->done('Payload not found.');
        }
        $endpoint = $this->store->getIncoming($log->endpoint_id);
        $payload = json_decode((string) $log->payload, true);
        if (!$endpoint || !is_array($payload)) {
            return $this->done('Endpoint or payload missing; cannot replay.');
        }
        $actions = Logic::incomingActions();
        $action = $endpoint->action;
        if ($action === 'none' || empty($actions[$action])) {
            $this->store->logIncoming($endpoint->id, $log->payload, 'Replay: logged only', null, null);
            return $this->done('Payload replayed (log only).');
        }
        $cfg = $actions[$action];
        $mapping = json_decode((string) $endpoint->mapping, true);
        $data = Logic::mapPayload($payload, is_array($mapping) ? $mapping : array(), $cfg['fields']);
        if (empty($data[$cfg['required']])) {
            return $this->done('Replay failed: missing required field ' . $cfg['required'] . '. Fix the mapping first.');
        }
        $data = array_merge($cfg['defaults'], $data);
        $db = db_connect('default');
        $table = $db->getPrefix() . ($action === 'lead' || $action === 'client' ? 'clients' : $action . 's');
        $fields = $db->getFieldNames($table);
        if (in_array('created_date', $fields, true)) { $data['created_date'] = date('Y-m-d H:i:s'); }
        if (in_array('created_at', $fields, true)) { $data['created_at'] = date('Y-m-d H:i:s'); }
        if (in_array('created_by', $fields, true) && $endpoint->created_by) { $data['created_by'] = (int) $endpoint->created_by; }
        try {
            $modelClass = $cfg['model'];
            $id = (new $modelClass())->ci_save($data);
        } catch (\Throwable $e) {
            return $this->done('Replay failed: ' . $e->getMessage());
        }
        $this->store->logIncoming($endpoint->id, $log->payload, 'Replay: created ' . $action . ' #' . $id, $id, null);
        return $this->done('Payload replayed: created ' . $action . ' #' . $id . '.');
    }

    /** CSV export of incoming or delivery logs. */
    public function export_logs() {
        $type = (string) $this->request->getGet('type');
        $rows = $type === 'deliveries'
            ? $this->store->searchDeliveries('', '', '', 1000)
            : $this->store->searchIncomingLog('', 0, 1000);
        $out = fopen('php://temp', 'r+');
        if ($type === 'deliveries') {
            fputcsv($out, array('id', 'subscription_id', 'event', 'status', 'attempts', 'response_code', 'created_at', 'delivered_at', 'payload', 'response_body'));
            foreach ($rows as $r) {
                fputcsv($out, array($r->id, $r->subscription_id, $r->event, $r->status, $r->attempts, $r->response_code, $r->created_at, $r->delivered_at, $r->payload, $r->response_body));
            }
            $name = 'webhook-deliveries.csv';
        } else {
            fputcsv($out, array('id', 'endpoint_id', 'result', 'created_id', 'ip', 'created_at', 'payload'));
            foreach ($rows as $r) {
                fputcsv($out, array($r->id, $r->endpoint_id, $r->result, $r->created_id, $r->ip, $r->created_at, $r->payload));
            }
            $name = 'webhook-incoming.csv';
        }
        rewind($out);
        return $this->response->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setBody(stream_get_contents($out));
    }

    // ---- outgoing -------------------------------------------------------

    public function create_outgoing() {
        $name = trim((string) $this->request->getPost('name'));
        $url = trim((string) $this->request->getPost('url'));
        $events = $this->request->getPost('events');
        $events = is_array($events) ? array_values(array_intersect($events, Logic::events())) : array();
        if (!Logic::validTargetUrl($url)) {
            return $this->done('Target URL must be a valid http(s) URL. Subscription not created.');
        }
        if (!$events) {
            return $this->done('Pick at least one event. Subscription not created.');
        }
        list($id, $secret) = $this->store->createOutgoing(
            $name !== '' ? $name : 'Outgoing webhook', $url, $events, $this->login_user->id
        );
        session()->setFlashdata('rise_webhooks_new_secret', $secret);
        return $this->done('Subscription created. Use the signing secret below to verify X-Rise-Signature.');
    }

    public function toggle_outgoing() {
        $this->store->setOutgoingEnabled((int) $this->request->getPost('id'), (bool) $this->request->getPost('enabled'));
        return $this->done('Subscription updated.');
    }

    public function delete_outgoing() {
        $this->store->deleteOutgoing((int) $this->request->getPost('id'));
        return $this->done('Subscription and its delivery log deleted.');
    }

    public function test_outgoing() {
        list($ok, $code) = (new Dispatcher($this->store))->testPing((int) $this->request->getPost('id'));
        return $this->done($ok
            ? 'Test ping delivered (HTTP ' . $code . ').'
            : 'Test ping failed (HTTP ' . ($code ?: 'no response') . '). It will retry automatically — see delivery log.');
    }
}
