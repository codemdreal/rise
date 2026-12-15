<?php

namespace RiseMcp\Libraries;

/**
 * Token / allowlist / audit storage for the Rise MCP plugin.
 * Uses the app database connection and its configured table prefix.
 */
class Store {

    private $db;
    private $prefix;

    const ALLOWLIST_SETTING = 'rise_mcp_admin_allowlist';
    const RATE_LIMIT_PER_MINUTE = 120;

    public function __construct($db = null) {
        $this->db = $db ?: db_connect('default');
        $this->prefix = $this->db->getPrefix();
    }

    public function tokensTable() {
        return $this->prefix . 'mcp_tokens';
    }

    public function auditTable() {
        return $this->prefix . 'mcp_audit_log';
    }

    public function oauthClientsTable() {
        return $this->prefix . 'mcp_oauth_clients';
    }

    public function oauthCodesTable() {
        return $this->prefix . 'mcp_oauth_codes';
    }

    public function oauthRefreshTable() {
        return $this->prefix . 'mcp_oauth_refresh_tokens';
    }

    private $ensured = false;

    /** Lazily create/upgrade tables so already-activated installs gain OAuth. */
    public function ensureInstalled() {
        if ($this->ensured) {
            return;
        }
        $this->ensured = true;
        if (!$this->db->tableExists($this->oauthClientsTable())) {
            $this->install();
        }
    }

