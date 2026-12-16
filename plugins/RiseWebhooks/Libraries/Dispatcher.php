<?php

namespace RiseWebhooks\Libraries;

/**
 * Outgoing delivery: fan an event out to matching subscriptions, POST
 * JSON with an HMAC-SHA256 signature, log every attempt, retry with
 * backoff (driven by RISE cron via app_hook_after_cron_run).
 */
class Dispatcher {

    private $store;

    public function __construct($store = null) {
        $this->store = $store ?: new Store();
    }

    /** Entry point from Crud_model hooks. Never throws into the CRM. */
    public function handleHook($kind, array $hook) {
        try {
            $table = isset($hook['table_without_prefix']) ? $hook['table_without_prefix'] : '';
            if (strpos($table, 'webhook_') === 0) {
                return; // never react to our own tables
            }
            $data = isset($hook['data']) && is_array($hook['data']) ? $hook['data'] : array();
            $id = isset($hook['id']) ? $hook['id'] : null;
            foreach (Logic::eventsForHook($kind, $table, $data) as $event) {
                $this->dispatch($event, $id, $data);
            }
        } catch (\Throwable $e) {
            log_message('error', '[RiseWebhooks] ' . $e->getMessage());
        }
    }

    public function dispatch($event, $id, array $data) {
        $payload = Logic::payload($event, $id, $data);
        $json = json_encode($payload);
        foreach ($this->store->subscriptionsFor($event) as $sub) {
            $conditions = isset($sub->conditions) ? json_decode((string) $sub->conditions, true) : null;
            if (!Logic::evaluateConditions($payload, $conditions)) {
                continue; // subscription filter did not match
            }
            $flowRaw = isset($sub->flow) ? json_decode((string) $sub->flow, true) : null;
            if (is_array($flowRaw) && !empty($flowRaw['nodes'])) {
                $this->runOutgoingFlow($sub, $event, $payload, Logic::sanitizeFlow($flowRaw));
                continue;
            }
            $deliveryId = $this->store->createDelivery($sub->id, $event, $json);
            $this->attempt($sub, $deliveryId, $event, $json, 1);
        }
    }

