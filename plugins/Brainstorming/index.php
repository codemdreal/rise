<?php
/*
Plugin Name: Brainstorming
Plugin URL: https://intern.digi5.net/brainstorming
Description: DIGI5 Brainstorming whiteboards inside every RISE project. Create one or many Excalidraw boards per project, draw together live with named mouse cursors, and every board autosaves to the CRM database. No plugin key or activation key needed.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/
if (!class_exists('Brainstorming\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Store.php';
}
register_installation_hook("Brainstorming", function () { (new \Brainstorming\Libraries\Store())->install(); });
register_activation_hook("Brainstorming", function () { (new \Brainstorming\Libraries\Store())->install(); });
register_deactivation_hook("Brainstorming", function () {});
register_uninstallation_hook("Brainstorming", function () { (new \Brainstorming\Libraries\Store())->uninstall(); });

app_hooks()->add_filter('app_filter_staff_left_menu', function ($sidebar_menu) {
    $sidebar_menu["brainstorming"] = array("name" => "brainstorming", "url" => "brainstorming",
        "class" => "edit-3", "sub_pages" => array("brainstorming"));
    return $sidebar_menu;
});

// Brainstorming tab inside every RISE project page (staff). Key = lang key, value = AJAX url.
app_hooks()->add_filter('app_filter_team_members_project_details_tab', function ($tabs, $project_id = 0) {
    $tabs["brainstorming"] = "brainstorming/tab/" . (int) $project_id;
    return $tabs;
});
