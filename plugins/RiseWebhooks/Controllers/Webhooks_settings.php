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
        $viewData = array(
            'incoming' => $this->store->listIncoming(),
            'outgoing' => $this->store->listOutgoing(),
            'incoming_log' => $this->store->recentIncomingLog(20),
            'deliveries' => $this->store->recentDeliveries(20),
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