    /** Outgoing flow: event trigger -> condition -> transform -> HTTP
     *  node(s). Each HTTP node is a logged, retried delivery. */
    public function runOutgoingFlow($sub, $event, array $payload, array $flow) {
        $byKey = array();
        foreach ($flow['nodes'] as $n) { $byKey[$n['key']] = $n; }
        $outgoing = array();
        foreach ($flow['connections'] as $c) { $outgoing[$c['from']][] = $c; }
        $current = $payload; $visited = array(); $queue = array(); $results = array();
        foreach ($flow['nodes'] as $n) {
            if (in_array($n['type'], array('event_trigger', 'trigger'), true)) { $queue[] = $n['key']; }
        }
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
            if (empty($node['enabled'])) { $results[] = array('key' => $key, 'type' => $type, 'status' => 'disabled'); continue; }
            if ($type === 'event_trigger' || $type === 'trigger') {
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'triggered');
                $follow(null); continue;
            }
            if ($type === 'condition') {
                $ok = Logic::evaluateConditions($current, $node['conditions']);
                $results[] = array('key' => $key, 'type' => $type, 'status' => $ok ? 'true' : 'false');
                $follow($ok ? 'true' : 'false'); continue;
            }
            if ($type === 'transform') {
                $current = Logic::applyTransformNode($current, isset($node['config']) ? $node['config'] : array());
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'transformed');
                $follow(null); continue;
            }
            if ($type === 'none') {
                $results[] = array('key' => $key, 'type' => $type, 'status' => 'logged');
                $follow(null); continue;
            }
            if ($type === 'http') {
                $cfg = isset($node['config']) ? $node['config'] : array();
                $url = Logic::resolveExpression($current, isset($cfg['url']) ? $cfg['url'] : '');
                if (!is_string($url) || $url === '') { $url = $sub->url; }
                $bodyTpl = isset($cfg['body']) && trim((string) $cfg['body']) !== '' ? (string) $cfg['body'] : null;
                $body = $bodyTpl !== null ? (string) Logic::resolveExpression($current, $bodyTpl)
                    : json_encode($current);
                $deliveryId = $this->store->createDelivery($sub->id, $event, $body);
                list($ok, $code) = $this->attempt($sub, $deliveryId, $event, $body, 1,
                    array('url' => $url, 'method' => isset($cfg['method']) ? $cfg['method'] : 'POST',
                        'headers' => isset($cfg['headers']) ? $cfg['headers'] : array(),
                        'auth_type' => isset($cfg['auth_type']) ? $cfg['auth_type'] : 'none',
                        'auth_credential' => isset($cfg['auth_credential']) ? $cfg['auth_credential'] : '',
                        'auth_header' => isset($cfg['auth_header']) ? $cfg['auth_header'] : 'X-Api-Key',
                        'auth_username' => isset($cfg['auth_username']) ? $cfg['auth_username'] : ''));
                $results[] = array('key' => $key, 'type' => $type,
                    'status' => $ok ? 'sent' : 'error', 'http_code' => $code, 'delivery_id' => $deliveryId);
                if ($ok) { $follow(null); }
                continue;
            }
        }
        return $results;
    }

    /** Test ping to one subscription. Returns [ok, http code]. */
    public function testPing($subscriptionId) {
        $sub = $this->store->getOutgoing($subscriptionId);
        if (!$sub) {
            return array(false, 0);
        }
        $json = json_encode(Logic::payload('webhook.test', null, array(
            'message' => 'Test ping from Rise CRM webhooks',
            'subscription' => $sub->name,
        )));
        $deliveryId = $this->store->createDelivery($sub->id, 'webhook.test', $json);
        return $this->attempt($sub, $deliveryId, 'webhook.test', $json, 1);
    }

    /** Cron: retry due deliveries. */
    public function processRetries() {
        foreach ($this->store->dueRetries() as $delivery) {
            $sub = $this->store->getOutgoing($delivery->subscription_id);
            if (!$sub || !$sub->enabled) {
                $this->store->updateDelivery($delivery->id, array('status' => 'failed', 'next_retry_at' => null));
                continue;
            }
            $this->attempt($sub, $delivery->id, $delivery->event, $delivery->payload, (int) $delivery->attempts + 1);
        }
    }

    private function attempt($sub, $deliveryId, $event, $json, $attemptNo, $override = null) {
        list($code, $body) = $this->post($sub, $deliveryId, $event, $json, $override);
        $ok = $code >= 200 && $code < 300;
        $update = array(
            'attempts' => $attemptNo,
            'response_code' => $code ?: null,
            'response_body' => substr((string) $body, 0, 2000),
        );
        if ($ok) {
            $update['status'] = 'delivered';
            $update['delivered_at'] = date('Y-m-d H:i:s');
            $update['next_retry_at'] = null;
        } elseif ($attemptNo >= Logic::maxAttempts() || Logic::retryDelay($attemptNo) === null) {
            $update['status'] = 'failed';
            $update['next_retry_at'] = null;
        } else {
            $update['status'] = 'retrying';
            $update['next_retry_at'] = date('Y-m-d H:i:s', time() + Logic::retryDelay($attemptNo));
        }
        $this->store->updateDelivery($deliveryId, $update);
        return array($ok, $code);
    }

    private function post($sub, $deliveryId, $event, $json, $override = null) {
        $url = $override && !empty($override['url']) ? $override['url'] : $sub->url;
        $method = $override && !empty($override['method']) ? $override['method'] : 'POST';
        if (!Logic::validTargetUrl($url)) {
            return array(0, 'Invalid target URL');
        }
        $headers = array(
            'Content-Type: application/json',
            'User-Agent: Rise-CRM-Webhooks/1.0',
            'X-Rise-Event: ' . $event,
            'X-Rise-Delivery: ' . (int) $deliveryId,
            'X-Rise-Signature: ' . Logic::sign($sub->secret, $json),
        );
        if ($override) {
            $authType = isset($override['auth_type']) ? $override['auth_type'] : 'none';
            $cred = isset($override['auth_credential']) ? (string) $override['auth_credential'] : '';
            if ($authType === 'bearer' && $cred !== '') { $headers[] = 'Authorization: Bearer ' . $cred; }
            if ($authType === 'basic') { $headers[] = 'Authorization: Basic ' . base64_encode((isset($override['auth_username']) ? $override['auth_username'] : '') . ':' . $cred); }
            if ($authType === 'apikey' && $cred !== '') { $headers[] = (isset($override['auth_header']) ? $override['auth_header'] : 'X-Api-Key') . ': ' . $cred; }
            if ($authType === 'hmac' && $cred !== '') {
                $headers[] = (isset($override['auth_header']) ? $override['auth_header'] : 'X-Signature') . ': sha256=' . hash_hmac('sha256', $json, $cred);
            }
            foreach ((isset($override['headers']) && is_array($override['headers']) ? $override['headers'] : array()) as $hn => $hv) {
                if (preg_match('/^[A-Za-z0-9\-]+$/', (string) $hn)) {
                    $headers[] = $hn . ': ' . str_replace(array("\r", "\n"), '', (string) $hv);
                }
            }
        }
        $custom = isset($sub->custom_headers) ? json_decode((string) $sub->custom_headers, true) : null;
        if (is_array($custom)) {
            foreach ($custom as $name => $value) {
                if (preg_match('/^[A-Za-z0-9\-]+$/', (string) $name)) {
                    $headers[] = $name . ': ' . str_replace(array("\r", "\n"), '', (string) $value);
                }
            }
        }
        $this->store->updateDelivery($deliveryId, array('headers' => json_encode($headers)));
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, array(
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_POSTFIELDS => in_array($method, array('GET', 'DELETE'), true) ? null : $json,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 10,
                CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false,
            ));
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            if ($body === false) {
                $body = curl_error($ch);
            }
            curl_close($ch);
            return array($code, (string) $body);
        }
        $ctx = stream_context_create(array('http' => array(
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => in_array($method, array('GET', 'DELETE'), true) ? '' : $json,
            'timeout' => 10,
            'ignore_errors' => true,
            'follow_location' => 0,
        )));
        $body = @file_get_contents($url, false, $ctx);
        $code = 0;
        if (!empty($http_response_header) && preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
            $code = (int) $m[1];
        }
        return array($code, $body === false ? 'Request failed' : (string) $body);
    }

    /** Replay/resend one delivery now (resets attempt counter). */
    public function replay($deliveryId) {
        $delivery = $this->store->getDelivery($deliveryId);
        if (!$delivery) { return array(false, 0); }
        $sub = $this->store->getOutgoing($delivery->subscription_id);
        if (!$sub) { return array(false, 0); }
        return $this->attempt($sub, $delivery->id, $delivery->event, $delivery->payload, 1);
    }
}
