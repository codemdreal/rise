<?php

namespace RiseRestApi\Config;

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 *
 * Discovered automatically (app/Config/Modules.php enables route
 * auto-discovery and the plugin folder is a PSR-4 namespace root).
 * Routes work with clean URLs (/api/v1/...) and with the index.php
 * prefix, because CodeIgniter strips indexPage either way.
 * No DELETE routes exist by design.
 */
$api = '\\RiseRestApi\\Controllers\\Api';

// Auth
$routes->post('api/v1/auth/login', $api . '::login');
$routes->post('api/v1/auth/logout', $api . '::logout');
$routes->get('api/v1/auth/me', $api . '::me');

// Dashboard
$routes->get('api/v1/dashboard/stats', $api . '::dashboard_stats');

// Projects
$routes->get('api/v1/projects', $api . '::projects_list');
$routes->get('api/v1/projects/(:num)', $api . '::project_get/$1');
$routes->post('api/v1/projects', $api . '::project_create');
$routes->put('api/v1/projects/(:num)', $api . '::project_update/$1');
$routes->patch('api/v1/projects/(:num)', $api . '::project_update/$1');
$routes->post('api/v1/projects/(:num)', $api . '::project_update/$1');

// Tasks + task statuses
$routes->get('api/v1/tasks', $api . '::tasks_list');
$routes->get('api/v1/tasks/(:num)', $api . '::task_get/$1');
$routes->post('api/v1/tasks', $api . '::task_create');
$routes->put('api/v1/tasks/(:num)', $api . '::task_update/$1');
$routes->patch('api/v1/tasks/(:num)', $api . '::task_update/$1');
$routes->post('api/v1/tasks/(:num)', $api . '::task_update/$1');
$routes->post('api/v1/tasks/(:num)/status', $api . '::task_status/$1');
$routes->get('api/v1/task-statuses', $api . '::task_statuses_list');

// Clients
$routes->get('api/v1/clients', $api . '::clients_list');
$routes->get('api/v1/clients/(:num)', $api . '::client_get/$1');
$routes->post('api/v1/clients', $api . '::client_create');
$routes->put('api/v1/clients/(:num)', $api . '::client_update/$1');
$routes->patch('api/v1/clients/(:num)', $api . '::client_update/$1');
$routes->post('api/v1/clients/(:num)', $api . '::client_update/$1');

// Leads
$routes->get('api/v1/leads', $api . '::leads_list');
$routes->get('api/v1/leads/(:num)', $api . '::lead_get/$1');
$routes->post('api/v1/leads', $api . '::lead_create');
$routes->put('api/v1/leads/(:num)', $api . '::lead_update/$1');
$routes->patch('api/v1/leads/(:num)', $api . '::lead_update/$1');
$routes->post('api/v1/leads/(:num)', $api . '::lead_update/$1');

// Invoices (read-only)
$routes->get('api/v1/invoices', $api . '::invoices_list');
$routes->get('api/v1/invoices/(:num)', $api . '::invoice_get/$1');

// Tickets
$routes->get('api/v1/tickets', $api . '::tickets_list');
$routes->get('api/v1/tickets/(:num)', $api . '::ticket_get/$1');
$routes->post('api/v1/tickets', $api . '::ticket_create');
$routes->post('api/v1/tickets/(:num)/reply', $api . '::ticket_reply/$1');

// Team members + notifications
$routes->get('api/v1/team-members', $api . '::team_members_list');
$routes->get('api/v1/notifications', $api . '::notifications_list');
$routes->post('api/v1/notifications/(:num)/read', $api . '::notification_read/$1');

// CORS preflight for the whole API surface
$routes->options('api/v1', $api . '::cors');
$routes->options('api/v1/(:any)', $api . '::cors');

// Admin settings page (inside the CRM, session + CSRF protected)
$routes->get('rest_api_settings', '\\RiseRestApi\\Controllers\\Rest_api_settings::index');
$routes->post('rest_api_settings/(:any)', '\\RiseRestApi\\Controllers\\Rest_api_settings::$1');

// Unknown API routes answer JSON 404 (must stay last)
$routes->add('api/v1', $api . '::not_found');
$routes->add('api/v1/(:any)', $api . '::not_found');
