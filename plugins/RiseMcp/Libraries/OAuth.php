<?php

namespace RiseMcp\Libraries;

/**
 * OAuth 2.1 authorization-server logic for the Rise MCP plugin.
 *
 * Framework-free on purpose (like Server): discovery documents, dynamic
 * client registration validation, authorize-parameter validation, PKCE and
 * scope mapping are pure functions so tests/run_tests.php can exercise them
 * without CodeIgniter or a database. Persistence lives in Store, HTTP glue
 * in Controllers\Oauth.
 *
 * Scopes: "read" and "read_write" (same names as manual bearer tokens).
 * Aliases mcp:read / mcp:write / write are accepted and normalised.
 * "offline_access" is accepted and ignored — a refresh token is always
 * issued. Anything else is invalid_scope.
 */
class OAuth {

    const SCOPES = array('read', 'read_write');
    const ACCESS_TOKEN_TTL = 3600;          // 1 hour
    const REFRESH_TOKEN_TTL = 2592000;      // 30 days
    const AUTH_CODE_TTL = 600;              // 10 minutes
    const REGISTRATION_LIMIT_PER_HOUR = 20; // per IP

    // ---- discovery ------------------------------------------------------

    /** $base = scheme://host with no trailing slash and no index.php. */
    public static function protectedResourceMetadata($base) {
        return array(
            'resource' => $base . '/mcp',
            'authorization_servers' => array($base),
            'bearer_methods_supported' => array('header'),
            'scopes_supported' => self::SCOPES,
            'resource_name' => 'Rise CRM MCP',
        );
    }

    public static function authorizationServerMetadata($base) {
        return array(
            'issuer' => $base,
            'authorization_endpoint' => $base . '/oauth/authorize',
            'token_endpoint' => $base . '/oauth/token',
            'registration_endpoint' => $base . '/oauth/register',
            'revocation_endpoint' => $base . '/oauth/revoke',
            'response_types_supported' => array('code'),
            'grant_types_supported' => array('authorization_code', 'refresh_token'),
            'code_challenge_methods_supported' => array('S256'),
            'token_endpoint_auth_methods_supported' => array('none', 'client_secret_post', 'client_secret_basic'),
            'revocation_endpoint_auth_methods_supported' => array('none', 'client_secret_post', 'client_secret_basic'),
            'scopes_supported' => self::SCOPES,
        );
    }

    public static function wwwAuthenticate($base) {
        return 'Bearer resource_metadata="' . $base . '/.well-known/oauth-protected-resource"';
    }

    // ---- scopes ---------------------------------------------------------

    /**
     * Parse a scope string. Returns
     * ['valid'=>bool, 'scope'=>'read'|'read_write', 'requested_write'=>bool]
     * No scope requested defaults to read_write (consent screen lets the
     * admin downgrade to read-only before approving).
     */
    public static function parseScope($scopeString) {
        if ($scopeString === null || trim((string) $scopeString) === '') {
            return array('valid' => true, 'scope' => 'read_write', 'requested_write' => true);
        }
        $write = false;
        $read = false;
        foreach (preg_split('/\s+/', trim((string) $scopeString)) as $scope) {
            switch ($scope) {
                case 'read':
                case 'mcp:read':
                    $read = true;
                    break;
                case 'read_write':
                case 'write':
                case 'mcp:write':
                    $write = true;
                    $read = true;
                    break;
                case 'offline_access':
                    break; // refresh token is always issued
                default:
                    return array('valid' => false, 'scope' => 'read', 'requested_write' => false);
            }
        }
        if (!$read && !$write) {
            // e.g. only offline_access was requested
            return array('valid' => true, 'scope' => 'read_write', 'requested_write' => true);
        }
        return array(
            'valid' => true,
            'scope' => $write ? 'read_write' : 'read',
            'requested_write' => $write,
        );
    }

