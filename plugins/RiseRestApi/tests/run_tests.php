<?php
/**
 * Standalone test harness for the Rise REST API plugin.
 * Run: php plugins/RiseRestApi/tests/run_tests.php
 * No CodeIgniter boot or database needed: token/password/pagination
 * helpers, permission decisions, entity config and the routing table
 * are tested directly.
 */

require __DIR__ . '/../Libraries/Permissions.php';
require __DIR__ . '/../Libraries/Store.php';
require __DIR__ . '/../Libraries/ApiException.php';
require __DIR__ . '/../Libraries/CrmApi.php';

use RiseRestApi\Libraries\CrmApi;
use RiseRestApi\Libraries\Permissions;
use RiseRestApi\Libraries\Store;

$failures = 0;
function check($label, $condition) {
    global $failures;
    if ($condition) {
        echo "PASS  $label\n";
    } else {
        echo "FAIL  $label\n";
        $failures++;
    }
}

function user($type, $isAdmin = 0, $id = 5, $clientId = null) {
    return (object) array('id' => $id, 'user_type' => $type,
        'is_admin' => $isAdmin, 'client_id' => $clientId, 'role_id' => 2);
}

// --- tokens ---------------------------------------------------------------
$plain = Store::newTokenPlain();
check('token prefix + length', strpos($plain, 'rise_api_') === 0 && strlen($plain) === 9 + 48);
check('tokens are unique', Store::newTokenPlain() !== Store::newTokenPlain());
check('token hash is sha256 hex', Store::hashToken($plain) === hash('sha256', $plain)
    && strlen(Store::hashToken($plain)) === 64);
check('hash never equals plaintext', Store::hashToken($plain) !== $plain);
check('bearer parse', Store::bearerToken('Bearer abc123') === 'abc123'
    && Store::bearerToken('bearer abc123') === 'abc123'
    && Store::bearerToken('abc123') === null
    && Store::bearerToken('') === null && Store::bearerToken(null) === null);
check('expiry from days', Store::expiryFromDays(30, 1700000000)
    === date('Y-m-d H:i:s', 1700000000 + 30 * 86400));
check('isExpired', Store::isExpired('2000-01-01 00:00:00') === true
    && Store::isExpired('2999-01-01 00:00:00') === false
    && Store::isExpired(null) === false);

// --- password verification (Users_model replication) -----------------------
$bcrypt = password_hash('secret-pass', PASSWORD_BCRYPT);
check('bcrypt password verifies', strlen($bcrypt) === 60
    && Store::verifyPassword('secret-pass', $bcrypt) === true);
check('bcrypt wrong password rejected', Store::verifyPassword('wrong', $bcrypt) === false);
check('legacy md5 verifies', Store::verifyPassword('secret-pass', md5('secret-pass')) === true);
check('legacy md5 wrong rejected', Store::verifyPassword('wrong', md5('secret-pass')) === false);
check('empty password/hash rejected', Store::verifyPassword('', $bcrypt) === false
    && Store::verifyPassword('x', '') === false && Store::verifyPassword('x', null) === false);

// --- pagination -------------------------------------------------------------
check('pagination defaults', Store::pagination(null, null) === array(25, 0));
check('pagination clamps limit', Store::pagination(500, 0) === array(100, 0)
    && Store::pagination(0, 0) === array(1, 0));
check('pagination clamps offset', Store::pagination(10, -5) === array(10, 0)
    && Store::pagination('10', '20') === array(10, 20));

// --- clean user / clean row ---------------------------------------------------
$clean = Store::cleanUser((object) array('id' => 3, 'first_name' => 'A', 'last_name' => 'B',
    'email' => 'a@b.c', 'user_type' => 'staff', 'is_admin' => 1, 'client_id' => 0,
    'role_id' => 0, 'password' => 'should-not-leak'));
check('cleanUser strips password', !isset($clean['password']) && $clean['is_admin'] === 1
    && $clean['client_id'] === null);
$row = CrmApi::cleanRow((object) array('id' => 1, 'title' => 'T', 'password' => 'x',
    'public_key' => 'y', 'stripe_customer_id' => 'z'));
check('cleanRow strips secrets', $row === array('id' => 1, 'title' => 'T'));

// --- permissions parsing -------------------------------------------------------
check('parse serialized permissions',
    Permissions::parse(serialize(array('client' => 'own'))) === array('client' => 'own'));
check('parse garbage permissions', Permissions::parse('not serialized') === array()
    && Permissions::parse(null) === array() && Permissions::parse(array('a' => 1)) === array('a' => 1));

