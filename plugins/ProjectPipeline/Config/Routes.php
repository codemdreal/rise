<?php
namespace ProjectPipeline\Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->get('project_pipeline/tab/(:num)', '\ProjectPipeline\Controllers\Project_pipeline::tab/$1');
$routes->get('project_pipeline', '\ProjectPipeline\Controllers\Project_pipeline::index');
$routes->post('project_pipeline/save_project', '\ProjectPipeline\Controllers\Project_pipeline::save_project');
$routes->post('project_pipeline/delete_project', '\ProjectPipeline\Controllers\Project_pipeline::delete_project');
$routes->post('project_pipeline/save_item', '\ProjectPipeline\Controllers\Project_pipeline::save_item');
$routes->post('project_pipeline/delete_item', '\ProjectPipeline\Controllers\Project_pipeline::delete_item');
$routes->post('project_pipeline/save_permissions', '\ProjectPipeline\Controllers\Project_pipeline::save_permissions');
$routes->post('project_pipeline/convert_feature', '\ProjectPipeline\Controllers\Project_pipeline::convert_feature');
$routes->post('project_pipeline/convert_task', '\ProjectPipeline\Controllers\Project_pipeline::convert_task');
$routes->post('project_pipeline/save_project_permissions', '\ProjectPipeline\Controllers\Project_pipeline::save_project_permissions');
