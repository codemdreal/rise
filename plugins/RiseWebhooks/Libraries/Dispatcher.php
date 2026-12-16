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
            $deliveryId = $this->store->createDelivery($sub->id, $event, $json);
            $this->attempt($sub, $deliveryId, $event, $json, 1);
        }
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

    private function attempt($sub, $deliveryId, $event, $json, $attemptNo) {
        list($code, $body) = $this->post($sub, $deliveryId, $event, $json);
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

    private function post($sub, $deliveryId, $event, $json) {
        if (!Logic::validTargetUrl($sub->url)) {
            return array(0, 'Invalid target URL');
        }
        $headers = array(
            'Content-Type: application/json',
            'User-Agent: Rise-CRM-Webhooks/1.0',
            'X-Rise-Event: ' . $event,
            'X-Rise-Delivery: ' . (int) $deliveryId,
            'X-Rise-Signature: ' . Logic::sign($sub->secret, $json),
        );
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
            $ch = curl_init($sub->url);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $json,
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
            'method' => 'POST',
            'header' => implode("\r\n", $headers),
            'content' => $json,
            'timeout' => 10,
            'ignore_errors' => true,
            'follow_location' => 0,
        )));
        $body = @file_get_contents($sub->url, false, $ctx);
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
