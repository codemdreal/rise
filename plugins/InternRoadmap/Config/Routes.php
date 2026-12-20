<?php
namespace InternRoadmap\Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->get('intern_roadmap', '\InternRoadmap\Controllers\Intern_roadmap::index');
$routes->post('intern_roadmap/save_topic', '\InternRoadmap\Controllers\Intern_roadmap::save_topic');
$routes->post('intern_roadmap/delete_topic', '\InternRoadmap\Controllers\Intern_roadmap::delete_topic');
$routes->post('intern_roadmap/save_department', '\InternRoadmap\Controllers\Intern_roadmap::save_department');
$routes->post('intern_roadmap/delete_department', '\InternRoadmap\Controllers\Intern_roadmap::delete_department');
