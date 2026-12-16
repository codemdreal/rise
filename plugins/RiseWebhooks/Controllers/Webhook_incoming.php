<?php

namespace RiseWebhooks\Controllers;

use CodeIgniter\Controller;
use RiseWebhooks\Libraries\Logic;
use RiseWebhooks\Libraries\Pipeline;
use RiseWebhooks\Libraries\Store;

/**
 * Public incoming webhook receiver: POST /webhook/in/{token}
 * The token in the URL is the secret (only its hash is stored).
 * CSRF-exempt via app_filter_app_csrf_exclude_uris in index.php.
 * Payload: JSON object (form-encoded also accepted). The endpoint's
 * configured action pipeline maps payload fields to new lead/client/project/task/ticket records (multiple, linked),
 * or just logs the payload (action = none).
 */
class Webhook_incoming extends Controller {

    /** Facebook/Meta verification handshake:
     *  GET /webhook/in/{token}?hub.mode=subscribe&hub.verify_token=...&hub.challenge=...
     *  Echoes the challenge as plain text when the verify token matches
     *  the endpoint's Meta auth settings; 403 otherwise. */
    public function verify($token = '') {
        $store = new Store();
        $endpoint = $store->findIncomingByToken($token);
        if (!$endpoint || !$endpoint->enabled
            || (isset($endpoint->auth_type) ? $endpoint->auth_type : 'none') !== 'meta') {
            return $this->response->setStatusCode(403)
                ->setHeader('Content-Type', 'text/plain')->setBody('Forbidden');
        }
        $config = isset($endpoint->auth_config) ? json_decode((string) $endpoint->auth_config, true) : array();
        $challenge = Logic::metaVerifyChallenge($this->request->getGet(),
            is_array($config) ? $config : array());
        if ($challenge === null) {
            $store->logIncoming($endpoint->id, json_encode($this->request->getGet()),
                'Rejected: Meta verification failed', null, $this->request->getIPAddress());
            return $this->response->setStatusCode(403)
                ->setHeader('Content-Type', 'text/plain')->setBody('Verification failed');
        }
        $store->logIncoming($endpoint->id, json_encode($this->request->getGet()),
            'Meta verification handshake OK', null, $this->request->getIPAddress());
        return $this->response->setStatusCode(200)
            ->setHeader('Content-Type', 'text/plain')->setBody($challenge);
    }

    public function receive($token = '') {
        // Model ci_save() activity logging needs general/date_time helpers,
        // which App_Controller normally loads; this controller bypasses it.
        helper(array('general', 'date_time'));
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

        // Authorization (Bearer/Basic/API key/HMAC + IP allowlist).
        $authType = isset($endpoint->auth_type) ? $endpoint->auth_type : 'none';
        $authConfig = isset($endpoint->auth_config) ? json_decode((string) $endpoint->auth_config, true) : null;
        $reqHeaders = array();
        foreach ($this->request->headers() as $hn => $hv) {
            $reqHeaders[strtolower((string) $hn)] = method_exists($hv, 'getValueLine') ? $hv->getValueLine() : (string) $hv;
        }
        list($authOk, $authError) = Logic::verifyIncomingAuth($authType,
            is_array($authConfig) ? $authConfig : array(),
            isset($endpoint->auth_secret_hash) ? $endpoint->auth_secret_hash : null,
            $reqHeaders, $raw, $this->request->getIPAddress());
        if (!$authOk) {
            $store->logIncoming($endpoint->id, $raw, 'Rejected: ' . $authError, null, $this->request->getIPAddress());
            return $this->json(401, array('success' => false, 'error' => $authError));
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

        // Meta payloads carry entry[]: run the flow once per entry.
        $payloads = $authType === 'meta' ? Logic::expandMetaEntries($payload) : array($payload);
        $results = array(); $created = array();
        foreach ($payloads as $onePayload) {
            $run = Pipeline::run($endpoint, $onePayload);
            $results = array_merge($results, $run['results']);
            foreach ($run['created'] as $k => $ids) {
                $created[$k] = array_merge(isset($created[$k]) ? $created[$k] : array(), $ids);
            }
        }
        $firstId = null;
        foreach ($created as $ids) { if ($ids) { $firstId = $ids[0]; break; } }
        $store->logIncoming($endpoint->id, $raw, Pipeline::summarize($results), $firstId,
            $this->request->getIPAddress(), $headers, $dedupeHash);
        $anyCreated = (bool) $created;
        $anyError = false;
        foreach ($results as $r) { if ($r['status'] === 'error') { $anyError = true; } }
        $body = array('success' => $anyCreated || !$anyError, 'results' => $results, 'created' => $created);
        // Backward-compatible fields for legacy single-action endpoints.
        if (count($results) === 1) {
            $body['action'] = $results[0]['type'];
            if (isset($results[0]['id'])) { $body['id'] = $results[0]['id']; }
            if (!empty($results[0]['error'])) { $body['error'] = $results[0]['error']; }
        }
        // Meta retries anything that is not HTTP 200, so always ack 200 there.
        $status = $authType === 'meta' ? 200 : ($anyCreated ? 201 : ($anyError ? 422 : 200));
        return $this->json($status, $body);
    }

    private function json($status, array $body) {
        return $this->response->setStatusCode($status)
            ->setHeader('Content-Type', 'application/json')
            ->setBody(json_encode($body));
    }
}
