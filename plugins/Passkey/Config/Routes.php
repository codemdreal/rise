<?php
namespace Passkey\Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->get('passkey/manage', '\Passkey\Controllers\Passkey::manage');
$routes->post('passkey/register_options', '\Passkey\Controllers\Passkey::register_options');
$routes->post('passkey/register_verify', '\Passkey\Controllers\Passkey::register_verify');
$routes->post('passkey/login_options', '\Passkey\Controllers\Passkey::login_options');
$routes->post('passkey/login_verify', '\Passkey\Controllers\Passkey::login_verify');
$routes->post('passkey/delete', '\Passkey\Controllers\Passkey::delete');
$routes->post('passkey/rename', '\Passkey\Controllers\Passkey::rename');
$routes->get('passkey_settings', '\Passkey\Controllers\Passkey_settings::index');
$routes->post('passkey_settings/save', '\Passkey\Controllers\Passkey_settings::save');
