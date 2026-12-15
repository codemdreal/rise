<?php

namespace FbAppWarmup\Libraries;

/**
 * Storage for the FB App Warmup plugin: MANY Meta apps, each with its
 * own App ID/Secret, permission selection, connected Facebook account
 * and first-call history. Uses the app database connection and its
 * configured table prefix. App Secrets and connected user tokens live
 * only in fb_warmup_apps (tokens encrypted by the controller) and are
 * never displayed in full.
 */
class Store {

    private $db;
    private $prefix;
    private $ensured = false;

    public function __construct($db = null) {
        $this->db = $db ?: db_connect('default');
        $this->prefix = $this->db->getPrefix();
    }

    public function appsTable() {
        return $this->prefix . 'fb_warmup_apps';
    }

    public function callsTable() {
        return $this->prefix . 'fb_warmup_calls';
    }

    public function ensureInstalled() {
        if ($this->ensured) {
            return;
        }
        $this->ensured = true;
        if (!$this->db->tableExists($this->appsTable())) {
            $this->install();
        }
    }

    public function install() {
        $a = $this->appsTable();
        $c = $this->callsTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$a` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(120) NOT NULL DEFAULT '',
            `app_id` VARCHAR(40) NOT NULL DEFAULT '',
            `app_secret` VARCHAR(255) NOT NULL DEFAULT '',
            `selected_permissions` TEXT NULL,
            `user_token_enc` TEXT NULL,
            `fb_user_id` VARCHAR(60) NOT NULL DEFAULT '',
            `fb_user_name` VARCHAR(190) NOT NULL DEFAULT '',
            `connected_at` DATETIME NULL,
            `granted_permissions` TEXT NULL,
            `created_at` DATETIME NOT NULL,
            `updated_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `app_id` (`app_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$c` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `app_record_id` INT UNSIGNED NOT NULL DEFAULT 0,
            `app_id` VARCHAR(40) NOT NULL DEFAULT '',
            `permission` VARCHAR(80) NOT NULL DEFAULT '',
            `endpoint` VARCHAR(255) NOT NULL DEFAULT '',
            `token_type` VARCHAR(10) NOT NULL DEFAULT '',
            `http_status` INT NOT NULL DEFAULT 0,
            `success` TINYINT(1) NOT NULL DEFAULT 0,
            `message` VARCHAR(500) NOT NULL DEFAULT '',
            `called_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `app_record` (`app_record_id`, `permission`),
            KEY `called_at` (`called_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function uninstall() {
        $this->db->query("DROP TABLE IF EXISTS `" . $this->callsTable() . "`");
        $this->db->query("DROP TABLE IF EXISTS `" . $this->appsTable() . "`");
    }

    // ---- Apps CRUD ----

    public function createApp($name, $appId, $appSecret, $permissions) {
        $this->ensureInstalled();
        $this->db->table($this->appsTable())->insert(array(
            'name' => substr(trim((string) $name), 0, 120),
            'app_id' => trim((string) $appId),
            'app_secret' => trim((string) $appSecret),
            'selected_permissions' => json_encode(Warmup::filterSelected($permissions)),
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return (int) $this->db->insertID();
    }

    public function getApp($id) {
        $this->ensureInstalled();
        return $this->db->table($this->appsTable())
            ->where('id', (int) $id)->get()->getRow();
    }

    public function countApps() {
        $this->ensureInstalled();
        return $this->db->table($this->appsTable())->countAllResults();
    }

    /** One page of apps, newest first, with per-app status summary. */
    public function listApps($page = 1, $perPage = 10) {
        $this->ensureInstalled();
        $page = max(1, (int) $page);
        $perPage = in_array((int) $perPage, array(10, 25, 50, 100), true) ? (int) $perPage : 10;
        $apps = $this->db->table($this->appsTable())
            ->orderBy('id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()->getResult();
        foreach ($apps as $app) {
            $summary = $this->callSummary($app->id);
            $app->selected_count = count($this->selectedPermissions($app));
            $app->first_calls_made = $summary['first_calls_made'];
            $app->last_run_at = $summary['last_run_at'];
            $app->connected = !empty($app->user_token_enc);
        }
        return $apps;
    }

    public function updateApp($id, $fields) {
        $this->ensureInstalled();
        $allowed = array('name', 'app_id', 'app_secret', 'selected_permissions',
            'user_token_enc', 'fb_user_id', 'fb_user_name', 'connected_at', 'granted_permissions');
        $data = array('updated_at' => date('Y-m-d H:i:s'));
        foreach ($allowed as $k) {
            if (array_key_exists($k, $fields)) {
                $data[$k] = $fields[$k];
            }
        }
        $this->db->table($this->appsTable())->where('id', (int) $id)->update($data);
    }

    public function deleteApp($id) {
        $this->ensureInstalled();
        $this->db->table($this->callsTable())->where('app_record_id', (int) $id)->delete();
        $this->db->table($this->appsTable())->where('id', (int) $id)->delete();
    }

    public function selectedPermissions($app) {
        $decoded = json_decode(isset($app->selected_permissions) ? (string) $app->selected_permissions : '[]', true);
        return Warmup::filterSelected(is_array($decoded) ? $decoded : array());
    }

    public function grantedPermissions($app) {
        $decoded = json_decode(isset($app->granted_permissions) ? (string) $app->granted_permissions : '[]', true);
        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : array();
    }

    // ---- Call history ----

    public function recordCall($appRecordId, $appId, $permission, $endpoint, $tokenType, $result) {
        $this->ensureInstalled();
        $this->db->table($this->callsTable())->insert(array(
            'app_record_id' => (int) $appRecordId,
            'app_id' => (string) $appId,
            'permission' => (string) $permission,
            'endpoint' => substr((string) $endpoint, 0, 255),
            'token_type' => (string) $tokenType,
            'http_status' => (int) $result['http_status'],
            'success' => !empty($result['success']) ? 1 : 0,
            'message' => substr((string) $result['message'], 0, 500),
            'called_at' => date('Y-m-d H:i:s'),
        ));
    }

    /** Most recent calls for one app record, newest first. */
    public function recentCalls($appRecordId, $limit = 100) {
        $this->ensureInstalled();
        return $this->db->table($this->callsTable())
            ->where('app_record_id', (int) $appRecordId)
            ->orderBy('id', 'DESC')->limit((int) $limit)
            ->get()->getResult();
    }

    /**
     * First successful call time per permission — when the ~24h
     * availability clock started for that permission.
     * Returns permission => 'Y-m-d H:i:s'.
     */
    public function firstSuccessAt($appRecordId) {
        $this->ensureInstalled();
        $rows = $this->db->table($this->callsTable())
            ->select('permission, MIN(called_at) AS first_at')
            ->where('app_record_id', (int) $appRecordId)->where('success', 1)
            ->groupBy('permission')->get()->getResult();
        $out = array();
        foreach ($rows as $r) {
            $out[$r->permission] = $r->first_at;
        }
        return $out;
    }

    /** first_calls_made = distinct permissions with a successful call. */
    public function callSummary($appRecordId) {
        $this->ensureInstalled();
        $row = $this->db->table($this->callsTable())
            ->select('COUNT(DISTINCT CASE WHEN success = 1 AND permission NOT LIKE \'(%\' THEN permission END) AS first_calls_made, MAX(called_at) AS last_run_at')
            ->where('app_record_id', (int) $appRecordId)
            ->get()->getRow();
        return array(
            'first_calls_made' => $row ? (int) $row->first_calls_made : 0,
            'last_run_at' => $row ? $row->last_run_at : null,
        );
    }
}