    /** A chosen scope must not exceed what was requested. */
    public static function scopeWithinRequest($chosen, $requestedWrite) {
        if ($chosen === 'read') {
            return true;
        }
        return $chosen === 'read_write' && $requestedWrite;
    }

    // ---- dynamic client registration ------------------------------------

    public static function isValidRedirectUri($uri) {
        if (!is_string($uri) || $uri === '' || preg_match('/\s/', $uri)) {
            return false;
        }
        $parts = parse_url($uri);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }
        if (isset($parts['fragment']) || isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        $scheme = strtolower($parts['scheme']);
        if ($scheme === 'https') {
            return true;
        }
        if ($scheme === 'http') {
            $host = strtolower(trim($parts['host'], '[]'));
            return in_array($host, array('localhost', '127.0.0.1', '::1'), true);
        }
        return false;
    }

    /**
     * Validate an RFC 7591 registration request.
     * Returns ['error'=>..., 'error_description'=>...] or
     * ['client'=>[client_name, redirect_uris, grant_types, response_types,
     *             token_endpoint_auth_method]]
     */
    public static function validateRegistration($data) {
        if (!is_array($data)) {
            return self::oauthError('invalid_client_metadata', 'Request body must be a JSON object');
        }
        $redirectUris = isset($data['redirect_uris']) ? $data['redirect_uris'] : null;
        if (!is_array($redirectUris) || !$redirectUris) {
            return self::oauthError('invalid_redirect_uri', 'redirect_uris is required and must be a non-empty array');
        }
        foreach ($redirectUris as $uri) {
            if (!self::isValidRedirectUri($uri)) {
                return self::oauthError('invalid_redirect_uri',
                    'Redirect URIs must be https (http only for loopback) with no fragment: ' . $uri);
            }
        }
        $grantTypes = isset($data['grant_types']) && is_array($data['grant_types'])
            ? array_values($data['grant_types']) : array('authorization_code', 'refresh_token');
        foreach ($grantTypes as $grant) {
            if (!in_array($grant, array('authorization_code', 'refresh_token'), true)) {
                return self::oauthError('invalid_client_metadata', 'Unsupported grant_type: ' . $grant);
            }
        }
        if (!in_array('authorization_code', $grantTypes, true)) {
            return self::oauthError('invalid_client_metadata', 'grant_types must include authorization_code');
        }
        $responseTypes = isset($data['response_types']) && is_array($data['response_types'])
            ? array_values($data['response_types']) : array('code');
        foreach ($responseTypes as $type) {
            if ($type !== 'code') {
                return self::oauthError('invalid_client_metadata', 'Unsupported response_type: ' . $type);
            }
        }
        $authMethod = isset($data['token_endpoint_auth_method'])
            ? (string) $data['token_endpoint_auth_method'] : 'none';
        if (!in_array($authMethod, array('none', 'client_secret_post', 'client_secret_basic'), true)) {
            return self::oauthError('invalid_client_metadata',
                'Unsupported token_endpoint_auth_method: ' . $authMethod);
        }
        $name = isset($data['client_name']) ? trim((string) $data['client_name']) : '';
        return array('client' => array(
            'client_name' => $name !== '' ? substr($name, 0, 120) : 'MCP client',
            'redirect_uris' => array_values($redirectUris),
            'grant_types' => $grantTypes,
            'response_types' => $responseTypes,
            'token_endpoint_auth_method' => $authMethod,
        ));
    }

    // ---- authorize request ----------------------------------------------

