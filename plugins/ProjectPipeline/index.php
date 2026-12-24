<?php
/*
Plugin Name: Project Pipeline
Plugin URL: https://intern.digi5.net/project_pipeline
Description: Pipelines live inside RISE projects, like Brainstorming boards: open a project, use its Project Pipeline tab, create one or many pipelines for that project. Stages Idea, Features picked by version (v1/v2), UI Mockup, Database Design, Frontend and Backend, each item with assignee and status. View / Edit / Supervise permission levels per role or person, managed in a Permissions popup. No sidebar menu, no standalone pipelines: without a project a pipeline cannot be created.
Version: 1.3.1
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

// No sidebar menu (v1.3): pipelines are project-dependent and live only as a
// tab inside each RISE project page, same as Brainstorming boards.
app_hooks()->add_filter('app_filter_team_members_project_details_tab', function ($tabs, $project_id = 0) {
    $tabs["project_pipeline"] = "project_pipeline/tab/" . (int) $project_id;
    return $tabs;
});
