<?php

namespace FbAppWarmup\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Discovered automatically (app/Config/Modules.php enables route
 * auto-discovery and the plugin folder is a PSR-4 namespace root).
 */
$routes->get('fb_warmup', '\FbAppWarmup\Controllers\Fb_warmup::index');
$routes->post('fb_warmup/add', '\FbAppWarmup\Controllers\Fb_warmup::add');
$routes->post('fb_warmup/run_all', '\FbAppWarmup\Controllers\Fb_warmup::run_all');
$routes->get('fb_warmup/callback', '\FbAppWarmup\Controllers\Fb_warmup::callback');
$routes->get('fb_warmup/app/(:num)', '\FbAppWarmup\Controllers\Fb_warmup::app/$1');
$routes->post('fb_warmup/save/(:num)', '\FbAppWarmup\Controllers\Fb_warmup::save/$1');
$routes->post('fb_warmup/delete/(:num)', '\FbAppWarmup\Controllers\Fb_warmup::delete/$1');
$routes->post('fb_warmup/connect/(:num)', '\FbAppWarmup\Controllers\Fb_warmup::connect/$1');
$routes->post('fb_warmup/disconnect/(:num)', '\FbAppWarmup\Controllers\Fb_warmup::disconnect/$1');
$routes->post('fb_warmup/run/(:num)', '\FbAppWarmup\Controllers\Fb_warmup::run/$1');
