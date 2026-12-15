<?php
/*
Plugin Name: FB App Warmup
Plugin URL: https://intern.digi5.net/fb_warmup
Description: Manage many Meta (Facebook) apps and make the first/primary Graph API call for every selected permission of each app, so the ~24h permission-availability clock starts. Admin tool under Settings > Plugins > FB App Warmup.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/

// The plugin namespace is only autoloaded once the plugin is ACTIVATED
// (app/Config/Autoload.php), so during install/activate/uninstall the
// Store class is not autoloadable yet and the hooks would fatal — which
// leaves the Plugins page spinner running forever. Load explicitly.
if (!class_exists('FbAppWarmup\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Warmup.php';
    require_once __DIR__ . '/Libraries/Store.php';
}

register_installation_hook("FbAppWarmup", function () {
    (new \FbAppWarmup\Libraries\Store())->install();
});

register_activation_hook("FbAppWarmup", function () {
    // Idempotent: also covers installs where the plugin files were copied
    // in manually instead of uploaded through the plugin installer.
    (new \FbAppWarmup\Libraries\Store())->install();
});

register_deactivation_hook("FbAppWarmup", function () {
    // Keep apps/history on deactivation; uninstall removes them.
});

register_uninstallation_hook("FbAppWarmup", function () {
    (new \FbAppWarmup\Libraries\Store())->uninstall();
});

// Settings sidebar entry (admin settings menu). The name is a language
// key, translated in Language/<locale>/custom_lang.php.
app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "fb_app_warmup", "url" => "fb_warmup");
    return $settings_menu;
});

// The Facebook OAuth callback arrives as a cross-site GET redirect.
app_hooks()->add_filter('app_filter_app_csrf_exclude_uris', function ($uris) {
    $uris[] = "fb_warmup/callback";
    return $uris;
});
