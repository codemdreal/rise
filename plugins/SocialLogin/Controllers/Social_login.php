<?php

namespace SocialLogin\Controllers;

use App\Controllers\App_Controller;
use SocialLogin\Libraries\SocialAuth;
use SocialLogin\Libraries\Store;

/**
 * "Login with Google / Facebook" OAuth2 authorization-code flow.
 * Routes: /social_login/<provider> and /social_login/<provider>/callback
 *
 * Security rules:
 * - CSRF state stored in session, single-use, constant-time compared.
 * - Google email must be email_verified; Facebook email comes from the
 *   Graph API with the user's own access token.
 * - Only an existing, active, login-enabled RISE user with that exact
 *   email is signed in. Multiple matches = refuse. No match = refuse,
 *   unless the admin explicitly enabled auto-creating new users.
 */
class Social_login extends App_Controller {

    private $store;

    public function __construct() {
        parent::__construct();
        $this->store = new Store();
        $this->store->ensureInstalled();
    }

    public function google() {
        return $this->start('google');
    }

    public function facebook() {
        return $this->start('facebook');
    }

    public function google_callback() {
        return $this->callback('google');
    }

    public function facebook_callback() {
        return $this->callback('facebook');
    }

    private function redirectUri($provider) {
        return rtrim(base_url(), '/') . '/social_login/' . $provider . '/callback';
    }

    private function start($provider) {
        if ($this->Users_model->login_user_id()) {
            app_redirect('dashboard/view');
        }
        $config = $this->store->providerConfig($provider);
        if (!$this->store->providerReady($provider)) {
            return $this->fail('Social login is not available right now.');
        }
        $state = SocialAuth::newState();
        $session = \Config\Services::session();
        $session->set('social_login_state_' . $provider, $state);
        $redirect = $this->request->getGet('redirect');
        if (SocialAuth::isSafeRedirect($redirect, base_url())) {
            $session->set('social_login_redirect', $redirect);
        } else {
            $session->remove('social_login_redirect');
        }
        return redirect()->to(SocialAuth::authorizeUrl(
            $provider, $config['client_id'], $this->redirectUri($provider), $state
        ));
    }

    private function callback($provider) {
        $session = \Config\Services::session();
        $expectedState = $session->get('social_login_state_' . $provider);
        $session->remove('social_login_state_' . $provider); // single-use
        $redirect = $session->get('social_login_redirect');
        $session->remove('social_login_redirect');

        if ($this->request->getGet('error')) {
            return $this->fail('Social login was cancelled.');
        }
        if (!SocialAuth::stateMatches($expectedState, $this->request->getGet('state'))) {
            return $this->fail('Social login session expired. Please try again.');
        }
        $code = (string) $this->request->getGet('code');
        if ($code === '' || !$this->store->providerReady($provider)) {
            return $this->fail('Social login is not available right now.');
        }

        $profile = $provider === 'google'
            ? $this->googleProfile($code)
            : $this->facebookProfile($code);
        if (!$profile || empty($profile['email'])) {
            return $this->fail('Could not get a verified email from ' . ucfirst($provider) . '.');
        }
        $email = SocialAuth::normalizeEmail($profile['email']);
        if (!$email) {
            return $this->fail('Could not get a verified email from ' . ucfirst($provider) . '.');
        }
        if (!SocialAuth::emailDomainAllowed($email, $this->store->get('allowed_domains'))) {
            return $this->fail('This email domain is not allowed to sign in here.');
        }

        $users = $this->findUsersByEmail($email);
        if (count($users) > 1) {
            return $this->fail('More than one account uses this email. Sign in with your password, or ask your administrator.');
        }
        if (count($users) === 1) {
            $user = $users[0];
            if (!$this->clientCanLogin($user)) {
                return $this->fail('This account cannot sign in. Ask your administrator.');
            }
            $this->store->recordLink($user->id, $provider, $profile['id'], $email);
            return $this->loginAs($user->id, $redirect);
        }

        // No matching account.
        if ($this->store->get('allow_new_users') !== '1') {
            return $this->fail('No account found for this email. Ask your administrator.');
        }
        $userId = $this->createUser($email, $profile['name']);
        if (!$userId) {
            return $this->fail('Could not create your account. Ask your administrator.');
        }
        $this->store->recordLink($userId, $provider, $profile['id'], $email);
        return $this->loginAs($userId, $redirect);
    }

    private function findUsersByEmail($email) {
        $db = db_connect('default');
        return $db->table($db->getPrefix() . 'users')
            ->select('id, user_type, client_id')
            ->where('email', $email)
            ->where('status', 'active')
            ->where('deleted', 0)
            ->where('disable_login', 0)
            ->get()->getResult();
    }

