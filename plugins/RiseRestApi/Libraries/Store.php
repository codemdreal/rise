<?php

namespace RiseRestApi\Libraries;

/**
 * Token / settings / audit storage for the Rise REST API plugin.
 * Uses the app database connection and its configured table prefix.
 * Only SHA-256 hashes of bearer tokens are stored; passwords and tokens
 * are never written to the audit log.
 */
class Store {

    private $db;
    private $prefix;
    private $ensured = false;

    const ENABLED_SETTING = 'rise_rest_api_enabled';
    const EXPIRY_DAYS_SETTING = 'rise_rest_api_token_expiry_days';
    const RATE_LIMIT_PER_MINUTE = 120;
    const LOGIN_RATE_LIMIT_PER_MINUTE = 10;
    const DEFAULT_EXPIRY_DAYS = 30;
    // Same dummy hash Users_model verifies against for unknown emails,
    // so login timing does not reveal whether an email exists.
    const DUMMY_HASH = '$2y$12$uA/zLKS9kbZyvbiDWn7Q.eedlaupf7lIqzfIXhB1kKTs.I2/MqAsq';

    public function __construct($db = null) {
        $this->db = $db ?: db_connect('default');
        $this->prefix = $this->db->getPrefix();
    }

    public function tokensTable() {
        return $this->prefix . 'rest_api_tokens';
    }

    public function auditTable() {
        return $this->prefix . 'rest_api_audit_log';
    }

    /** Lazily create tables so manual plugin copies work too. */
    public function ensureInstalled() {
        if ($this->ensured) {
            return;
        }
        $this->ensured = true;
        if (!$this->db->tableExists($this->tokensTable())
            || !$this->db->tableExists($this->auditTable())) {
            $this->install();
        }
    }