    public function install() {
        $t = $this->tokensTable();
        $a = $this->auditTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$t` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL,
            `name` VARCHAR(120) NOT NULL DEFAULT '',
            `token_hash` CHAR(64) NOT NULL,
            `scope` ENUM('read','read_write') NOT NULL DEFAULT 'read',
            `last_used_at` DATETIME NULL,
            `expires_at` DATETIME NULL,
            `revoked_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `token_hash` (`token_hash`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$a` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `token_id` INT UNSIGNED NULL,
            `user_id` INT UNSIGNED NULL,
            `tool` VARCHAR(120) NOT NULL DEFAULT '',
            `arguments_summary` TEXT NULL,
            `success` TINYINT NOT NULL DEFAULT 1,
            `error` TEXT NULL,
            `ip` VARCHAR(64) NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `token_id` (`token_id`),
            KEY `created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $c = $this->oauthClientsTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$c` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `client_id` VARCHAR(80) NOT NULL,
            `client_secret_hash` CHAR(64) NULL,
            `client_name` VARCHAR(120) NOT NULL DEFAULT '',
            `redirect_uris` TEXT NOT NULL,
            `grant_types` VARCHAR(255) NOT NULL DEFAULT '',
            `response_types` VARCHAR(255) NOT NULL DEFAULT '',
            `token_endpoint_auth_method` VARCHAR(40) NOT NULL DEFAULT 'none',
            `registered_ip` VARCHAR(64) NULL,
            `last_used_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `client_id` (`client_id`),
            KEY `registered_ip` (`registered_ip`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $codes = $this->oauthCodesTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$codes` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `code_hash` CHAR(64) NOT NULL,
            `client_id` VARCHAR(80) NOT NULL,
            `user_id` INT UNSIGNED NOT NULL,
            `redirect_uri` TEXT NOT NULL,
            `scope` ENUM('read','read_write') NOT NULL DEFAULT 'read',
            `code_challenge` VARCHAR(128) NOT NULL,
            `expires_at` DATETIME NOT NULL,
            `used_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `code_hash` (`code_hash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $r = $this->oauthRefreshTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$r` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `token_hash` CHAR(64) NOT NULL,
            `client_id` VARCHAR(80) NOT NULL,
            `user_id` INT UNSIGNED NOT NULL,
            `scope` ENUM('read','read_write') NOT NULL DEFAULT 'read',
            `access_token_id` INT UNSIGNED NULL,
            `expires_at` DATETIME NOT NULL,
            `revoked_at` DATETIME NULL,
            `last_used_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `token_hash` (`token_hash`),
            KEY `access_token_id` (`access_token_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // OAuth access tokens live in mcp_tokens (same auth path as manual
        // tokens), tagged with kind/client_id.
        $fields = $this->db->getFieldNames($t);
        if (!in_array('kind', $fields, true)) {
            $this->db->query("ALTER TABLE `$t` ADD COLUMN `kind` VARCHAR(20) NOT NULL DEFAULT 'manual'");
        }
        if (!in_array('client_id', $fields, true)) {
            $this->db->query("ALTER TABLE `$t` ADD COLUMN `client_id` VARCHAR(80) NULL");
        }
        if ($this->getSetting(self::ALLOWLIST_SETTING) === null) {
            $this->saveSetting(self::ALLOWLIST_SETTING, '[]');
        }
    }

    public function uninstall() {
        $this->db->query("DROP TABLE IF EXISTS `" . $this->oauthRefreshTable() . "`");
        $this->db->query("DROP TABLE IF EXISTS `" . $this->oauthCodesTable() . "`");
        $this->db->query("DROP TABLE IF EXISTS `" . $this->oauthClientsTable() . "`");
        $this->db->query("DROP TABLE IF EXISTS `" . $this->auditTable() . "`");
        $this->db->query("DROP TABLE IF EXISTS `" . $this->tokensTable() . "`");
        $this->db->table($this->prefix . 'settings')
            ->where('setting_name', self::ALLOWLIST_SETTING)->delete();
    }

    // ---- settings -------------------------------------------------------

    public function getSetting($name) {
        $row = $this->db->table($this->prefix . 'settings')
            ->where('setting_name', $name)->get(1)->getRow();
        return $row ? $row->setting_value : null;
    }

    public function saveSetting($name, $value) {
        $existing = $this->db->table($this->prefix . 'settings')
            ->where('setting_name', $name)->get(1)->getRow();
        if ($existing) {
            $this->db->table($this->prefix . 'settings')
                ->where('setting_name', $name)
                ->update(array('setting_value' => $value));
        } else {
            $this->db->table($this->prefix . 'settings')->insert(array(
                'setting_name' => $name,
                'setting_value' => $value,
                'type' => 'app',
                'deleted' => 0,
            ));
        }
    }

    /** @return int[] empty array = all admins allowed */
    public function allowlist() {
        $raw = $this->getSetting(self::ALLOWLIST_SETTING);
        $ids = $raw ? json_decode($raw, true) : array();
        if (!is_array($ids)) {
            return array();
        }
        return array_values(array_filter(array_map('intval', $ids)));
    }

    public function saveAllowlist(array $ids) {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        $this->saveSetting(self::ALLOWLIST_SETTING, json_encode($ids));
    }

    // ---- tokens ---------------------------------------------------------

    /** Creates a token; returns [id, plaintext] — plaintext shown once. */
    public function createToken($userId, $name, $scope, $expiresAt = null, $kind = 'manual', $clientId = null) {
        $scope = ($scope === 'read_write') ? 'read_write' : 'read';
        $plain = 'rise_mcp_' . bin2hex(random_bytes(24));
        $this->db->table($this->tokensTable())->insert(array(
            'user_id' => (int) $userId,
            'name' => substr((string) $name, 0, 120),
            'token_hash' => hash('sha256', $plain),
            'scope' => $scope,
            'expires_at' => $expiresAt ?: null,
            'kind' => $kind === 'oauth' ? 'oauth' : 'manual',
            'client_id' => $clientId,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return array((int) $this->db->insertID(), $plain);
    }

    public function listTokens() {
        $users = $this->prefix . 'users';
        return $this->db->table($this->tokensTable() . ' t')
            ->select('t.id, t.user_id, t.name, t.scope, t.last_used_at, t.expires_at, t.revoked_at, t.created_at, '
                . "CONCAT(u.first_name, ' ', u.last_name) AS owner_name, u.email AS owner_email")
            ->join($users . ' u', 'u.id = t.user_id', 'left')
            ->where('t.kind', 'manual')
            ->orderBy('t.id', 'DESC')->get()->getResult();
    }

    public function revokeToken($id) {
        return $this->db->table($this->tokensTable())
            ->where('id', (int) $id)->where('revoked_at IS NULL')
            ->update(array('revoked_at' => date('Y-m-d H:i:s')));
    }

    /**
     * Authenticates a bearer token and re-checks the owning user on EVERY
     * request. Returns ['token'=>row,'user'=>row] or ['error'=>message].
     */
    public function authenticate($plain) {
        if (!$plain || strpos($plain, 'rise_mcp_') !== 0) {
            return array('error' => 'Missing or malformed bearer token');
        }
        $token = $this->db->table($this->tokensTable())
            ->where('token_hash', hash('sha256', $plain))->get(1)->getRow();
        if (!$token) {
            return array('error' => 'Invalid token');
        }
        if (!empty($token->revoked_at)) {
            return array('error' => 'Token has been revoked');
        }
        if (!empty($token->expires_at) && strtotime($token->expires_at) < time()) {
            return array('error' => 'Token has expired');
        }
        $user = $this->db->table($this->prefix . 'users')
            ->where('id', (int) $token->user_id)->get(1)->getRow();
        if (!$user || (int) $user->deleted === 1) {
            return array('error' => 'Token owner no longer exists');
        }
        if ($user->user_type !== 'staff' || (int) $user->is_admin !== 1) {
            return array('error' => 'MCP access is limited to administrators');
        }
        if ($user->status !== 'active' || (int) $user->disable_login === 1) {
            return array('error' => 'Token owner account is not active');
        }
        $allow = $this->allowlist();
        if ($allow && !in_array((int) $user->id, $allow, true)) {
            return array('error' => 'This administrator is not on the MCP allowlist');
        }
        if (!$this->checkRateLimit((int) $token->id)) {
            return array('error' => 'Rate limit exceeded (' . self::RATE_LIMIT_PER_MINUTE . ' requests/minute)', 'rate_limited' => true);
        }
        $this->db->table($this->tokensTable())->where('id', (int) $token->id)
            ->update(array('last_used_at' => date('Y-m-d H:i:s')));
        return array('token' => $token, 'user' => $user);
    }

    private function checkRateLimit($tokenId) {
        // Cache-based counter when available; audit-log count as fallback.
        try {
            if (function_exists('cache')) {
                $cache = cache();
                $key = 'rise_mcp_rate_' . $tokenId . '_' . date('YmdHi');
                $count = (int) $cache->get($key);
                if ($count >= self::RATE_LIMIT_PER_MINUTE) {
                    return false;
                }
                $cache->save($key, $count + 1, 70);
                return true;
            }
        } catch (\Throwable $e) {
            // fall through to DB count
        }
        $since = date('Y-m-d H:i:s', time() - 60);
        $row = $this->db->table($this->auditTable())
            ->select('COUNT(*) AS c')->where('token_id', $tokenId)
            ->where('created_at >=', $since)->get()->getRow();
        return !$row || (int) $row->c < self::RATE_LIMIT_PER_MINUTE;
    }

    // ---- audit ----------------------------------------------------------

    public function audit($tokenId, $userId, $tool, $arguments, $success, $error, $ip) {
        try {
            $this->db->table($this->auditTable())->insert(array(
                'token_id' => $tokenId ? (int) $tokenId : null,
                'user_id' => $userId ? (int) $userId : null,
                'tool' => substr((string) $tool, 0, 120),
                'arguments_summary' => substr(self::summarize($arguments), 0, 2000),
                'success' => $success ? 1 : 0,
                'error' => $error ? substr((string) $error, 0, 1000) : null,
                'ip' => $ip ? substr((string) $ip, 0, 64) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Auditing must never break the MCP response.
        }
    }

    public function recentAudit($limit = 50) {
        return $this->db->table($this->auditTable())
            ->orderBy('id', 'DESC')->get(max(1, min(200, (int) $limit)))->getResult();
    }

    /** JSON summary with secret-looking values redacted. */
    public static function summarize($arguments) {
        if (!is_array($arguments)) {
            return '';
        }
        $clean = self::redact($arguments);
        $json = json_encode($clean);
        return $json === false ? '' : $json;
    }

    private static function redact($value) {
        if (!is_array($value)) {
            return $value;
        }
        $out = array();
        foreach ($value as $k => $v) {
            if (is_string($k) && preg_match('/pass|token|secret|key|auth/i', $k)) {
                $out[$k] = '[redacted]';
            } elseif (is_array($v)) {
                $out[$k] = self::redact($v);
            } elseif (is_string($v) && strlen($v) > 200) {
                $out[$k] = substr($v, 0, 200) . '…';
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }

    // ---- OAuth ----------------------------------------------------------

    public function userById($userId) {
        return $this->db->table($this->prefix . 'users')
            ->where('id', (int) $userId)->get(1)->getRow();
    }

    /** Null when the user may approve/use MCP, else denial reason. */
    public function eligibilityErrorForUser($userId) {
        return OAuth::eligibilityError($this->userById($userId), $this->allowlist());
    }

    /** Register a DCR client. Returns [clientRow, plaintextSecret|null] or ['error'=>..]. */
    public function registerClient(array $client, $ip) {
        $this->ensureInstalled();
        $since = date('Y-m-d H:i:s', time() - 3600);
        $row = $this->db->table($this->oauthClientsTable())
            ->select('COUNT(*) AS c')->where('registered_ip', (string) $ip)
            ->where('created_at >=', $since)->get()->getRow();
        if ($row && (int) $row->c >= OAuth::REGISTRATION_LIMIT_PER_HOUR) {
            return array('error' => 'too_many_requests',
                'error_description' => 'Client registration rate limit exceeded; try again later');
        }
        $secret = null;
        if ($client['token_endpoint_auth_method'] !== 'none') {
            $secret = OAuth::newClientSecret();
        }
        $clientId = OAuth::newClientId();
        $this->db->table($this->oauthClientsTable())->insert(array(
            'client_id' => $clientId,
            'client_secret_hash' => $secret ? OAuth::hashSecret($secret) : null,
            'client_name' => $client['client_name'],
            'redirect_uris' => json_encode($client['redirect_uris']),
            'grant_types' => implode(' ', $client['grant_types']),
            'response_types' => implode(' ', $client['response_types']),
            'token_endpoint_auth_method' => $client['token_endpoint_auth_method'],
            'registered_ip' => $ip ? substr((string) $ip, 0, 64) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return array($this->findClient($clientId), $secret);
    }

    public function findClient($clientId) {
        $this->ensureInstalled();
        if (!$clientId) {
            return null;
        }
        return $this->db->table($this->oauthClientsTable())
            ->where('client_id', (string) $clientId)->get(1)->getRow();
    }

    /** True when client auth is satisfied (public clients need no secret). */
    public function verifyClientAuth($client, $presentedSecret) {
        if (!$client) {
            return false;
        }
        if (empty($client->client_secret_hash)) {
            return true; // public client; PKCE is the proof
        }
        return $presentedSecret
            && hash_equals($client->client_secret_hash, OAuth::hashSecret($presentedSecret));
    }

    /** Create a single-use authorization code; returns plaintext. */
    public function createAuthCode($clientId, $userId, $redirectUri, $scope, $challenge) {
        $this->ensureInstalled();
        $plain = OAuth::newAuthCode();
        $this->db->table($this->oauthCodesTable())->insert(array(
            'code_hash' => OAuth::hashSecret($plain),
            'client_id' => (string) $clientId,
            'user_id' => (int) $userId,
            'redirect_uri' => (string) $redirectUri,
            'scope' => $scope === 'read_write' ? 'read_write' : 'read',
            'code_challenge' => (string) $challenge,
            'expires_at' => date('Y-m-d H:i:s', time() + OAuth::AUTH_CODE_TTL),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return $plain;
    }

    /**
     * Redeem an authorization code. Returns the code row on success
     * (already marked used), or ['error'=>..,'error_description'=>..].
     */
    public function redeemAuthCode($plain, $clientId, $redirectUri, $verifier) {
        $this->ensureInstalled();
        $invalid = array('error' => 'invalid_grant',
            'error_description' => 'Authorization code is invalid, expired or already used');
        if (!$plain) {
            return $invalid;
        }
        $code = $this->db->table($this->oauthCodesTable())
            ->where('code_hash', OAuth::hashSecret($plain))->get(1)->getRow();
        if (!$code || !empty($code->used_at) || OAuth::isExpired($code->expires_at)) {
            return $invalid;
        }
        if ($code->client_id !== (string) $clientId) {
            return $invalid;
        }
        if ($redirectUri !== null && $redirectUri !== '' && $code->redirect_uri !== (string) $redirectUri) {
            return $invalid;
        }
        if (!OAuth::pkceVerify($verifier, $code->code_challenge)) {
            return array('error' => 'invalid_grant',
                'error_description' => 'PKCE code_verifier does not match code_challenge');
        }
        // Atomic single-use claim.
        $this->db->table($this->oauthCodesTable())
            ->where('id', (int) $code->id)->where('used_at IS NULL')
            ->update(array('used_at' => date('Y-m-d H:i:s')));
        if ($this->db->affectedRows() !== 1) {
            return $invalid;
        }
        $error = $this->eligibilityErrorForUser($code->user_id);
        if ($error) {
            return array('error' => 'invalid_grant', 'error_description' => $error);
        }
        return $code;
    }

    /** Issue access+refresh pair. Returns token response fields. */
    public function issueOAuthTokens($client, $userId, $scope) {
        $this->ensureInstalled();
        $scope = $scope === 'read_write' ? 'read_write' : 'read';
        list($accessId, $accessPlain) = $this->createToken(
            $userId, $client->client_name, $scope,
            date('Y-m-d H:i:s', time() + OAuth::ACCESS_TOKEN_TTL),
            'oauth', $client->client_id
        );
        $refreshPlain = OAuth::newRefreshToken();
        $this->db->table($this->oauthRefreshTable())->insert(array(
            'token_hash' => OAuth::hashSecret($refreshPlain),
            'client_id' => (string) $client->client_id,
            'user_id' => (int) $userId,
            'scope' => $scope,
            'access_token_id' => $accessId,
            'expires_at' => date('Y-m-d H:i:s', time() + OAuth::REFRESH_TOKEN_TTL),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        $this->db->table($this->oauthClientsTable())
            ->where('client_id', (string) $client->client_id)
            ->update(array('last_used_at' => date('Y-m-d H:i:s')));
        return array(
            'access_token' => $accessPlain,
            'token_type' => 'Bearer',
            'expires_in' => OAuth::ACCESS_TOKEN_TTL,
            'refresh_token' => $refreshPlain,
            'scope' => $scope,
        );
    }

    /** Refresh grant with rotation: old refresh and access tokens die. */
    public function refreshOAuthTokens($refreshPlain, $client) {
        $this->ensureInstalled();
        $invalid = array('error' => 'invalid_grant',
            'error_description' => 'Refresh token is invalid, expired or revoked');
        if (!$refreshPlain || !$client) {
            return $invalid;
        }
        $row = $this->db->table($this->oauthRefreshTable())
            ->where('token_hash', OAuth::hashSecret($refreshPlain))->get(1)->getRow();
        if (!$row || !empty($row->revoked_at) || OAuth::isExpired($row->expires_at)) {
            return $invalid;
        }
        if ($row->client_id !== (string) $client->client_id) {
            return $invalid;
        }
        $error = $this->eligibilityErrorForUser($row->user_id);
        if ($error) {
            return array('error' => 'invalid_grant', 'error_description' => $error);
        }
        $this->db->table($this->oauthRefreshTable())
            ->where('id', (int) $row->id)->where('revoked_at IS NULL')
            ->update(array('revoked_at' => date('Y-m-d H:i:s'),
                'last_used_at' => date('Y-m-d H:i:s')));
        if ($this->db->affectedRows() !== 1) {
            return $invalid;
        }
        if ($row->access_token_id) {
            $this->revokeToken((int) $row->access_token_id);
        }
        return $this->issueOAuthTokens($client, $row->user_id, $row->scope);
    }

    /** RFC 7009 revocation for an access or refresh token. Always succeeds. */
    public function revokeOAuthToken($plain) {
        $this->ensureInstalled();
        if (!$plain) {
            return;
        }
        $hash = OAuth::hashSecret($plain);
        $access = $this->db->table($this->tokensTable())
            ->where('token_hash', $hash)->get(1)->getRow();
        if ($access) {
            $this->revokeToken((int) $access->id);
            $this->db->table($this->oauthRefreshTable())
                ->where('access_token_id', (int) $access->id)
                ->where('revoked_at IS NULL')
                ->update(array('revoked_at' => date('Y-m-d H:i:s')));
            return;
        }
        $refresh = $this->db->table($this->oauthRefreshTable())
            ->where('token_hash', $hash)->get(1)->getRow();
        if ($refresh) {
            $this->db->table($this->oauthRefreshTable())
                ->where('id', (int) $refresh->id)->where('revoked_at IS NULL')
                ->update(array('revoked_at' => date('Y-m-d H:i:s')));
            if ($refresh->access_token_id) {
                $this->revokeToken((int) $refresh->access_token_id);
            }
        }
    }

    /** Connected OAuth apps for the settings page (live access tokens). */
    public function connectedApps() {
        $this->ensureInstalled();
        $users = $this->prefix . 'users';
        $clients = $this->oauthClientsTable();
        return $this->db->table($this->tokensTable() . ' t')
            ->select('t.id, t.user_id, t.name, t.scope, t.client_id, t.last_used_at, '
                . 't.expires_at, t.revoked_at, t.created_at, '
                . "CONCAT(u.first_name, ' ', u.last_name) AS owner_name, u.email AS owner_email, "
                . 'c.client_name AS oauth_client_name')
            ->join($users . ' u', 'u.id = t.user_id', 'left')
            ->join($clients . ' c', 'c.client_id = t.client_id', 'left')
            ->where('t.kind', 'oauth')
            ->orderBy('t.id', 'DESC')->get()->getResult();
    }

    /** Disconnect an app: revoke its access token and linked refresh tokens. */
    public function disconnectApp($tokenId) {
        $this->ensureInstalled();
        $this->revokeToken((int) $tokenId);
        $this->db->table($this->oauthRefreshTable())
            ->where('access_token_id', (int) $tokenId)
            ->where('revoked_at IS NULL')
            ->update(array('revoked_at' => date('Y-m-d H:i:s')));
    }

    public function admins() {
        return $this->db->table($this->prefix . 'users')
            ->select('id, first_name, last_name, email')
            ->where('user_type', 'staff')->where('is_admin', 1)
            ->where('deleted', 0)->where('status', 'active')
            ->orderBy('first_name')->get()->getResult();
    }
}