    /** Mirrors Users_model::_client_can_login for client contacts. */
    private function clientCanLogin($user) {
        if ($user->user_type !== 'client') {
            return true;
        }
        if (get_setting('disable_client_login')) {
            return false;
        }
        $db = db_connect('default');
        $row = $db->table($db->getPrefix() . 'clients')
            ->select('id')->where('id', (int) $user->client_id)
            ->where('deleted', 0)->get()->getRow();
        return (bool) $row;
    }

    private function createUser($email, $name) {
        list($firstName, $lastName) = SocialAuth::splitName($name, $email);
        $type = $this->store->get('new_user_type', 'client') === 'staff' ? 'staff' : 'client';
        $userData = clean_data(array(
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'user_type' => $type,
            'status' => 'active',
            'created_at' => get_current_utc_time(),
        ));
        // Random unusable password: social-login only until they reset it.
        $userData['password'] = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

        if ($type === 'staff') {
            $userData['role_id'] = '';
            $userId = $this->Users_model->ci_save($userData);
            if ($userId) {
                $this->Users_model->save_job_info(array(
                    'user_id' => $userId, 'salary' => 0, 'salary_term' => 0, 'date_of_hire' => '',
                ));
            }
            return $userId ?: null;
        }

        // Client: minimal clients row + primary contact, like Signup does.
        $clientId = $this->Clients_model->ci_save(clean_data(array(
            'company_name' => trim($firstName . ' ' . $lastName),
            'type' => 'person',
            'created_by' => 1,
        )));
        if (!$clientId) {
            return null;
        }
        $userData['client_id'] = $clientId;
        $userData['is_primary_contact'] = 1;
        $userData['client_permissions'] = 'all';
        $userId = $this->Users_model->ci_save($userData);
        return $userId ?: null;
    }

    private function loginAs($userId, $redirect) {
        $session = \Config\Services::session();
        $session->regenerate(true); // prevent session fixation
        $session->set('user_id', $userId);
        try {
            app_hooks()->do_action('app_hook_after_signin');
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', array('exception' => $ex));
        }
        if (SocialAuth::isSafeRedirect($redirect, base_url())) {
            return redirect()->to($redirect);
        }
        app_redirect('dashboard/view');
    }

    private function fail($message) {
        session()->setFlashdata('signin_validation_errors', array($message));
        app_redirect('signin');
    }

    // ---- Provider calls (server-side, curl, no external libraries) ----

    private function googleProfile($code) {
        $config = $this->store->providerConfig('google');
        $token = $this->httpJson('POST', 'https://oauth2.googleapis.com/token', array(
            'code' => $code,
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $this->redirectUri('google'),
            'grant_type' => 'authorization_code',
        ));
        if (empty($token['access_token'])) {
            return null;
        }
        $info = $this->httpJson('GET', 'https://openidconnect.googleapis.com/v1/userinfo', null, array(
            'Authorization: Bearer ' . $token['access_token'],
        ));
        if (!$info || empty($info['email'])) {
            return null;
        }
        $verified = $info['email_verified'] ?? false;
        if ($verified !== true && $verified !== 'true') {
            return null;
        }
        return array(
            'id' => (string) ($info['sub'] ?? ''),
            'email' => $info['email'],
            'name' => (string) ($info['name'] ?? ''),
        );
    }

    private function facebookProfile($code) {
        $config = $this->store->providerConfig('facebook');
        $token = $this->httpJson('GET', 'https://graph.facebook.com/v21.0/oauth/access_token?' . http_build_query(array(
            'client_id' => $config['client_id'],
            'client_secret' => $config['client_secret'],
            'redirect_uri' => $this->redirectUri('facebook'),
            'code' => $code,
        )));
        if (empty($token['access_token'])) {
            return null;
        }
        $info = $this->httpJson('GET', 'https://graph.facebook.com/me?fields=id,name,email&access_token=' . urlencode($token['access_token']));
        if (!$info || empty($info['email'])) {
            return null;
        }
        return array(
            'id' => (string) ($info['id'] ?? ''),
            'email' => $info['email'],
            'name' => (string) ($info['name'] ?? ''),
        );
    }

    private function httpJson($method, $url, $formFields = null, $headers = array()) {
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_HTTPHEADER => array_merge(array('Accept: application/json'), $headers),
        ));
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($formFields ?: array()));
        }
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($body === false || $status < 200 || $status >= 300) {
            return null;
        }
        $data = json_decode($body, true);
        return is_array($data) ? $data : null;
    }
}
