<?php
namespace SipCalling\Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->get('sip_calling', '\SipCalling\Controllers\Sip_calling::index');
$routes->get('sip_calling/config', '\SipCalling\Controllers\Sip_calling::config');
$routes->post('sip_calling/log_start', '\SipCalling\Controllers\Sip_calling::log_start');
$routes->post('sip_calling/log_end', '\SipCalling\Controllers\Sip_calling::log_end');
$routes->post('sip_calling/log_note', '\SipCalling\Controllers\Sip_calling::log_note');
$routes->get('sip_calling/client_tab/(:num)', '\SipCalling\Controllers\Sip_calling::client_tab/$1');
$routes->get('sip_calling/lead_tab/(:num)', '\SipCalling\Controllers\Sip_calling::lead_tab/$1');
$routes->get('sip_calling_settings', '\SipCalling\Controllers\Sip_calling_settings::index');
$routes->post('sip_calling_settings/save', '\SipCalling\Controllers\Sip_calling_settings::save');
$routes->post('sip_calling_settings/test', '\SipCalling\Controllers\Sip_calling_settings::test');
