<?php
/*
Plugin Name: Rise REST API
Plugin URL: https://intern.digi5.net/rest_api_settings
Description: REST API v1 for Rise CRM (mobile/app clients). Email + password login issues a bearer token; projects, tasks, clients, leads, invoices, tickets, team members and notifications with RISE role permissions and client scoping. Rate limited, audited, no delete endpoints. Admin settings under Settings > Plugins > Rise REST API.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/

// The plugin namespace is only autoloaded once the plugin is ACTIVATED
// (app/Config/Autoload.php), so during install/activate/uninstall the
// Store class is not autoloadable yet and the hooks would fatal — which
// leaves the Plugins page spinner running forever. Load explicitly.
if (!class_exists('RiseRestApi\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Permissions.php';
    require_once __DIR__ . '/Libraries/Store.php';
}

register_installation_hook("RiseRestApi", function () {
    (new \RiseRestApi\Libraries\Store())->install();
});

register_activation_hook("RiseRestApi", function () {
    // Idempotent: also covers installs where the plugin files were copied
    // in manually instead of uploaded through the plugin installer.
    (new \RiseRestApi\Libraries\Store())->install();
});

register_deactivation_hook("RiseRestApi", function () {
    // Keep tokens/audit data on deactivation; uninstall removes them.
});

register_uninstallation_hook("RiseRestApi", function () {
    (new \RiseRestApi\Libraries\Store())->uninstall();
});

// Settings sidebar entry (admin settings menu). The name is a language
// key, translated in Language/<locale>/custom_lang.php.
app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "rise_rest_api", "url" => "rest_api_settings");
    return $settings_menu;
});

// The API is called by external app clients with a bearer token (no
// browser session), so it must be exempt from browser CSRF protection.
// The settings page (rest_api_settings) deliberately keeps CSRF.
app_hooks()->add_filter('app_filter_app_csrf_exclude_uris', function ($uris) {
    $uris[] = "api/v1";
    $uris[] = "api/v1/*";
    $uris[] = "api/v1.*+";
    return $uris;
});
