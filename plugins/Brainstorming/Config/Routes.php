<?php
namespace Brainstorming\Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->get('brainstorming/tab/(:num)', '\Brainstorming\Controllers\Brainstorming::tab/$1');
$routes->get('brainstorming/board/(:num)', '\Brainstorming\Controllers\Brainstorming::board/$1');
$routes->get('brainstorming/verify_token', '\Brainstorming\Controllers\Brainstorming::verify_token');
$routes->get('brainstorming', '\Brainstorming\Controllers\Brainstorming::index');
$routes->post('brainstorming/create_board', '\Brainstorming\Controllers\Brainstorming::create_board');
$routes->post('brainstorming/rename_board', '\Brainstorming\Controllers\Brainstorming::rename_board');
$routes->post('brainstorming/delete_board', '\Brainstorming\Controllers\Brainstorming::delete_board');
$routes->post('brainstorming/save', '\Brainstorming\Controllers\Brainstorming::save');
