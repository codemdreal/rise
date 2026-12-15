<?php

namespace RiseMcp\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Discovered automatically (app/Config/Modules.php enables route
 * auto-discovery and the plugin folder is a PSR-4 namespace root).
 * Routes work with clean URLs (/mcp) and with the index.php prefix
 * (/index.php/mcp), because CodeIgniter strips indexPage either way.
 */
$routes->post('mcp', '\RiseMcp\Controllers\Mcp::index');
$routes->get('mcp', '\RiseMcp\Controllers\Mcp::index');
$routes->get('mcp_settings', '\RiseMcp\Controllers\Mcp_settings::index');
$routes->post('mcp_settings/(:any)', '\RiseMcp\Controllers\Mcp_settings::$1');
$routes->get('mcp_settings/(:any)', '\RiseMcp\Controllers\Mcp_settings::$1');
