<?php
/*
Plugin Name: Rise MCP
Plugin URL: https://intern.digi5.net/mcp_settings
Description: Model Context Protocol (MCP) server for Rise CRM. Admin-only bearer tokens, read/read-write scopes, optional admin allowlist and audit log. Endpoint: POST /mcp
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/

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
    $settings_menu["plugins"][] = array("name" => "Rise MCP", "url" => "mcp_settings");
    return $settings_menu;
});

// The MCP endpoint is called by external AI clients with a bearer token,
// so it must be exempt from browser CSRF protection.
app_hooks()->add_filter('app_filter_app_csrf_exclude_uris', function ($uris) {
    $uris[] = "mcp";
    $uris[] = "mcp/index";
    return $uris;
});