    /**
     * Validate authorize parameters against a registered client row
     * (object with redirect_uris JSON) or null when client_id is unknown.
     * Errors that must NOT be redirected (unknown client / bad redirect_uri)
     * carry 'redirectable'=>false; the rest may be sent back to the client.
     * On success returns ['params'=>[...normalised...]].
     */
    public static function validateAuthorizeParams($params, $client) {
        if (!$client) {
            return array('error' => 'invalid_client', 'redirectable' => false,
                'error_description' => 'Unknown client_id');
        }
        $redirectUri = isset($params['redirect_uri']) ? (string) $params['redirect_uri'] : '';
        $registered = json_decode(isset($client->redirect_uris) ? $client->redirect_uris : '[]', true);
        if (!is_array($registered) || !in_array($redirectUri, $registered, true)) {
            return array('error' => 'invalid_request', 'redirectable' => false,
                'error_description' => 'redirect_uri does not match a registered redirect URI');
        }
        $fail = function ($error, $description) {
            return array('error' => $error, 'redirectable' => true, 'error_description' => $description);
        };
        if (!isset($params['response_type']) || $params['response_type'] !== 'code') {
            return $fail('unsupported_response_type', 'Only response_type=code is supported');
        }
        $challenge = isset($params['code_challenge']) ? (string) $params['code_challenge'] : '';
        $method = isset($params['code_challenge_method']) ? (string) $params['code_challenge_method'] : '';
        if ($challenge === '' || $method !== 'S256') {
            return $fail('invalid_request', 'PKCE with code_challenge_method=S256 is required');
        }
        if (!preg_match('/^[A-Za-z0-9\-_]{43,128}$/', $challenge)) {
            return $fail('invalid_request', 'Malformed code_challenge');
        }
        $scope = self::parseScope(isset($params['scope']) ? $params['scope'] : null);
        if (!$scope['valid']) {
            return $fail('invalid_scope', 'Supported scopes: read, read_write');
        }
        return array('params' => array(
            'client_id' => (string) $client->client_id,
            'redirect_uri' => $redirectUri,
            'state' => isset($params['state']) ? (string) $params['state'] : null,
            'code_challenge' => $challenge,
            'scope' => $scope['scope'],
            'requested_write' => $scope['requested_write'],
        ));
    }

    public static function redirectWith($redirectUri, array $query) {
        $separator = strpos($redirectUri, '?') === false ? '?' : '&';
        return $redirectUri . $separator . http_build_query($query);
    }

    // ---- PKCE / secrets ---------------------------------------------------

    public static function pkceVerify($verifier, $challenge) {
        if (!is_string($verifier) || !preg_match('/^[A-Za-z0-9\-._~]{43,128}$/', $verifier)) {
            return false;
        }
        $computed = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        return hash_equals((string) $challenge, $computed);
    }

    public static function hashSecret($plain) {
        return hash('sha256', (string) $plain);
    }

    public static function newClientId() {
        return 'rise_client_' . bin2hex(random_bytes(16));
    }

    public static function newClientSecret() {
        return 'rise_secret_' . bin2hex(random_bytes(24));
    }

    public static function newAuthCode() {
        return 'rise_code_' . bin2hex(random_bytes(24));
    }

    public static function newRefreshToken() {
        return 'rise_refresh_' . bin2hex(random_bytes(24));
    }

    public static function isExpired($expiresAt, $now = null) {
        if (!$expiresAt) {
            return false;
        }
        return strtotime($expiresAt) < ($now ?: time());
    }

    // ---- who may approve / use MCP ---------------------------------------

    /**
     * Same rule as Store::authenticate, as a pure check on a user row.
     * Returns null when eligible, otherwise a human-readable denial reason.
     */
    public static function eligibilityError($user, array $allowlist) {
        if (!$user || (int) $user->deleted === 1) {
            return 'This account no longer exists.';
        }
        if ($user->user_type !== 'staff' || (int) $user->is_admin !== 1) {
            return 'MCP access is limited to administrators. Staff and client accounts cannot connect AI clients.';
        }
        if ($user->status !== 'active' || (int) $user->disable_login === 1) {
            return 'This administrator account is not active.';
        }
        if ($allowlist && !in_array((int) $user->id, $allowlist, true)) {
            return 'This administrator is not on the MCP allowlist.';
        }
        return null;
    }

    public static function oauthError($error, $description) {
        return array('error' => $error, 'error_description' => $description);
    }
}
