<?php
/*
Plugin Name: Project Pipeline
Plugin URL: https://intern.digi5.net/project_pipeline
Description: Project board for developer and DevOps interns: Idea, Features picked by version (v1/v2), UI Mockup, Database Design, Frontend and Backend tasks, each with assignee and status. Pipeline projects link to RISE Projects and appear as a Pipeline tab inside the project page. Admin controls plugin access and per-project visibility by role or person.
Version: 1.1.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/
if (!class_exists('ProjectPipeline\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Store.php';
}
register_installation_hook("ProjectPipeline", function () { (new \ProjectPipeline\Libraries\Store())->install(); });
register_activation_hook("ProjectPipeline", function () { (new \ProjectPipeline\Libraries\Store())->install(); });
register_deactivation_hook("ProjectPipeline", function () {});
register_uninstallation_hook("ProjectPipeline", function () { (new \ProjectPipeline\Libraries\Store())->uninstall(); });

app_hooks()->add_filter('app_filter_staff_left_menu', function ($sidebar_menu) {
    $sidebar_menu["project_pipeline"] = array("name" => "project_pipeline", "url" => "project_pipeline", "class" => "layers",
        "sub_pages" => array("project_pipeline"));
    return $sidebar_menu;
});

// Pipeline tab inside the RISE project page (staff). Key = lang key, value = AJAX url.
app_hooks()->add_filter('app_filter_team_members_project_details_tab', function ($tabs, $project_id = 0) {
    $tabs["project_pipeline"] = "project_pipeline/tab/" . (int) $project_id;
    return $tabs;
});
