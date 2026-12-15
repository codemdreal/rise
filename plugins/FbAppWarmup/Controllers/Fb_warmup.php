<?php

namespace FbAppWarmup\Controllers;

use App\Controllers\Security_Controller;
use FbAppWarmup\Libraries\Store;
use FbAppWarmup\Libraries\Warmup;

/**
 * FB App Warmup (admin only): manage MANY Meta apps; for each app,
 * select permissions and make the first/primary Graph API call for
 * every selected permission, so the ~24h permission-availability
 * clock starts. Routes: /fb_warmup (list), /fb_warmup/app/<id>.
 *
 * Secrets/tokens: App Secret shown masked only; the connected user
 * token is stored encrypted and never displayed or logged. Every
 * stored/displayed message passes through Warmup::redact().
 */
class Fb_warmup extends Security_Controller {

    private $store;

    public function __construct() {
        parent::__construct();
        if (!$this->login_user->is_admin) {
            app_redirect('forbidden');
        }
        $this->store = new Store();
        $this->store->ensureInstalled();
    }

    private function redirectUri() {
        return rtrim(base_url(), '/') . '/fb_warmup/callback';
    }

    /** Apps list with pagination (10/page default, selector). */
    public function index() {
        $perPage = (int) $this->request->getGet('per_page');
        $perPage = in_array($perPage, array(10, 25, 50, 100), true) ? $perPage : 10;
        $total = $this->store->countApps();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) $this->request->getGet('page')));
        return $this->template->rander('FbAppWarmup\Views\list', array(
            'apps' => $this->store->listApps($page, $perPage),
            'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage,
            'catalogue' => Warmup::catalogue(),
            'redirect_uri' => $this->redirectUri(),
            'message' => session()->getFlashdata('fb_warmup_message'),
            'error' => session()->getFlashdata('fb_warmup_error'),
        ));
    }

    /** Add a new app (name + App ID + Secret + permissions). */
    public function add() {
        $name = trim((string) $this->request->getPost('name'));
        $appId = trim((string) $this->request->getPost('app_id'));
        $secret = trim((string) $this->request->getPost('app_secret'));
        if ($appId === '' || $secret === '') {
            session()->setFlashdata('fb_warmup_error', 'App ID and App Secret are both required.');
            return redirect()->to(get_uri('fb_warmup'));
        }
        if ($name === '') {
            $name = 'App ' . $appId;
        }
        $id = $this->store->createApp($name, $appId, $secret,
            (array) $this->request->getPost('permissions'));
        session()->setFlashdata('fb_warmup_message',
            'App added. Next: connect your Facebook account, then make the first calls.');
        return redirect()->to(get_uri('fb_warmup/app/' . $id));
    }

    /** Per-app page: secret, permissions, connect, run, results. */
    public function app($id) {
        $app = $this->store->getApp($id);
        if (!$app) {
            app_redirect('fb_warmup');
        }
        return $this->template->rander('FbAppWarmup\Views\app', array(
            'app' => $app,
            'secret_masked' => Warmup::maskSecret($app->app_secret),
            'catalogue' => Warmup::catalogue(),
            'selected' => $this->store->selectedPermissions($app),
            'granted' => $this->store->grantedPermissions($app),
            'calls' => $this->store->recentCalls($app->id),
            'first_success' => $this->store->firstSuccessAt($app->id),
            'redirect_uri' => $this->redirectUri(),
            'message' => session()->getFlashdata('fb_warmup_message'),
            'error' => session()->getFlashdata('fb_warmup_error'),
        ));
    }

    /** Save name/App ID/secret/permissions from the per-app form. */
    private function saveFromPost($app) {
        $fields = array(
            'name' => substr(trim((string) $this->request->getPost('name')), 0, 120),
            'app_id' => trim((string) $this->request->getPost('app_id')),
            'selected_permissions' => json_encode(Warmup::filterSelected(
                (array) $this->request->getPost('permissions'))),
        );
        $secret = trim((string) $this->request->getPost('app_secret'));
        if ($secret !== '') {
            $fields['app_secret'] = $secret;
        }
        if ($this->request->getPost('clear_secret')) {
            $fields['app_secret'] = '';
        }
        // Changing the App ID invalidates the connected account.
        if ($fields['app_id'] !== (string) $app->app_id) {
            $fields['user_token_enc'] = '';
            $fields['fb_user_id'] = '';
            $fields['fb_user_name'] = '';
            $fields['connected_at'] = null;
            $fields['granted_permissions'] = '[]';
        }
        $this->store->updateApp($app->id, $fields);
        return $this->store->getApp($app->id);
    }

    public function save($id) {
        $app = $this->store->getApp($id);
        if (!$app) {
            app_redirect('fb_warmup');
        }
        $this->saveFromPost($app);
        session()->setFlashdata('fb_warmup_message', 'Saved.');
        return redirect()->to(get_uri('fb_warmup/app/' . $id));
    }

    public function delete($id) {
        $this->store->deleteApp($id);
        session()->setFlashdata('fb_warmup_message', 'App and its call history deleted.');
        return redirect()->to(get_uri('fb_warmup'));
    }

    /** Step 1: connect Facebook account with the selected scopes. */
    public function connect($id) {
        $app = $this->store->getApp($id);
        if (!$app) {
            app_redirect('fb_warmup');
        }
        $app = $this->saveFromPost($app); // connect with what's on screen
        if ($app->app_id === '' || $app->app_secret === '') {
            session()->setFlashdata('fb_warmup_error', 'Save the App ID and App Secret first.');
            return redirect()->to(get_uri('fb_warmup/app/' . $id));
        }
        $state = Warmup::newState();
        $session = \Config\Services::session();
        $session->set('fb_warmup_state', $state);
        $session->set('fb_warmup_app_record', (int) $app->id);
        return redirect()->to(Warmup::dialogUrl(
            $app->app_id, $this->redirectUri(), $state,
            $this->store->selectedPermissions($app)
        ));
    }

    /** OAuth callback: store the user token (encrypted), then run. */
    public function callback() {
        $session = \Config\Services::session();
        $expected = $session->get('fb_warmup_state');
        $recordId = (int) $session->get('fb_warmup_app_record');
        $session->remove('fb_warmup_state');
        $session->remove('fb_warmup_app_record');
        $app = $recordId ? $this->store->getApp($recordId) : null;
        if (!$app) {
            app_redirect('fb_warmup');
        }
        $back = get_uri('fb_warmup/app/' . $app->id);
        if ($this->request->getGet('error')) {
            session()->setFlashdata('fb_warmup_error', 'Facebook connection was cancelled.');
            return redirect()->to($back);
        }
        if (!Warmup::stateMatches($expected, $this->request->getGet('state'))) {
            session()->setFlashdata('fb_warmup_error', 'Session expired. Please connect again.');
            return redirect()->to($back);
        }
        $code = (string) $this->request->getGet('code');
        list($status, $body) = $this->http('GET', Warmup::graphUrl('/oauth/access_token?' . http_build_query(array(
            'client_id' => $app->app_id,
            'client_secret' => $app->app_secret,
            'redirect_uri' => $this->redirectUri(),
            'code' => $code,
        ))));
        $token = $this->tokenFrom($body);
        if (!$token) {
            $r = Warmup::parseResult($status, $body, array($app->app_secret));
            session()->setFlashdata('fb_warmup_error', 'Could not connect: ' . $r['message']);
            return redirect()->to($back);
        }
        // Exchange for a long-lived token (best effort).
        list(, $longBody) = $this->http('GET', Warmup::graphUrl('/oauth/access_token?' . http_build_query(array(
            'grant_type' => 'fb_exchange_token',
            'client_id' => $app->app_id,
            'client_secret' => $app->app_secret,
            'fb_exchange_token' => $token,
        ))));
        $longToken = $this->tokenFrom($longBody);
        if ($longToken) {
            $token = $longToken;
        }
        list(, $meBody) = $this->http('GET', Warmup::graphUrl('/me?fields=id,name'), $token);
        $me = json_decode((string) $meBody, true);
        list(, $permBody) = $this->http('GET', Warmup::graphUrl('/me/permissions'), $token);
        $this->store->updateApp($app->id, array(
            'user_token_enc' => $this->encryptToken($token),
            'fb_user_id' => isset($me['id']) ? (string) $me['id'] : '',
            'fb_user_name' => isset($me['name']) ? (string) $me['name'] : '',
            'connected_at' => date('Y-m-d H:i:s'),
            'granted_permissions' => json_encode(Warmup::grantedFromPermissions($permBody)),
        ));
        // Connected: immediately make the first calls for this app.
        $summary = $this->runApp($this->store->getApp($app->id));
        session()->setFlashdata('fb_warmup_message',
            'Facebook account connected. First calls made: ' . $summary);
        return redirect()->to($back);
    }

    public function disconnect($id) {
        $this->store->updateApp($id, array(
            'user_token_enc' => '', 'fb_user_id' => '', 'fb_user_name' => '',
            'connected_at' => null, 'granted_permissions' => '[]',
        ));
        session()->setFlashdata('fb_warmup_message', 'Facebook account disconnected for this app.');
        return redirect()->to(get_uri('fb_warmup/app/' . $id));
    }

    /** Step 2: make first calls for one app (also saves the form). */
    public function run($id) {
        $app = $this->store->getApp($id);
        if (!$app) {
            app_redirect('fb_warmup');
        }
        $app = $this->saveFromPost($app);
        $summary = $this->runApp($app);
        session()->setFlashdata('fb_warmup_message', 'First calls made: ' . $summary);
        return redirect()->to(get_uri('fb_warmup/app/' . $id));
    }

    /** Bulk: run first calls for every app that has ID + Secret. */
    public function run_all() {
        $ran = 0;
        $skipped = 0;
        $page = 1;
        do {
            $apps = $this->store->listApps($page, 100);
            foreach ($apps as $app) {
                if ($app->app_id === '' || $app->app_secret === '') {
                    $skipped++;
                    continue;
                }
                $this->runApp($app);
                $ran++;
            }
            $page++;
        } while (count($apps) === 100);
        session()->setFlashdata('fb_warmup_message',
            'Ran first calls for ' . $ran . ' app(s)' . ($skipped ? ', skipped ' . $skipped . ' without App ID/Secret' : '') . '.');
        return redirect()->to(get_uri('fb_warmup'));
    }

    /**
     * Execute the warmup for one app and record every result.
     * Returns a human summary like "14 ok, 2 failed, 1 skipped".
     */
    private function runApp($app) {
        $secrets = array($app->app_secret);
        $ok = 0; $failed = 0; $skipped = 0;

        // App access token via client_credentials.
        $appToken = null;
        if ($app->app_id !== '' && $app->app_secret !== '') {
            list($status, $body) = $this->http('GET', Warmup::graphUrl('/oauth/access_token?' . http_build_query(array(
                'client_id' => $app->app_id,
                'client_secret' => $app->app_secret,
                'grant_type' => 'client_credentials',
            ))));
            $appToken = $this->tokenFrom($body);
            if ($appToken) {
                $secrets[] = $appToken;
            } else {
                $r = Warmup::parseResult($status, $body, $secrets);
                $this->store->recordCall($app->id, $app->app_id, '(app token)',
                    '/oauth/access_token?grant_type=client_credentials', 'app', $r);
                $failed++;
            }
        }

        // App-token calls register the app itself.
        if ($appToken) {
            foreach (Warmup::appCalls($app->app_id) as $call) {
                list($status, $body) = $this->http('GET', Warmup::graphUrl($call['endpoint']), $appToken);
                $r = Warmup::parseResult($status, $body, $secrets);
                $this->store->recordCall($app->id, $app->app_id, $call['permission'],
                    $call['endpoint'], 'app', $r);
                $r['success'] ? $ok++ : $failed++;
            }
        }

        // Per-permission first calls need the connected user token:
        // most permissions only register after a user-token call.
        $userToken = $this->decryptToken($app->user_token_enc);
        if ($userToken) {
            $secrets[] = $userToken;
        }
        foreach ($this->store->selectedPermissions($app) as $perm) {
            $spec = Warmup::specFor($perm);
            if (!$userToken) {
                $this->store->recordCall($app->id, $app->app_id, $perm, $spec['endpoint'], 'user', array(
                    'success' => false, 'http_status' => 0,
                    'message' => 'Skipped: connect a Facebook account first — this permission only registers after a user-token call.',
                ));
                $skipped++;
                continue;
            }
            list($status, $body) = $this->http('GET', Warmup::graphUrl($spec['endpoint']), $userToken);
            $r = Warmup::parseResult($status, $body, $secrets);
            $this->store->recordCall($app->id, $app->app_id, $perm,
                $spec['endpoint'], 'user', $r);
            $r['success'] ? $ok++ : $failed++;
        }

        return $ok . ' ok, ' . $failed . ' failed' . ($skipped ? ', ' . $skipped . ' skipped (not connected)' : '') . '.';
    }

    private function tokenFrom($body) {
        $data = json_decode((string) $body, true);
        return is_array($data) && !empty($data['access_token'])
            ? (string) $data['access_token'] : null;
    }

    private function encryptToken($token) {
        try {
            return base64_encode(\Config\Services::encrypter()->encrypt($token));
        } catch (\Throwable $e) {
            return '';
        }
    }

    private function decryptToken($enc) {
        if (!$enc) {
            return null;
        }
        try {
            $plain = \Config\Services::encrypter()->decrypt(base64_decode((string) $enc));
            return $plain !== '' ? $plain : null;
        } catch (\Throwable $e) {
            return null; // key changed: admin reconnects
        }
    }

    /** GET JSON with Bearer token (token never in URL/logs). */
    private function http($method, $url, $bearer = null) {
        $headers = array('Accept: application/json');
        if ($bearer) {
            $headers[] = 'Authorization: Bearer ' . $bearer;
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 25,
            CURLOPT_HTTPHEADER => $headers,
        ));
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return array($status, $body === false ? '' : $body);
    }
}
