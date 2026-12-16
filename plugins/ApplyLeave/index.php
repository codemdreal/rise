<?php
/*
Plugin Name: Apply for Leave
Plugin URL: https://intern.digi5.net/leave_apply_settings
Description: Team members apply for leave; admin or responsible person approves or rejects with a message. Uses the built-in leave data, types and notifications.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/
if (!class_exists('ApplyLeave\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Store.php';
}
register_installation_hook("ApplyLeave", function () { (new \ApplyLeave\Libraries\Store())->install(); });
register_activation_hook("ApplyLeave", function () { (new \ApplyLeave\Libraries\Store())->install(); });
register_deactivation_hook("ApplyLeave", function () {});
register_uninstallation_hook("ApplyLeave", function () { (new \ApplyLeave\Libraries\Store())->uninstall(); });

app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "apply_for_leave", "url" => "leave_apply_settings");
    return $settings_menu;
});
app_hooks()->add_filter('app_filter_staff_left_menu', function ($sidebar_menu) {
    $sidebar_menu["leave_apply"] = array("name" => "apply_for_leave", "url" => "leave_apply", "class" => "calendar",
        "sub_pages" => array("leave_apply", "leave_apply_settings"));
    return $sidebar_menu;
});
