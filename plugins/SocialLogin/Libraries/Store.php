<?php

namespace SocialLogin\Libraries;

/**
 * Settings + account-link storage for the Social Login plugin.
 * Uses the app database connection and its configured table prefix.
 * Client secrets live only in social_login_settings and are shown masked.
 */
class Store {

    private $db;
    private $prefix;
    private $ensured = false;

    const KEYS = array(
        'google_enabled', 'google_client_id', 'google_client_secret',
        'facebook_enabled', 'facebook_client_id', 'facebook_client_secret',
        'allow_new_users', 'new_user_type', 'allowed_domains', 'require_connect',
    );

    public function __construct($db = null) {
        $this->db = $db ?: db_connect('default');
        $this->prefix = $this->db->getPrefix();
    }

    public function settingsTable() {
        return $this->prefix . 'social_login_settings';
    }

    public function linksTable() {
        return $this->prefix . 'social_login_links';
    }

    public function ensureInstalled() {
        if ($this->ensured) {
            return;
        }
        $this->ensured = true;
        if (!$this->db->tableExists($this->settingsTable())) {
            $this->install();
        }
    }

    public function install() {
        $s = $this->settingsTable();
        $l = $this->linksTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$s` (
            `setting_key` VARCHAR(80) NOT NULL,
            `setting_value` TEXT NULL,
            PRIMARY KEY (`setting_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$l` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `user_id` INT UNSIGNED NOT NULL,
            `provider` VARCHAR(20) NOT NULL,
            `provider_user_id` VARCHAR(120) NOT NULL DEFAULT '',
            `email` VARCHAR(190) NOT NULL DEFAULT '',
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `provider_user` (`provider`, `provider_user_id`),
            KEY `user_id` (`user_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function uninstall() {
        $this->db->query("DROP TABLE IF EXISTS `" . $this->linksTable() . "`");
        $this->db->query("DROP TABLE IF EXISTS `" . $this->settingsTable() . "`");
    }

    public function get($key, $default = '') {
        $this->ensureInstalled();
        $row = $this->db->table($this->settingsTable())
            ->where('setting_key', $key)->get()->getRow();
        return $row ? (string) $row->setting_value : $default;
    }

    public function set($key, $value) {
        $this->ensureInstalled();
        $exists = $this->db->table($this->settingsTable())
            ->where('setting_key', $key)->countAllResults() > 0;
        if ($exists) {
            $this->db->table($this->settingsTable())
                ->where('setting_key', $key)
                ->update(array('setting_value' => (string) $value));
        } else {
            $this->db->table($this->settingsTable())->insert(array(
                'setting_key' => $key,
                'setting_value' => (string) $value,
            ));
        }
    }

    /** All settings with defaults applied (secrets included — admin code only). */
    public function all() {
        $defaults = array(
            'google_enabled' => '0', 'google_client_id' => '', 'google_client_secret' => '',
            'facebook_enabled' => '0', 'facebook_client_id' => '', 'facebook_client_secret' => '',
            'allow_new_users' => '0', 'new_user_type' => 'client', 'allowed_domains' => '', 'require_connect' => '1',
        );
        foreach ($defaults as $k => $v) {
            $defaults[$k] = $this->get($k, $v);
        }
        return $defaults;
    }

    public function providerConfig($provider) {
        $s = $this->all();
        return array(
            'enabled' => ($s[$provider . '_enabled'] ?? '0') === '1',
            'client_id' => trim($s[$provider . '_client_id'] ?? ''),
            'client_secret' => trim($s[$provider . '_client_secret'] ?? ''),
        );
    }

    public function providerReady($provider) {
        $c = $this->providerConfig($provider);
        return $c['enabled'] && $c['client_id'] !== '' && $c['client_secret'] !== '';
    }

    public function readyProviders() {
        return array_values(array_filter(array('google', 'facebook'), function ($p) {
            return $this->providerReady($p);
        }));
    }

    public function requireConnect() {
        return $this->get('require_connect', '1') === '1';
    }

    public function linksForUser($userId) {
        $this->ensureInstalled();
        return $this->db->table($this->linksTable())
            ->where('user_id', (int) $userId)->get()->getResult();
    }

    public function linkedProviders($userId) {
        return array_values(array_unique(array_map(function ($r) { return $r->provider; }, $this->linksForUser($userId))));
    }

    public function findLink($provider, $providerUserId) {
        $this->ensureInstalled();
        if ((string) $providerUserId === '') {
            return null;
        }
        return $this->db->table($this->linksTable())
            ->where('provider', $provider)
            ->where('provider_user_id', (string) $providerUserId)
            ->get()->getRow();
    }

    public function recordLink($userId, $provider, $providerUserId, $email) {
        $this->ensureInstalled();
        if ((string) $providerUserId === '') {
            return;
        }
        $existing = $this->findLink($provider, $providerUserId);
        if ($existing && (int) $existing->user_id === (int) $userId) {
            $this->db->table($this->linksTable())->where('id', $existing->id)
                ->update(array('email' => (string) $email));
            return;
        }
        if (!$existing) {
            $this->db->table($this->linksTable())->insert(array(
                'user_id' => (int) $userId,
                'provider' => $provider,
                'provider_user_id' => (string) $providerUserId,
                'email' => (string) $email,
                'created_at' => date('Y-m-d H:i:s'),
            ));
        }
    }
}
