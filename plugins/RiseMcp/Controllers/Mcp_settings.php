<?php

namespace RiseMcp\Controllers;

use App\Controllers\Security_Controller;
use RiseMcp\Libraries\Store;

/**
 * Admin-only MCP settings: tokens, allowlist, audit log.
 * Route: /mcp_settings (also linked from Settings sidebar via hook).
 */
class Mcp_settings extends Security_Controller {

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
            'tokens' => $this->store->listTokens(),
            'apps' => $this->store->connectedApps(),
            'admins' => $this->store->admins(),
            'allowlist' => $this->store->allowlist(),
            'audit' => $this->store->recentAudit(50),
            'new_token' => session()->getFlashdata('rise_mcp_new_token'),
            'message' => session()->getFlashdata('rise_mcp_message'),
            'login_user' => $this->login_user,
        );
        return $this->template->rander('RiseMcp\Views\settings', $viewData);
    }

    public function create_token() {
        $name = trim((string) $this->request->getPost('name'));
        $scope = $this->request->getPost('scope') === 'read_write' ? 'read_write' : 'read';
        $expiryDays = (int) $this->request->getPost('expiry_days');
        $expiresAt = $expiryDays > 0 ? date('Y-m-d H:i:s', strtotime('+' . $expiryDays . ' days')) : null;
        list($id, $plain) = $this->store->createToken(
            $this->login_user->id,
            $name !== '' ? $name : 'MCP token',
            $scope,
            $expiresAt
        );
        session()->setFlashdata('rise_mcp_new_token', $plain);
        session()->setFlashdata('rise_mcp_message', 'Token created. Copy it now — it will not be shown again.');
        return redirect()->to(get_uri('mcp_settings'));
    }

    public function revoke_token() {
        $id = (int) $this->request->getPost('token_id');
        if ($id) {
            $this->store->revokeToken($id);
            session()->setFlashdata('rise_mcp_message', 'Token revoked.');
        }
        return redirect()->to(get_uri('mcp_settings'));
    }

    public function disconnect_app() {
        $id = (int) $this->request->getPost('token_id');
        if ($id) {
            $this->store->disconnectApp($id);
            session()->setFlashdata('rise_mcp_message', 'App disconnected. Its access and refresh tokens are revoked.');
        }
        return redirect()->to(get_uri('mcp_settings'));
    }

    public function save_allowlist() {
        $ids = $this->request->getPost('allowlist');
        $this->store->saveAllowlist(is_array($ids) ? $ids : array());
        session()->setFlashdata('rise_mcp_message', 'Allowlist saved. Empty selection = all administrators may use MCP.');
        return redirect()->to(get_uri('mcp_settings'));
    }
}
