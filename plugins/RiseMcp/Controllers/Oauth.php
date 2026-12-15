<?php

namespace RiseMcp\Controllers;

use CodeIgniter\Controller;
use RiseMcp\Libraries\OAuth as OAuthLib;
use RiseMcp\Libraries\Store;

/**
 * OAuth 2.1 authorization server for the Rise MCP endpoint.
 *
 * Lets MCP clients (ChatGPT, Claude, Gemini, …) connect with just the
 * /mcp URL: discovery documents, dynamic client registration, an
 * admin-only consent screen (RISE session), PKCE authorization-code
 * flow with rotating refresh tokens, and revocation. Manual bearer
 * tokens keep working as a fallback.
 */
class Oauth extends Controller {

    private $store;

    public function __construct() {
        $this->store = new Store();
        $this->store->ensureInstalled();
    }

    /** scheme://host, no trailing slash, no index.php segment. */
    private function base() {
        $base = rtrim(base_url(), '/');
        if (substr($base, -10) === '/index.php') {
            $base = substr($base, 0, -10);
        }
        return $base;
    }

    private function json($data, $status = 200) {
        return $this->response->setStatusCode($status)
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Cache-Control', 'no-store')
            ->setHeader('Pragma', 'no-cache')
            ->setContentType('application/json')
            ->setBody(json_encode($data, JSON_UNESCAPED_SLASHES));
    }

    public function cors() {
        return $this->response->setStatusCode(204)
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->setHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type')
            ->setBody('');
    }

    // ---- discovery --------------------------------------------------------

    public function protected_resource() {
        return $this->json(OAuthLib::protectedResourceMetadata($this->base()));
    }

    public function authorization_server() {
        return $this->json(OAuthLib::authorizationServerMetadata($this->base()));
    }

    // ---- dynamic client registration ---------------------------------------

    public function register() {
        $data = json_decode((string) $this->request->getBody(), true);
        $result = OAuthLib::validateRegistration($data);
        if (!empty($result['error'])) {
            return $this->json($result, 400);
        }
        $registered = $this->store->registerClient(
            $result['client'], $this->request->getIPAddress()
        );
        if (!empty($registered['error'])) {
            return $this->json($registered, 429);
        }
        list($client, $secret) = $registered;
        $response = array(
            'client_id' => $client->client_id,
            'client_id_issued_at' => strtotime($client->created_at),
            'client_name' => $client->client_name,
            'redirect_uris' => json_decode($client->redirect_uris, true),
            'grant_types' => explode(' ', $client->grant_types),
            'response_types' => explode(' ', $client->response_types),
            'token_endpoint_auth_method' => $client->token_endpoint_auth_method,
        );
        if ($secret) {
            $response['client_secret'] = $secret;
            $response['client_secret_expires_at'] = 0;
        }
        return $this->json($response, 201);
    }

    // ---- authorize / consent ------------------------------------------------

    private function loginUserId() {
        return model('App\Models\Users_model', false)->login_user_id();
    }

    private function messagePage($title, $message, $status = 400) {
        return $this->response->setStatusCode($status)
            ->setContentType('text/html')
            ->setBody(view('RiseMcp\Views\oauth_message', array(
                'title' => $title, 'message' => $message,
            )));
    }

