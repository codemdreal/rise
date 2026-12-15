<?php
/*
Plugin Name: Rise MCP
Plugin URL: https://intern.digi5.net/mcp_settings
Description: Model Context Protocol (MCP) server for Rise CRM. Connect AI clients by pasting the /mcp URL and approving (OAuth 2.1), or with admin-only bearer tokens. Read/read-write scopes, optional admin allowlist and audit log.
Version: 1.1.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/

// The plugin namespace is only autoloaded once the plugin is ACTIVATED
// (app/Config/Autoload.php), so during install/activate/uninstall the
// Store class is not autoloadable yet and the hooks would fatal — which
// leaves the Plugins page spinner running forever. Load explicitly.
if (!class_exists('RiseMcp\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/OAuth.php';
    require_once __DIR__ . '/Libraries/Store.php';
}

register_installation_hook("RiseMcp", function () {
    (new \RiseMcp\Libraries\Store())->install();
});

register_activation_hook("RiseMcp", function () {
    // Idempotent: also covers installs where the plugin files were copied
    // in manually instead of uploaded through the plugin installer.
    (new \RiseMcp\Libraries\Store())->install();
});

register_deactivation_hook("RiseMcp", function () {
    // Keep tokens/audit data on deactivation; uninstall removes them.
});

register_uninstallation_hook("RiseMcp", function () {
    (new \RiseMcp\Libraries\Store())->uninstall();
});

// Settings sidebar entry (admin settings menu).
app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "rise_mcp", "url" => "mcp_settings");
    return $settings_menu;
});

// The MCP endpoint is called by external AI clients with a bearer token,
// so it must be exempt from browser CSRF protection.
app_hooks()->add_filter('app_filter_app_csrf_exclude_uris', function ($uris) {
    $uris[] = "mcp";
    $uris[] = "mcp/index";
    // OAuth endpoints called by external AI clients (no browser session).
    // oauth/authorize POST deliberately keeps CSRF: it is the consent form.
    $uris[] = "oauth/register";
    $uris[] = "oauth/token";
    $uris[] = "oauth/revoke";
    $uris[] = ".well-known/oauth-protected-resource";
    $uris[] = ".well-known/oauth-protected-resource/mcp";
    $uris[] = ".well-known/oauth-authorization-server";
    $uris[] = ".well-known/oauth-authorization-server/mcp";
    return $uris;
});