// --- admin ----------------------------------------------------------------------
$admin = user('staff', 1, 1);
foreach (array('projects', 'tasks', 'clients', 'leads', 'invoices', 'tickets',
    'dashboard', 'team-members') as $entity) {
    check("admin can read $entity", Permissions::can($admin, array(), $entity, 'read'));
}
check('admin scope all', Permissions::scopeType($admin, array(), 'clients') === 'all');

// --- staff without role permissions ----------------------------------------------
$staff = user('staff', 0, 5);
check('staff no-perms: projects member-scoped',
    Permissions::scopeType($staff, array(), 'projects') === 'member'
    && Permissions::can($staff, array(), 'projects', 'read'));
check('staff no-perms: cannot create project/task',
    !Permissions::can($staff, array(), 'projects', 'create')
    && !Permissions::can($staff, array(), 'tasks', 'create'));
check('staff no-perms: no clients/leads/invoices/tickets',
    !Permissions::can($staff, array(), 'clients', 'read')
    && !Permissions::can($staff, array(), 'leads', 'read')
    && !Permissions::can($staff, array(), 'invoices', 'read')
    && !Permissions::can($staff, array(), 'tickets', 'read'));
check('staff: dashboard + team + notifications allowed',
    Permissions::can($staff, array(), 'dashboard', 'read')
    && Permissions::can($staff, array(), 'team-members', 'read')
    && Permissions::can($staff, array(), 'notifications', 'read'));
check('hide_team_members_list blocks team list',
    !Permissions::can($staff, array('hide_team_members_list' => '1'), 'team-members', 'read'));
check('do_not_show_projects blocks projects/tasks',
    !Permissions::can($staff, array('do_not_show_projects' => '1'), 'projects', 'read')
    && Permissions::scopeType($staff, array('do_not_show_projects' => '1'), 'projects') === 'none');

// --- staff with role permissions ---------------------------------------------------
$perms = array(
    'can_manage_all_projects' => '1', 'client' => 'own', 'lead' => 'own',
    'invoice' => 'manage_own_client_invoices', 'ticket' => 'assigned_only',
    'show_assigned_tasks_only' => '1',
);
check('manage-all-projects scope', Permissions::scopeType($staff, $perms, 'projects') === 'all'
    && Permissions::can($staff, $perms, 'projects', 'create')
    && Permissions::can($staff, $perms, 'tasks', 'create'));
check('assigned-only tasks scope wins over manage-all',
    Permissions::scopeType($staff, $perms, 'tasks') === 'assigned');
check('client own scope', Permissions::scopeType($staff, $perms, 'clients') === 'own'
    && Permissions::can($staff, $perms, 'clients', 'update'));
check('lead own scope', Permissions::scopeType($staff, $perms, 'leads') === 'own');
check('invoice own-client scope, read-only surface',
    Permissions::scopeType($staff, $perms, 'invoices') === 'own_client'
    && Permissions::can($staff, $perms, 'invoices', 'read')
    && !Permissions::can($staff, $perms, 'invoices', 'create'));
check('ticket assigned_only scope', Permissions::scopeType($staff, $perms, 'tickets') === 'assigned_only');
check('client read_only cannot write',
    Permissions::can($staff, array('client' => 'read_only'), 'clients', 'read')
    && !Permissions::can($staff, array('client' => 'read_only'), 'clients', 'create')
    && Permissions::scopeType($staff, array('client' => 'read_only'), 'clients') === 'all');
check('client specific scope', Permissions::scopeType($staff,
    array('client' => 'specific', 'client_specific' => '2,3'), 'clients') === 'specific');
check('invoice own-created scope', Permissions::scopeType($staff,
    array('invoice' => 'manage_only_own_created_invoices'), 'invoices') === 'own_created');
check('task status: assigned-only updater',
    Permissions::can($staff, array('can_update_only_assigned_tasks_status' => '1'), 'tasks', 'status')
    && !Permissions::can($staff, array('can_update_only_assigned_tasks_status' => '1'), 'tasks', 'update')
    && Permissions::canUpdateTaskStatusRow($staff,
        array('can_update_only_assigned_tasks_status' => '1'),
        (object) array('assigned_to' => 5))
    && !Permissions::canUpdateTaskStatusRow($staff,
        array('can_update_only_assigned_tasks_status' => '1'),
        (object) array('assigned_to' => 9)));
check('project update: own-created only',
    Permissions::canUpdateProjectRow($staff,
        array('can_edit_only_own_created_projects' => '1'),
        (object) array('created_by' => 5))
    && !Permissions::canUpdateProjectRow($staff,
        array('can_edit_only_own_created_projects' => '1'),
        (object) array('created_by' => 9)));

