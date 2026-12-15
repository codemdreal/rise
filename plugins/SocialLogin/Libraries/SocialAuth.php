<?php

namespace SocialLogin\Libraries;

/**
 * Pure helpers for the Social Login plugin (no framework dependencies,
 * so they can be unit-tested standalone): provider authorize URLs,
 * CSRF state, email/domain checks and secret masking.
 */
class SocialAuth {

    const PROVIDERS = array('google', 'facebook');

    public static function isProvider($p) {
        return in_array($p, self::PROVIDERS, true);
    }

    public static function authorizeUrl($provider, $clientId, $redirectUri, $state) {
        if ($provider === 'google') {
            return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query(array(
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => 'openid email profile',
                'state' => $state,
                'access_type' => 'online',
                'prompt' => 'select_account',
            ));
        }
        if ($provider === 'facebook') {
            return 'https://www.facebook.com/v21.0/dialog/oauth?' . http_build_query(array(
                'client_id' => $clientId,
                'redirect_uri' => $redirectUri,
                'response_type' => 'code',
                'scope' => 'email,public_profile',
                'state' => $state,
            ));
        }
        return null;
    }

    public static function newState() {
        return bin2hex(random_bytes(24));
    }

    /** Constant-time state comparison; both must be non-empty strings. */
    public static function stateMatches($expected, $given) {
        if (!is_string($expected) || !is_string($given) || $expected === '' || $given === '') {
            return false;
        }
        return hash_equals($expected, $given);
    }

    public static function normalizeEmail($email) {
        $email = strtolower(trim((string) $email));
        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /**
     * Allowed-domains list: comma/space/newline separated, entries may be
     * "example.com" or "@example.com". Empty list = any domain allowed.
     */
    public static function parseDomains($list) {
        $out = array();
        foreach (preg_split('/[\s,;]+/', strtolower(trim((string) $list))) as $d) {
            $d = ltrim(trim($d), '@');
            if ($d !== '') {
                $out[] = $d;
            }
        }
        return array_values(array_unique($out));
    }

    public static function emailDomainAllowed($email, $list) {
        $domains = self::parseDomains($list);
        if (!$domains) {
            return true;
        }
        $pos = strrpos((string) $email, '@');
        if ($pos === false) {
            return false;
        }
        return in_array(strtolower(substr($email, $pos + 1)), $domains, true);
    }

    /** Mask a stored secret for display: never echo it back in full. */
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

    /** Same-host absolute http(s) redirect only (mirrors Signin). */
    public static function isSafeRedirect($redirect, $baseUrl) {
        if (!is_string($redirect) || $redirect === '' || preg_match('/[\\\\\s\x00-\x1f\x7f]/', $redirect)) {
            return false;
        }
        $p = parse_url($redirect);
        if (!is_array($p)) {
            return false;
        }
        $scheme = strtolower(isset($p['scheme']) ? $p['scheme'] : '');
        if (!in_array($scheme, array('http', 'https'), true) || isset($p['user']) || isset($p['pass'])) {
            return false;
        }
        $host = isset($p['host']) ? $p['host'] : '';
        $allowed = parse_url($baseUrl, PHP_URL_HOST);
        return $host !== '' && $allowed && strtolower($allowed) === strtolower($host);
    }

    /** Case-insensitive exact email match (connect flow requirement). */
    public static function emailsMatch($a, $b) {
        $a = self::normalizeEmail($a);
        $b = self::normalizeEmail($b);
        return $a !== null && $b !== null && hash_equals($a, $b);
    }

    /**
     * Login resolution precedence: a linked provider account wins over
     * email matching. Returns user id, 0 = refuse (ambiguous), null = none.
     */
    public static function resolveLoginUser($linkedUserId, $emailUserIds) {
        if ($linkedUserId) {
            return (int) $linkedUserId;
        }
        $ids = array_values(array_unique(array_map('intval', (array) $emailUserIds)));
        if (count($ids) === 1) {
            return $ids[0];
        }
        return count($ids) > 1 ? 0 : null;
    }

    /** Gate logic: required + a ready provider + no link to a ready provider. */
    public static function needsConnect($require, $readyProviders, $linkedProviders) {
        if (!$require || !$readyProviders) {
            return false;
        }
        return !array_intersect((array) $readyProviders, (array) $linkedProviders);
    }

    /** Split a provider display name into first/last like Signup does. */
    public static function splitName($fullName, $email) {
        $fullName = trim((string) $fullName);
        if ($fullName === '') {
            $fullName = ucfirst(strstr((string) $email, '@', true) ?: 'User');
        }
        $parts = explode(' ', $fullName);
        return array(array_shift($parts), implode(' ', $parts));
    }
}
