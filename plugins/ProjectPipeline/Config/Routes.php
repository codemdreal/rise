<?php
namespace ProjectPipeline\Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
// Pipelines live inside a RISE project: the tab is the only entry point.
// project_pipeline/tab/<riseProjectId>[/<pipelineId>]
$routes->get('project_pipeline/tab/(:num)/(:num)', '\ProjectPipeline\Controllers\Project_pipeline::tab/$1/$2');
$routes->get('project_pipeline/tab/(:num)', '\ProjectPipeline\Controllers\Project_pipeline::tab/$1');
// Standalone page is only a notice (+ admin rescue for legacy unlinked pipelines).
$routes->get('project_pipeline', '\ProjectPipeline\Controllers\Project_pipeline::index');
$routes->post('project_pipeline/create_pipeline', '\ProjectPipeline\Controllers\Project_pipeline::create_pipeline');
$routes->post('project_pipeline/save_project', '\ProjectPipeline\Controllers\Project_pipeline::save_project');
$routes->post('project_pipeline/delete_project', '\ProjectPipeline\Controllers\Project_pipeline::delete_project');
$routes->post('project_pipeline/restore_project', '\ProjectPipeline\Controllers\Project_pipeline::restore_project');
$routes->post('project_pipeline/attach_pipeline', '\ProjectPipeline\Controllers\Project_pipeline::attach_pipeline');
$routes->post('project_pipeline/save_item', '\ProjectPipeline\Controllers\Project_pipeline::save_item');
$routes->post('project_pipeline/delete_item', '\ProjectPipeline\Controllers\Project_pipeline::delete_item');
$routes->post('project_pipeline/save_permissions', '\ProjectPipeline\Controllers\Project_pipeline::save_permissions');
$routes->post('project_pipeline/convert_feature', '\ProjectPipeline\Controllers\Project_pipeline::convert_feature');
$routes->post('project_pipeline/convert_task', '\ProjectPipeline\Controllers\Project_pipeline::convert_task');
$routes->post('project_pipeline/save_project_permissions', '\ProjectPipeline\Controllers\Project_pipeline::save_project_permissions');
