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

// OAuth 2.1 discovery + authorization server (MCP-spec). Literal dots in
// .well-known are fine: '.' is in permittedURIChars and the route regex
// matches the literal dot.
$routes->get('.well-known/oauth-protected-resource', '\\RiseMcp\\Controllers\\Oauth::protected_resource');
$routes->get('.well-known/oauth-protected-resource/mcp', '\\RiseMcp\\Controllers\\Oauth::protected_resource');
$routes->get('.well-known/oauth-authorization-server', '\\RiseMcp\\Controllers\\Oauth::authorization_server');
$routes->get('.well-known/oauth-authorization-server/mcp', '\\RiseMcp\\Controllers\\Oauth::authorization_server');
$routes->post('oauth/register', '\\RiseMcp\\Controllers\\Oauth::register');
$routes->get('oauth/authorize', '\\RiseMcp\\Controllers\\Oauth::authorize');
$routes->post('oauth/authorize', '\\RiseMcp\\Controllers\\Oauth::authorize');
$routes->post('oauth/token', '\\RiseMcp\\Controllers\\Oauth::token');
$routes->post('oauth/revoke', '\\RiseMcp\\Controllers\\Oauth::revoke');
$routes->options('mcp', '\\RiseMcp\\Controllers\\Oauth::cors');
$routes->options('oauth/register', '\\RiseMcp\\Controllers\\Oauth::cors');
$routes->options('oauth/token', '\\RiseMcp\\Controllers\\Oauth::cors');
$routes->options('oauth/revoke', '\\RiseMcp\\Controllers\\Oauth::cors');
