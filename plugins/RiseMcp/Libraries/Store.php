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
        if ($this->getSetting(self::ALLOWLIST_SETTING) === null) {
            $this->saveSetting(self::ALLOWLIST_SETTING, '[]');
        }
    }

    public function uninstall() {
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
    public function createToken($userId, $name, $scope, $expiresAt = null) {
        $scope = ($scope === 'read_write') ? 'read_write' : 'read';
        $plain = 'rise_mcp_' . bin2hex(random_bytes(24));
        $this->db->table($this->tokensTable())->insert(array(
            'user_id' => (int) $userId,
            'name' => substr((string) $name, 0, 120),
            'token_hash' => hash('sha256', $plain),
            'scope' => $scope,
            'expires_at' => $expiresAt ?: null,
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

    public function admins() {
        return $this->db->table($this->prefix . 'users')
            ->select('id, first_name, last_name, email')
            ->where('user_type', 'staff')->where('is_admin', 1)
            ->where('deleted', 0)->where('status', 'active')
            ->orderBy('first_name')->get()->getResult();
    }
}