    public function install() {
        $t = $this->tokensTable();
        $a = $this->auditTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$t` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL,
            `device_name` VARCHAR(120) NOT NULL DEFAULT '',
            `token_hash` CHAR(64) NOT NULL,
            `last_used_at` DATETIME NULL,
            `expires_at` DATETIME NULL,
            `revoked_at` DATETIME NULL,
            `created_ip` VARCHAR(64) NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `token_hash` (`token_hash`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$a` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `token_id` INT UNSIGNED NULL,
            `user_id` INT UNSIGNED NULL,
            `method` VARCHAR(10) NOT NULL DEFAULT '',
            `path` VARCHAR(255) NOT NULL DEFAULT '',
            `status_code` INT NOT NULL DEFAULT 0,
            `success` TINYINT NOT NULL DEFAULT 1,
            `error` TEXT NULL,
            `ip` VARCHAR(64) NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `token_id` (`token_id`),
            KEY `created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        if ($this->getSetting(self::ENABLED_SETTING) === null) {
            $this->saveSetting(self::ENABLED_SETTING, '1');
        }
        if ($this->getSetting(self::EXPIRY_DAYS_SETTING) === null) {
            $this->saveSetting(self::EXPIRY_DAYS_SETTING, (string) self::DEFAULT_EXPIRY_DAYS);
        }
    }

    public function uninstall() {
        $this->db->query("DROP TABLE IF EXISTS `" . $this->auditTable() . "`");
        $this->db->query("DROP TABLE IF EXISTS `" . $this->tokensTable() . "`");
        $this->db->table($this->prefix . 'settings')
            ->whereIn('setting_name', array(self::ENABLED_SETTING, self::EXPIRY_DAYS_SETTING))
            ->delete();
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

    public function isEnabled() {
        $value = $this->getSetting(self::ENABLED_SETTING);
        return $value === null || $value === '1' || $value === 1;
    }

    public function expiryDays() {
        $days = (int) $this->getSetting(self::EXPIRY_DAYS_SETTING);
        return $days > 0 ? min(3650, $days) : self::DEFAULT_EXPIRY_DAYS;
    }

    // ---- pure helpers (unit-tested standalone) --------------------------

    public static function newTokenPlain() {
        return 'rise_api_' . bin2hex(random_bytes(24));
    }

    public static function hashToken($plain) {
        return hash('sha256', (string) $plain);
    }

    public static function bearerToken($header) {
        if (!$header || !preg_match('/^Bearer\s+(.+)$/i', trim((string) $header), $m)) {
            return null;
        }
        return trim($m[1]);
    }

    /**
     * Replicates Users_model::verify_password() without its session side
     * effects: bcrypt (60-char) via password_verify, legacy md5 via
     * hash_equals.
     */
    public static function verifyPassword($password, $saved) {
        if (!$saved || !is_string($password) || $password === '') {
            return false;
        }
        if (strlen($saved) === 60 && password_verify($password, $saved)) {
            return true;
        }
        return hash_equals($saved, md5($password));
    }

    public static function expiryFromDays($days, $now = null) {
        $now = $now ?: time();
        return date('Y-m-d H:i:s', $now + max(1, (int) $days) * 86400);
    }

    public static function isExpired($expiresAt, $now = null) {
        return !empty($expiresAt) && strtotime($expiresAt) < ($now ?: time());
    }

    /** @return array [limit, offset] clamped: limit 1..100 (default 25). */
    public static function pagination($limit, $offset) {
        $limit = $limit === null || $limit === '' ? 25 : (int) $limit;
        $offset = $offset === null || $offset === '' ? 0 : (int) $offset;
        return array(max(1, min(100, $limit)), max(0, $offset));
    }

    /** Public user shape; never includes password or other secrets. */
    public static function cleanUser($user) {
        if (!$user) {
            return null;
        }
        return array(
            'id' => (int) $user->id,
            'first_name' => isset($user->first_name) ? $user->first_name : null,
            'last_name' => isset($user->last_name) ? $user->last_name : null,
            'email' => isset($user->email) ? $user->email : null,
            'user_type' => isset($user->user_type) ? $user->user_type : null,
            'is_admin' => !empty($user->is_admin) ? 1 : 0,
            'client_id' => isset($user->client_id) && $user->client_id ? (int) $user->client_id : null,
            'role_id' => isset($user->role_id) && $user->role_id ? (int) $user->role_id : null,
            'job_title' => isset($user->job_title) ? $user->job_title : null,
            'image' => isset($user->image) ? $user->image : null,
        );
    }

    // ---- login / tokens -------------------------------------------------

    private function clientCanLogin($user) {
        if ($user->user_type !== 'client') {
            return true;
        }
        if ($this->getSetting('disable_client_login') === '1') {
            return false;
        }
        if (empty($user->client_id)) {
            return false;
        }
        $client = $this->db->table($this->prefix . 'clients')
            ->select('id')->where('id', (int) $user->client_id)
            ->where('deleted', 0)->get(1)->getRow();
        return (bool) $client;
    }

    /**
     * Verify email+password (staff and client users) and issue a token.
     * Returns ['user'=>row,'token'=>plain,'expires_at'=>..,'token_id'=>id]
     * or ['error'=>message]. Never calls Users_model->authenticate(),
     * which would create a browser session.
     */
    public function login($email, $password, $deviceName, $ip) {
        $email = trim((string) $email);
        if ($email === '' || !is_string($password) || $password === '') {
            return array('error' => 'Email and password are required');
        }
        $rows = $this->db->table($this->prefix . 'users')
            ->where('email', $email)->where('status', 'active')
            ->where('deleted', 0)->where('disable_login', 0)
            ->get()->getResult();
        if (!$rows) {
            password_verify($password, self::DUMMY_HASH);
            return array('error' => 'Invalid email or password');
        }
        // Same email may exist on multiple client contacts: try each.
        $matched = null;
        foreach ($rows as $row) {
            if (self::verifyPassword($password, isset($row->password) ? $row->password : null)
                && in_array($row->user_type, array('staff', 'client'), true)
                && $this->clientCanLogin($row)) {
                $matched = $row;
                break;
            }
        }
        if (!$matched) {
            return array('error' => 'Invalid email or password');
        }
        $plain = self::newTokenPlain();
        $expiresAt = self::expiryFromDays($this->expiryDays());
        $this->db->table($this->tokensTable())->insert(array(
            'user_id' => (int) $matched->id,
            'device_name' => substr(trim((string) $deviceName), 0, 120),
            'token_hash' => self::hashToken($plain),
            'expires_at' => $expiresAt,
            'created_ip' => $ip ? substr((string) $ip, 0, 64) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return array(
            'user' => $matched,
            'token' => $plain,
            'token_id' => (int) $this->db->insertID(),
            'expires_at' => $expiresAt,
        );
    }

    /**
     * Authenticate a bearer token, re-checking the owner on every request.
     * Returns ['token'=>row,'user'=>row,'permissions'=>array] or
     * ['error'=>message] (+ 'rate_limited'=>true when applicable).
     */
    public function authenticate($plain) {
        if (!$plain || strpos($plain, 'rise_api_') !== 0) {
            return array('error' => 'Missing or malformed bearer token');
        }
        $token = $this->db->table($this->tokensTable())
            ->where('token_hash', self::hashToken($plain))->get(1)->getRow();
        if (!$token) {
            return array('error' => 'Invalid token');
        }
        if (!empty($token->revoked_at)) {
            return array('error' => 'Token has been revoked');
        }
        if (self::isExpired($token->expires_at)) {
            return array('error' => 'Token has expired');
        }
        $user = $this->db->table($this->prefix . 'users')
            ->where('id', (int) $token->user_id)->get(1)->getRow();
        if (!$user || (int) $user->deleted === 1) {
            return array('error' => 'Token owner no longer exists');
        }
        if (!in_array($user->user_type, array('staff', 'client'), true)
            || $user->status !== 'active' || (int) $user->disable_login === 1
            || !$this->clientCanLogin($user)) {
            return array('error' => 'Token owner account is not active');
        }
        if (!$this->checkRateLimit((int) $token->id)) {
            return array('error' => 'Rate limit exceeded (' . self::RATE_LIMIT_PER_MINUTE . ' requests/minute)',
                'rate_limited' => true, 'token' => $token, 'user' => $user);
        }
        $this->db->table($this->tokensTable())->where('id', (int) $token->id)
            ->update(array('last_used_at' => date('Y-m-d H:i:s')));
        return array('token' => $token, 'user' => $user,
            'permissions' => $this->permissionsFor($user));
    }

    /** Role permissions for a staff user (empty for admin/client). */
    public function permissionsFor($user) {
        if (!$user || $user->user_type !== 'staff' || empty($user->role_id)) {
            return array();
        }
        $role = $this->db->table($this->prefix . 'roles')
            ->select('permissions')->where('id', (int) $user->role_id)
            ->where('deleted', 0)->get(1)->getRow();
        return $role ? Permissions::parse($role->permissions) : array();
    }

    public function revokeToken($id) {
        return $this->db->table($this->tokensTable())
            ->where('id', (int) $id)->where('revoked_at IS NULL')
            ->update(array('revoked_at' => date('Y-m-d H:i:s')));
    }

    /** Active (not revoked, not expired) tokens for the settings page. */
    public function listActiveTokens() {
        $users = $this->prefix . 'users';
        return $this->db->table($this->tokensTable() . ' t')
            ->select('t.id, t.user_id, t.device_name, t.last_used_at, t.expires_at, t.created_at, '
                . "CONCAT(u.first_name, ' ', u.last_name) AS owner_name, u.email AS owner_email, u.user_type AS owner_type")
            ->join($users . ' u', 'u.id = t.user_id', 'left')
            ->where('t.revoked_at IS NULL')
            ->groupStart()->where('t.expires_at IS NULL')
                ->orWhere('t.expires_at >', date('Y-m-d H:i:s'))->groupEnd()
            ->orderBy('t.id', 'DESC')->get()->getResult();
    }

    // ---- rate limiting ----------------------------------------------------

    private function cacheHit($key, $limit) {
        try {
            if (function_exists('cache')) {
                $cache = cache();
                $count = (int) $cache->get($key);
                if ($count >= $limit) {
                    return false;
                }
                $cache->save($key, $count + 1, 70);
                return true;
            }
        } catch (\Throwable $e) {
            // fall through to DB count
        }
        return null; // cache unavailable
    }

    public function checkRateLimit($tokenId) {
        $cached = $this->cacheHit('rise_rest_api_rate_' . $tokenId . '_' . date('YmdHi'),
            self::RATE_LIMIT_PER_MINUTE);
        if ($cached !== null) {
            return $cached;
        }
        $row = $this->db->table($this->auditTable())
            ->select('COUNT(*) AS c')->where('token_id', $tokenId)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 60))->get()->getRow();
        return !$row || (int) $row->c < self::RATE_LIMIT_PER_MINUTE;
    }

    /** Brute-force guard for the login endpoint, per IP. */
    public function checkLoginRateLimit($ip) {
        $cached = $this->cacheHit('rise_rest_api_login_' . md5((string) $ip) . '_' . date('YmdHi'),
            self::LOGIN_RATE_LIMIT_PER_MINUTE);
        if ($cached !== null) {
            return $cached;
        }
        $row = $this->db->table($this->auditTable())
            ->select('COUNT(*) AS c')->where('path', 'api/v1/auth/login')
            ->where('ip', (string) $ip)
            ->where('created_at >=', date('Y-m-d H:i:s', time() - 60))->get()->getRow();
        return !$row || (int) $row->c < self::LOGIN_RATE_LIMIT_PER_MINUTE;
    }

    // ---- audit ------------------------------------------------------------

    /** Audit one API request. Callers must never pass passwords/tokens. */
    public function audit($tokenId, $userId, $method, $path, $statusCode, $error, $ip) {
        try {
            $this->db->table($this->auditTable())->insert(array(
                'token_id' => $tokenId ? (int) $tokenId : null,
                'user_id' => $userId ? (int) $userId : null,
                'method' => substr((string) $method, 0, 10),
                'path' => substr((string) $path, 0, 255),
                'status_code' => (int) $statusCode,
                'success' => $statusCode < 400 ? 1 : 0,
                'error' => $error ? substr((string) $error, 0, 1000) : null,
                'ip' => $ip ? substr((string) $ip, 0, 64) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        } catch (\Throwable $e) {
            // Auditing must never break the API response.
        }
    }

    public function recentAudit($limit = 50) {
        $users = $this->prefix . 'users';
        return $this->db->table($this->auditTable() . ' a')
            ->select('a.*, ' . "CONCAT(u.first_name, ' ', u.last_name) AS user_name")
            ->join($users . ' u', 'u.id = a.user_id', 'left')
            ->orderBy('a.id', 'DESC')
            ->get(max(1, min(200, (int) $limit)))->getResult();
    }
}
