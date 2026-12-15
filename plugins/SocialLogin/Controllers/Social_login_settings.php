<?php

namespace SocialLogin\Controllers;

use App\Controllers\Security_Controller;
use SocialLogin\Libraries\SocialAuth;
use SocialLogin\Libraries\Store;

/**
 * Admin-only Social Login settings.
 * Route: /social_login_settings (linked from Settings sidebar via hook).
 * Secrets are stored in the plugin table and only ever shown masked;
 * submitting the form with a blank secret field keeps the stored secret.
 */
class Social_login_settings extends Security_Controller {

    private $store;

    public function __construct() {
        parent::__construct();
        if (!$this->login_user->is_admin) {
            app_redirect('forbidden');
        }
        $this->store = new Store();
        $this->store->ensureInstalled();
    }

    public function index() {
        $s = $this->store->all();
        return $this->template->rander('SocialLogin\Views\settings', array(
            'settings' => $s,
            'google_secret_masked' => SocialAuth::maskSecret($s['google_client_secret']),
            'facebook_secret_masked' => SocialAuth::maskSecret($s['facebook_client_secret']),
            'google_redirect_uri' => rtrim(base_url(), '/') . '/social_login/google/callback',
            'facebook_redirect_uri' => rtrim(base_url(), '/') . '/social_login/facebook/callback',
            'message' => session()->getFlashdata('social_login_message'),
            'login_user' => $this->login_user,
        ));
    }

    public function save() {
        foreach (array('google', 'facebook') as $p) {
            $this->store->set($p . '_enabled', $this->request->getPost($p . '_enabled') ? '1' : '0');
            $this->store->set($p . '_client_id', trim((string) $this->request->getPost($p . '_client_id')));
            $secret = trim((string) $this->request->getPost($p . '_client_secret'));
            if ($secret !== '') {
                $this->store->set($p . '_client_secret', $secret);
            }
            if ($this->request->getPost($p . '_clear_secret')) {
                $this->store->set($p . '_client_secret', '');
            }
        }
        $this->store->set('allow_new_users', $this->request->getPost('allow_new_users') ? '1' : '0');
        $this->store->set('new_user_type', $this->request->getPost('new_user_type') === 'staff' ? 'staff' : 'client');
        $this->store->set('require_connect', $this->request->getPost('require_connect') ? '1' : '0');
        $this->store->set('allowed_domains', trim((string) $this->request->getPost('allowed_domains')));
        session()->setFlashdata('social_login_message', 'Social Login settings saved.');
        return redirect()->to(get_uri('social_login_settings'));
    }
}
