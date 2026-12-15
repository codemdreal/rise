<?php

namespace SocialLogin\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Discovered automatically (app/Config/Modules.php enables route
 * auto-discovery and the plugin folder is a PSR-4 namespace root).
 */
$routes->get('social_login/google', '\SocialLogin\Controllers\Social_login::google');
$routes->get('social_login/google/callback', '\SocialLogin\Controllers\Social_login::google_callback');
$routes->get('social_login/facebook', '\SocialLogin\Controllers\Social_login::facebook');
$routes->get('social_login/facebook/callback', '\SocialLogin\Controllers\Social_login::facebook_callback');
$routes->get('social_login/connect', '\SocialLogin\\Controllers\\Social_login::connect');
$routes->get('social_login/connect/google', '\SocialLogin\\Controllers\\Social_login::connect_google');
$routes->get('social_login/connect/facebook', '\SocialLogin\\Controllers\\Social_login::connect_facebook');
$routes->get('social_login_settings', '\SocialLogin\Controllers\Social_login_settings::index');
$routes->post('social_login_settings/save', '\SocialLogin\Controllers\Social_login_settings::save');
