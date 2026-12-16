<?php

namespace RiseRestApi\Controllers;

use App\Controllers\Security_Controller;
use RiseRestApi\Libraries\Store;

/**
 * Admin-only REST API settings: enable/disable, token expiry, active
 * tokens + revoke, recent audit, endpoint summary.
 * Route: /rest_api_settings (also linked from Settings sidebar via hook).
 */
class Rest_api_settings extends Security_Controller {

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
            'enabled' => $this->store->isEnabled(),
            'expiry_days' => $this->store->expiryDays(),
            'tokens' => $this->store->listActiveTokens(),
            'audit' => $this->store->recentAudit(50),
            'message' => session()->getFlashdata('rise_rest_api_message'),
            'login_user' => $this->login_user,
        );
        return $this->template->rander('RiseRestApi\Views\settings', $viewData);
    }

    public function save() {
        $enabled = $this->request->getPost('enabled') ? '1' : '0';
        $days = (int) $this->request->getPost('expiry_days');
        if ($days < 1) {
            $days = Store::DEFAULT_EXPIRY_DAYS;
        }
        $this->store->saveSetting(Store::ENABLED_SETTING, $enabled);
        $this->store->saveSetting(Store::EXPIRY_DAYS_SETTING, (string) min(3650, $days));
        session()->setFlashdata('rise_rest_api_message',
            $enabled === '1' ? 'REST API settings saved. The API is enabled.'
                : 'REST API settings saved. The API is now disabled (503 for all calls).');
        return redirect()->to(get_uri('rest_api_settings'));
    }

    public function revoke_token() {
        $id = (int) $this->request->getPost('token_id');
        if ($id) {
            $this->store->revokeToken($id);
            session()->setFlashdata('rise_rest_api_message', 'Token revoked. That device must sign in again.');
        }
        return redirect()->to(get_uri('rest_api_settings'));
    }
}
