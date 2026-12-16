<?php

namespace RiseWebhooks\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 * Auto-discovered like the other plugins (Modules route discovery).
 */
$routes->post('webhook/in/(:segment)', '\RiseWebhooks\Controllers\Webhook_incoming::receive/$1');
$routes->get('webhooks_settings', '\RiseWebhooks\Controllers\Webhooks_settings::index');
$routes->post('webhooks_settings/(:any)', '\RiseWebhooks\Controllers\Webhooks_settings::$1');
$routes->get('webhooks_settings/(:any)', '\RiseWebhooks\Controllers\Webhooks_settings::$1');
