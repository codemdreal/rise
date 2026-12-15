<?php

namespace Config;

/**
 * Multi tenancy: the tenant of the current request.
 *
 * The tenant id scopes writable/ (writable/tenants/<id>/: cache, logs, session, uploads, debugbar),
 * the cookie names and the cache keys of a tenant.
 *
 * It's read by app/Config/Paths.php, before the framework starts. So the autoloader, .env,
 * config() and the database can't be used here.
 *
 * Set the tenant id in one of these ways:
 * - Server variable RISE_TENANT_ID (nginx: fastcgi_param RISE_TENANT_ID acme; apache: SetEnv RISE_TENANT_ID acme)
 * - \Config\Tenant::set_id("acme") before app/Config/Paths.php is loaded (ex. in index.php, after resolving the tenant)
 *
 * Allowed characters: A-Z a-z 0-9 _ - (max 64). Empty = no tenant (the shared writable/ and unprefixed cookies are used).
 */
class Tenant {

    private static $id = null;

    public static function set_id($id) {
        if (self::$id !== null) {
            return false; //the paths and cookies are already built with the previous id
        }

        self::$id = self::is_enabled() ? self::_clean_id($id) : "";
        return true;
    }

    public static function get_id() {
        if (self::$id === null) {
            self::$id = self::is_enabled() ? self::_clean_id(self::_find_id()) : "";
        }

        return self::$id;
    }

    //the autoloader might not be ready, so read the default value of App::$multi_tenancy without config()
    public static function is_enabled() {
        static $enabled = null;

        if ($enabled === null) {
            if (!class_exists(App::class, false)) {
                require_once __DIR__ . '/../../system/Config/BaseConfig.php';
                require_once __DIR__ . '/App.php';
            }

            $app_config = get_class_vars(App::class);
            $enabled = (bool) ($app_config["multi_tenancy"] ?? false);
        }

        return $enabled;
    }

    //writable/tenants/<id> of the current tenant, created on the first request of the tenant
    public static function get_writable_directory($writable_directory) {
        $tenant_id = self::get_id();
        if (!$tenant_id) {
            return $writable_directory;
        }

        $tenant_directory = rtrim($writable_directory, '\\/ ') . '/tenants/' . $tenant_id;
        foreach (array("cache", "logs", "session", "uploads", "debugbar") as $folder) {
            $folder_path = $tenant_directory . '/' . $folder;
            if (!is_dir($folder_path) && !@mkdir($folder_path, 0755, true) && !is_dir($folder_path)) {
                return $writable_directory; //not writable, use the shared one instead of breaking the app
            }

            if (!is_file($folder_path . '/index.html')) {
                @copy($writable_directory . '/index.html', $folder_path . '/index.html');
            }
        }

        return $tenant_directory;
    }

    //cookie and cache key prefix of the current tenant
    public static function get_prefix() {
        $tenant_id = self::get_id();
        return $tenant_id ? $tenant_id . "_" : "";
    }

    private static function _find_id() {
        $id = $_SERVER["RISE_TENANT_ID"] ?? getenv("RISE_TENANT_ID");
        return is_string($id) ? $id : "";
    }

    private static function _clean_id($id) {
        $id = trim((string) $id);
        return preg_match('/^[A-Za-z0-9_-]{1,64}$/', $id) ? $id : "";
    }
}
