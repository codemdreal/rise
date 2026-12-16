<?php
namespace SipCalling\Controllers;
use App\Controllers\Security_Controller;
use SipCalling\Libraries\Store;

class Sip_calling extends Security_Controller {
    private $store;
    public function __construct() { parent::__construct(); $this->store = new Store(); $this->store->ensureInstalled(); }

    private function json($data, $status = 200) { return $this->response->setStatusCode($status)->setJSON($data); }
    private function body() { $b = json_decode((string) $this->request->getBody(), true); return is_array($b) ? $b : array(); }

    /** Returns [uid, access] or throws. */
    private function requireCaller() {
        $uid = $this->Users_model->login_user_id();
        if (!$uid) throw new \Exception('Please sign in first.');
        if (!$this->store->enabled()) throw new \Exception('Calling is disabled by the administrator.');
        $access = $this->Users_model->get_access_info($uid);
        if (!$access || $access->user_type !== 'staff') throw new \Exception('Calling is for team members only.');
        if (!$this->store->canCall($uid, $access)) throw new \Exception('You do not have calling permission. Ask your administrator.');
        return array((int) $uid, $access);
    }

    public function index() {
        try { list($uid, $access) = $this->requireCaller(); }
        catch (\Throwable $e) { app_redirect('forbidden'); }
        $trunk = $this->store->trunk(false);
        return $this->template->rander('SipCalling\Views\dialer', array(
            'login_user' => $this->Users_model->get_one($uid),
            'trunk' => $trunk,
            'logs' => $this->store->logs($uid, !empty($access->is_admin), 50),
            'is_admin' => !empty($access->is_admin),
        ));
    }

    /** Softphone config for a permitted user (password needed by JsSIP to register). */
    public function config() {
        try {
            list($uid, $access) = $this->requireCaller();
            $t = $this->store->trunk(true);
            return $this->json(array(
                'websocket_url' => $t['websocket_url'],
                'sip_uri' => $t['username'] && $t['domain'] ? 'sip:' . $t['username'] . '@' . $t['domain'] : '',
                'authorization_user' => $t['username'],
                'password' => $t['password'],
                'display_name' => $t['caller_id'],
                'domain' => $t['domain'],
                'stun' => $t['stun'],
                'codecs' => $t['codecs'],
                'dtmf' => $t['dtmf'],
                'channels' => $t['channels'],
                'registration' => $t['registration'],
                'configured' => (bool) ($t['websocket_url'] && $t['username'] && $t['password']),
            ));
        } catch (\Throwable $e) { return $this->json(array('error' => $e->getMessage()), 403); }
    }

    public function log_start() {
        try {
            list($uid) = $this->requireCaller(); $b = $this->body();
            $id = $this->store->logStart($uid, $b['direction'] ?? 'outbound', $b['number'] ?? '',
                $b['contact_name'] ?? '', $b['context_type'] ?? '', $b['context_id'] ?? 0);
            return $this->json(array('success' => true, 'id' => $id));
        } catch (\Throwable $e) { return $this->json(array('error' => $e->getMessage()), 400); }
    }
    public function log_end() {
        try {
            list($uid) = $this->requireCaller(); $b = $this->body();
            $this->store->logEnd($uid, $b['id'] ?? 0, $b['status'] ?? 'answered', $b['duration'] ?? 0,
                array_key_exists('note', $b) ? $b['note'] : null);
            return $this->json(array('success' => true));
        } catch (\Throwable $e) { return $this->json(array('error' => $e->getMessage()), 400); }
    }
    public function log_note() {
        try {
            list($uid, $access) = $this->requireCaller(); $b = $this->body();
            $this->store->logNote($uid, $b['id'] ?? 0, $b['note'] ?? '', !empty($access->is_admin));
            return $this->json(array('success' => true));
        } catch (\Throwable $e) { return $this->json(array('error' => $e->getMessage()), 400); }
    }

    /** AJAX tab inside client details. */
    public function client_tab($client_id = 0) {
        try { $this->requireCaller(); } catch (\Throwable $e) { return '<div class="p15">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>'; }
        $client = $this->Clients_model->get_one((int) $client_id);
        if (!$client || !empty($client->deleted)) return '<div class="p15">Client not found.</div>';
        $phone = isset($client->phone) ? $client->phone : '';
        return view('SipCalling\Views\tab', array(
            'name' => $client->company_name, 'phone' => $phone,
            'context_type' => 'client', 'context_id' => (int) $client_id,
            'logs' => $this->store->logsForContext('client', (int) $client_id),
        ));
    }
    /** AJAX tab inside lead details. */
    public function lead_tab($lead_id = 0) {
        try { $this->requireCaller(); } catch (\Throwable $e) { return '<div class="p15">' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>'; }
        $lead = $this->Clients_model->get_one((int) $lead_id);
        if (!$lead || !empty($lead->deleted)) return '<div class="p15">Lead not found.</div>';
        $phone = isset($lead->phone) ? $lead->phone : '';
        return view('SipCalling\Views\tab', array(
            'name' => $lead->company_name, 'phone' => $phone,
            'context_type' => 'lead', 'context_id' => (int) $lead_id,
            'logs' => $this->store->logsForContext('lead', (int) $lead_id),
        ));
    }
}
