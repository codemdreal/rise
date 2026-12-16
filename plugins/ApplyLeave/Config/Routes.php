<?php
namespace ApplyLeave\Config;
use CodeIgniter\Router\RouteCollection;
/** @var RouteCollection $routes */
$routes->get('leave_apply', '\ApplyLeave\Controllers\Apply_leave::index');
$routes->post('leave_apply/apply', '\ApplyLeave\Controllers\Apply_leave::apply');
$routes->post('leave_apply/decide', '\ApplyLeave\Controllers\Apply_leave::decide');
$routes->post('leave_apply/cancel', '\ApplyLeave\Controllers\Apply_leave::cancel');
$routes->get('leave_apply_settings', '\ApplyLeave\Controllers\Apply_leave_settings::index');
$routes->post('leave_apply_settings/save', '\ApplyLeave\Controllers\Apply_leave_settings::save');
$routes->post('leave_apply_settings/save_allowance', '\ApplyLeave\Controllers\Apply_leave_settings::save_allowance');
$routes->post('leave_apply_settings/save_type', '\ApplyLeave\Controllers\Apply_leave_settings::save_type');
$routes->post('leave_apply_settings/delete_type', '\ApplyLeave\Controllers\Apply_leave_settings::delete_type');
