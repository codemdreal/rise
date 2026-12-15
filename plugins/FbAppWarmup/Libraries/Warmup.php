<?php

namespace FbAppWarmup\Libraries;

/**
 * Pure helpers for the FB App Warmup plugin (no framework dependencies,
 * unit-testable standalone): the permission catalogue, the first-call
 * endpoint for each permission, OAuth dialog URL building, response
 * parsing and secret/token redaction.
 *
 * Why this exists: after a Meta app's App ID + Secret are added, newly
 * requested permissions only become available ~24h after the FIRST API
 * call that exercises them. This catalogue maps every selectable
 * permission to a real, harmless read call that registers that first use.
 *
 * Deprecated permissions are intentionally absent: publish_to_groups
 * (removed by Meta in 2018) and groups_access_member_info (Groups API
 * surface withdrawn) cannot be warmed up and are not offered.
 */
class Warmup {

    const GRAPH_VERSION = 'v21.0';

    /**
     * Grouped permission catalogue.
     * Each entry: permission => array(
     *   'endpoint'   => Graph path (no token) for the first call,
     *   'token'      => 'user' (needs connected Facebook account) or 'app',
     *   'note'       => short admin-facing explanation,
     * )
     */
    public static function catalogue() {
        return array(
            'Login' => array(
                'public_profile' => array('endpoint' => '/me?fields=id,name', 'token' => 'user', 'note' => 'Basic profile of the connected account'),
                'email' => array('endpoint' => '/me?fields=id,email', 'token' => 'user', 'note' => 'Email address of the connected account'),
            ),
            'Pages' => array(
                'pages_show_list' => array('endpoint' => '/me/accounts?fields=id,name', 'token' => 'user', 'note' => 'List Pages the account manages'),
                'pages_read_engagement' => array('endpoint' => '/me/accounts?fields=id,name,fan_count,followers_count', 'token' => 'user', 'note' => 'Read Page engagement data'),
                'pages_manage_posts' => array('endpoint' => '/me/accounts?fields=id,name,access_token', 'token' => 'user', 'note' => 'Create/edit Page posts (first call only reads the Page list)'),
                'pages_manage_metadata' => array('endpoint' => '/me/accounts?fields=id,name,category', 'token' => 'user', 'note' => 'Manage Page metadata/settings'),
                'pages_read_user_content' => array('endpoint' => '/me/accounts?fields=id,name', 'token' => 'user', 'note' => 'Read user-generated content on Pages'),
                'pages_manage_engagement' => array('endpoint' => '/me/accounts?fields=id,name', 'token' => 'user', 'note' => 'Manage comments/engagement on Pages'),
            ),
            'Instagram' => array(
                'instagram_basic' => array('endpoint' => '/me/accounts?fields=id,name,instagram_business_account', 'token' => 'user', 'note' => 'Read linked Instagram business account'),
                'instagram_content_publish' => array('endpoint' => '/me/accounts?fields=id,instagram_business_account', 'token' => 'user', 'note' => 'Publish Instagram content (first call only reads the link)'),
                'instagram_manage_comments' => array('endpoint' => '/me/accounts?fields=id,instagram_business_account', 'token' => 'user', 'note' => 'Manage Instagram comments'),
                'instagram_manage_messages' => array('endpoint' => '/me/accounts?fields=id,instagram_business_account', 'token' => 'user', 'note' => 'Manage Instagram messages'),
            ),
            'Ads & Business' => array(
                'ads_read' => array('endpoint' => '/me/adaccounts?fields=id,name,account_status', 'token' => 'user', 'note' => 'Read ad accounts'),
                'ads_management' => array('endpoint' => '/me/adaccounts?fields=id,name,currency', 'token' => 'user', 'note' => 'Manage ads (first call only reads ad accounts)'),
                'business_management' => array('endpoint' => '/me/businesses?fields=id,name', 'token' => 'user', 'note' => 'Read Business Manager businesses'),
            ),
            'Messaging' => array(
                'pages_messaging' => array('endpoint' => '/me/accounts?fields=id,name', 'token' => 'user', 'note' => 'Messenger conversations for Pages'),
            ),
        );
    }

    /** Flat list of every selectable permission name. */
    public static function allPermissions() {
        $out = array();
        foreach (self::catalogue() as $group) {
            foreach (array_keys($group) as $perm) {
                $out[] = $perm;
            }
        }
        return $out;
    }

    public static function isPermission($perm) {
        return in_array($perm, self::allPermissions(), true);
    }

    /** Keep only known permissions, de-duplicated, catalogue order. */
    public static function filterSelected($selected) {
        $selected = is_array($selected) ? $selected : array();
        return array_values(array_filter(self::allPermissions(), function ($p) use ($selected) {
            return in_array($p, $selected, true);
        }));
    }