    public function authorize() {
        $params = strtoupper($this->request->getMethod()) === 'POST'
            ? $this->request->getPost() : $this->request->getGet();
        $client = $this->store->findClient(
            isset($params['client_id']) ? $params['client_id'] : null
        );
        $validated = OAuthLib::validateAuthorizeParams($params, $client);
        if (!empty($validated['error'])) {
            if (!empty($validated['redirectable'])) {
                $query = array('error' => $validated['error'],
                    'error_description' => $validated['error_description']);
                if (!empty($params['state'])) {
                    $query['state'] = $params['state'];
                }
                return redirect()->to(OAuthLib::redirectWith($params['redirect_uri'], $query));
            }
            return $this->messagePage('Connection request invalid',
                $validated['error_description'] . '. Please start again from your AI client.');
        }
        $p = $validated['params'];

        $userId = $this->loginUserId();
        if (!$userId) {
            // Sign in first, then come back to this exact authorize URL
            // (Security_Controller would drop the query string, so the
            // return URL is built here).
            $return = $this->base() . '/oauth/authorize?'
                . http_build_query($this->request->getGet());
            return redirect()->to(
                $this->base() . '/signin?redirect=' . urlencode($return)
            );
        }
        $denied = $this->store->eligibilityErrorForUser($userId);
        if ($denied) {
            return $this->messagePage('Access denied', $denied, 403);
        }
        $user = $this->store->userById($userId);

        if (strtoupper($this->request->getMethod()) !== 'POST') {
            return $this->response->setContentType('text/html')
                ->setBody(view('RiseMcp\Views\consent', array(
                    'client' => $client,
                    'user' => $user,
                    'params' => $p,
                    'raw' => $params,
                    'action' => $this->base() . '/oauth/authorize',
                )));
        }

        $decision = $this->request->getPost('decision');
        if ($decision !== 'approve') {
            $query = array('error' => 'access_denied',
                'error_description' => 'The administrator denied the request');
            if ($p['state'] !== null) {
                $query['state'] = $p['state'];
            }
            return redirect()->to(OAuthLib::redirectWith($p['redirect_uri'], $query));
        }
        $chosen = $this->request->getPost('scope_choice') === 'read_write'
            ? 'read_write' : 'read';
        if (!OAuthLib::scopeWithinRequest($chosen, $p['requested_write'])) {
            $chosen = 'read';
        }
        $code = $this->store->createAuthCode(
            $p['client_id'], $userId, $p['redirect_uri'], $chosen, $p['code_challenge']
        );
        $query = array('code' => $code);
        if ($p['state'] !== null) {
            $query['state'] = $p['state'];
        }
        return redirect()->to(OAuthLib::redirectWith($p['redirect_uri'], $query));
    }

    // ---- token --------------------------------------------------------------

    /** Form body, JSON body fallback, Basic or body client auth. */
    private function tokenRequest() {
        $params = $this->request->getPost();
        if (!$params) {
            $json = json_decode((string) $this->request->getBody(), true);
            $params = is_array($json) ? $json : array();
        }
        $clientId = isset($params['client_id']) ? (string) $params['client_id'] : null;
        $secret = isset($params['client_secret']) ? (string) $params['client_secret'] : null;
        $basic = $this->request->getHeaderLine('Authorization');
        if (preg_match('/^Basic\s+(.+)$/i', trim($basic), $m)) {
            $decoded = base64_decode($m[1], true);
            if ($decoded !== false && strpos($decoded, ':') !== false) {
                list($basicId, $basicSecret) = explode(':', $decoded, 2);
                $clientId = urldecode($basicId);
                $secret = urldecode($basicSecret);
            }
        }
        return array($params, $clientId, $secret);
    }

    public function token() {
        list($params, $clientId, $secret) = $this->tokenRequest();
        $grant = isset($params['grant_type']) ? (string) $params['grant_type'] : '';
        if (!in_array($grant, array('authorization_code', 'refresh_token'), true)) {
            return $this->json(OAuthLib::oauthError('unsupported_grant_type',
                'Supported grants: authorization_code, refresh_token'), 400);
        }
        $client = $this->store->findClient($clientId);
        if (!$client || !$this->store->verifyClientAuth($client, $secret)) {
            return $this->json(OAuthLib::oauthError('invalid_client',
                'Client authentication failed'), 401);
        }

        if ($grant === 'authorization_code') {
            $code = $this->store->redeemAuthCode(
                isset($params['code']) ? (string) $params['code'] : null,
                $client->client_id,
                isset($params['redirect_uri']) ? (string) $params['redirect_uri'] : null,
                isset($params['code_verifier']) ? (string) $params['code_verifier'] : null
            );
            if (is_array($code) && !empty($code['error'])) {
                return $this->json($code, 400);
            }
            return $this->json($this->store->issueOAuthTokens(
                $client, $code->user_id, $code->scope
            ));
        }

        $tokens = $this->store->refreshOAuthTokens(
            isset($params['refresh_token']) ? (string) $params['refresh_token'] : null,
            $client
        );
        if (!empty($tokens['error'])) {
            return $this->json($tokens, 400);
        }
        return $this->json($tokens);
    }

    // ---- revoke ---------------------------------------------------------------

    public function revoke() {
        list($params, $clientId, $secret) = $this->tokenRequest();
        $client = $this->store->findClient($clientId);
        if ($client && !$this->store->verifyClientAuth($client, $secret)) {
            return $this->json(OAuthLib::oauthError('invalid_client',
                'Client authentication failed'), 401);
        }
        $this->store->revokeOAuthToken(
            isset($params['token']) ? (string) $params['token'] : null
        );
        // RFC 7009: success even when the token was already invalid.
        return $this->json(new \stdClass());
    }
}