// --- client users ---------------------------------------------------------------------
$client = user('client', 0, 8, 42);
check('client scope is own company', Permissions::scopeType($client, array(), 'projects') === 'client_own'
    && Permissions::scopeType($client, array(), 'invoices') === 'client_own'
    && Permissions::scopeType($client, array(), 'tickets') === 'client_own'
    && Permissions::scopeType($client, array(), 'clients') === 'none');
check('client can read projects/invoices, create+reply tickets',
    Permissions::can($client, array(), 'projects', 'read')
    && Permissions::can($client, array(), 'invoices', 'read')
    && Permissions::can($client, array(), 'tickets', 'create')
    && Permissions::can($client, array(), 'tickets', 'reply'));
check('client cannot write projects/invoices or see staff areas',
    !Permissions::can($client, array(), 'projects', 'create')
    && !Permissions::can($client, array(), 'projects', 'update')
    && !Permissions::can($client, array(), 'invoices', 'create')
    && !Permissions::can($client, array(), 'clients', 'read')
    && !Permissions::can($client, array(), 'leads', 'read')
    && !Permissions::can($client, array(), 'tasks', 'read')
    && !Permissions::can($client, array(), 'team-members', 'read')
    && !Permissions::can($client, array(), 'dashboard', 'read'));
check('client admin flag never grants admin', !Permissions::isAdmin(user('client', 1, 8, 42)));

// --- entity config -----------------------------------------------------------------------
$entities = CrmApi::entities();
foreach (array('projects', 'tasks', 'clients', 'leads', 'invoices', 'tickets') as $name) {
    check("entity $name configured", isset($entities[$name]['table'], $entities[$name]['model'],
        $entities[$name]['fields'], $entities[$name]['required']));
}
check('leads/clients split by is_lead', $entities['leads']['where']['is_lead'] === 1
    && $entities['clients']['where']['is_lead'] === 0
    && $entities['leads']['defaults']['is_lead'] === 1);
$picked = CrmApi::pickFields($entities['projects'],
    array('title' => '  X ', 'evil' => 'drop', 'price' => 10, 'deadline' => ''));
check('pickFields whitelists + trims', $picked === array('title' => 'X', 'price' => 10));

// --- routing table -------------------------------------------------------------------------
$routes = file_get_contents(__DIR__ . '/../Config/Routes.php');
$expected = array(
    "post('api/v1/auth/login'", "post('api/v1/auth/logout'", "get('api/v1/auth/me'",
    "get('api/v1/dashboard/stats'",
    "get('api/v1/projects'", "post('api/v1/projects'", "put('api/v1/projects/(:num)'",
    "get('api/v1/tasks'", "post('api/v1/tasks'", "post('api/v1/tasks/(:num)/status'",
    "get('api/v1/task-statuses'",
    "get('api/v1/clients'", "post('api/v1/clients'", "put('api/v1/clients/(:num)'",
    "get('api/v1/leads'", "post('api/v1/leads'", "put('api/v1/leads/(:num)'",
    "get('api/v1/invoices'", "get('api/v1/invoices/(:num)'",
    "get('api/v1/tickets'", "post('api/v1/tickets'", "post('api/v1/tickets/(:num)/reply'",
    "get('api/v1/team-members'", "get('api/v1/notifications'",
    "post('api/v1/notifications/(:num)/read'",
    "options('api/v1/(:any)'", "get('rest_api_settings'",
);
foreach ($expected as $route) {
    check("route $route", strpos($routes, $route) !== false);
}
check('no DELETE routes', strpos($routes, '->delete(') === false);

// --- language files (all 12 RISE locales) ------------------------------------------------------
foreach (array('czech', 'dutch', 'english', 'french', 'german', 'greek', 'italian',
    'norwegian', 'polish', 'portuguese', 'russian', 'spanish') as $locale) {
    $file = __DIR__ . '/../Language/' . $locale . '/custom_lang.php';
    $lang = file_exists($file) ? include $file : null;
    check("language $locale", is_array($lang) && !empty($lang['rise_rest_api']));
}

// --- plugin entry ------------------------------------------------------------------------------
$index = file_get_contents(__DIR__ . '/../index.php');
check('plugin header + hooks + menu + csrf exclude',
    strpos($index, 'Plugin Name: Rise REST API') !== false
    && strpos($index, 'Author: DIGI5 LTD') !== false
    && strpos($index, 'register_installation_hook("RiseRestApi"') !== false
    && strpos($index, 'register_activation_hook("RiseRestApi"') !== false
    && strpos($index, 'register_uninstallation_hook("RiseRestApi"') !== false
    && strpos($index, '"name" => "rise_rest_api", "url" => "rest_api_settings"') !== false
    && strpos($index, 'app_filter_app_csrf_exclude_uris') !== false);

echo $failures ? "\n$failures FAILURE(S)\n" : "\nALL TESTS PASSED\n";
exit($failures ? 1 : 0);