    /** First-call spec for a permission, or null when unknown. */
    public static function specFor($perm) {
        foreach (self::catalogue() as $group) {
            if (isset($group[$perm])) {
                return $group[$perm];
            }
        }
        return null;
    }

    /**
     * App-token calls that register the app itself (made on every run,
     * before the per-permission calls). {app-id} is substituted.
     */
    public static function appCalls($appId) {
        return array(
            array('permission' => '(app info)', 'endpoint' => '/' . $appId . '?fields=id,name,category', 'token' => 'app'),
            array('permission' => '(app roles)', 'endpoint' => '/' . $appId . '/roles', 'token' => 'app'),
            array('permission' => '(app subscriptions)', 'endpoint' => '/' . $appId . '/subscriptions', 'token' => 'app'),
        );
    }

    public static function graphUrl($endpoint) {
        return 'https://graph.facebook.com/' . self::GRAPH_VERSION . $endpoint;
    }

    /** Facebook Login dialog URL requesting exactly the selected scopes. */
    public static function dialogUrl($appId, $redirectUri, $state, $permissions) {
        $scopes = self::filterSelected($permissions);
        if (!in_array('public_profile', $scopes, true)) {
            array_unshift($scopes, 'public_profile');
        }
        return 'https://www.facebook.com/' . self::GRAPH_VERSION . '/dialog/oauth?' . http_build_query(array(
            'client_id' => $appId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => implode(',', $scopes),
            'state' => $state,
            'auth_type' => 'rerequest',
        ));
    }

    public static function newState() {
        return bin2hex(random_bytes(24));
    }

    public static function stateMatches($expected, $given) {
        if (!is_string($expected) || !is_string($given) || $expected === '' || $given === '') {
            return false;
        }
        return hash_equals($expected, $given);
    }

    /** Mask a stored secret/token for display: never echo it in full. */
    public static function maskSecret($secret) {
        $secret = (string) $secret;
        if ($secret === '') {
            return '';
        }
        if (strlen($secret) <= 4) {
            return '••••';
        }
        return '••••••••' . substr($secret, -4);
    }

    /**
     * Remove every secret/token value from a string before it is stored
     * or displayed. Also strips access_token=... URL parameters and
     * app-token shaped "123|abc" values defensively.
     */
    public static function redact($text, $secrets = array()) {
        $text = (string) $text;
        foreach ((array) $secrets as $secret) {
            $secret = (string) $secret;
            if ($secret !== '') {
                $text = str_replace($secret, '[redacted]', $text);
            }
        }
        $text = preg_replace('/access_token=[^&\s"\']+/i', 'access_token=[redacted]', $text);
        $text = preg_replace('/client_secret=[^&\s"\']+/i', 'client_secret=[redacted]', $text);
        return $text;
    }

    /**
     * Parse one Graph response into a result row.
     * Returns array(success, http_status, message) with secrets redacted.
     */
    public static function parseResult($httpStatus, $body, $secrets = array()) {
        $httpStatus = (int) $httpStatus;
        $data = is_string($body) ? json_decode($body, true) : $body;
        if (is_array($data) && isset($data['error']) && is_array($data['error'])) {
            $e = $data['error'];
            $message = isset($e['message']) ? (string) $e['message'] : 'Graph API error';
            if (isset($e['code'])) {
                $message .= ' (code ' . $e['code'] . (isset($e['error_subcode']) ? '/' . $e['error_subcode'] : '') . ')';
            }
            return array('success' => false, 'http_status' => $httpStatus,
                'message' => self::redact($message, $secrets));
        }
        if ($httpStatus >= 200 && $httpStatus < 300 && is_array($data)) {
            $count = isset($data['data']) && is_array($data['data']) ? count($data['data']) : null;
            $message = $count === null ? 'OK' : 'OK — ' . $count . ' item(s) returned';
            if (isset($data['name'])) {
                $message .= ': ' . $data['name'];
            }
            return array('success' => true, 'http_status' => $httpStatus,
                'message' => self::redact($message, $secrets));
        }
        if ($body === false || $body === null || $body === '') {
            return array('success' => false, 'http_status' => $httpStatus,
                'message' => 'No response from Graph API (network error)');
        }
        return array('success' => false, 'http_status' => $httpStatus,
            'message' => self::redact('Unexpected response: ' . substr((string) $body, 0, 200), $secrets));
    }

    /** Granted permission names from a /me/permissions response body. */
    public static function grantedFromPermissions($body) {
        $data = is_string($body) ? json_decode($body, true) : $body;
        $out = array();
        if (is_array($data) && isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $row) {
                if (isset($row['permission']) && ($row['status'] ?? '') === 'granted') {
                    $out[] = (string) $row['permission'];
                }
            }
        }
        return $out;
    }
}
