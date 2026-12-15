<?php
/**
 * Standalone test harness for the MCP dispatch + auth/scope logic.
 * Run: php plugins/RiseMcp/tests/run_tests.php
 * No CodeIgniter boot or database needed: Store/CrmTools are stubbed at
 * the Server boundary, and Store::summarize is tested directly.
 */

require __DIR__ . '/../Libraries/Server.php';
require __DIR__ . '/../Libraries/Store.php';

use RiseMcp\Libraries\Server;
use RiseMcp\Libraries\Store;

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

function makeServer($scope, &$audit) {
    $auth = function ($bearer) use ($scope) {
        if ($bearer !== 'rise_mcp_testtoken') {
            return array('error' => 'Invalid token');
        }
        return array(
            'token' => (object) array('id' => 7, 'scope' => $scope),
            'user' => (object) array('id' => 1, 'is_admin' => 1),
        );
    };
    $defs = function () {
        return array(
            array('name' => 'projects_list', 'description' => 'List', 'write' => false,
                'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
            array('name' => 'project_create', 'description' => 'Create', 'write' => true,
                'inputSchema' => array('type' => 'object', 'properties' => array('title' => array('type' => 'string')))),
            array('name' => 'boom', 'description' => 'Throws', 'write' => false,
                'inputSchema' => array('type' => 'object', 'properties' => new stdClass())),
        );
    };
    $exec = function ($name, $args, $user) {
        if ($name === 'boom') {
            throw new RuntimeException('kaboom');
        }
        return array('tool' => $name, 'args' => $args, 'user' => $user->id);
    };
    $auditor = function ($tid, $uid, $tool, $args, $ok, $err, $ip) use (&$audit) {
        $audit[] = array($tool, $ok, $err);
    };
    return new Server($auth, $defs, $exec, $auditor);
}

$H = 'Bearer rise_mcp_testtoken';
$rpc = function ($method, $params = array(), $id = 1) {
    return json_encode(array('jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params));
};

// --- auth ---
$audit = array();
$s = makeServer('read_write', $audit);
$r = $s->handle($rpc('ping'), null);
check('missing token => 401', $r['status'] === 401);
$r = $s->handle($rpc('ping'), 'Bearer wrong');
check('wrong token => 401', $r['status'] === 401);
check('bearer parsing', Server::bearerToken('Bearer abc') === 'abc' && Server::bearerToken('abc') === null);

// --- initialize / ping / notification ---
$r = $s->handle($rpc('initialize', array('protocolVersion' => '2025-03-26')), $H);
check('initialize negotiates known version', $r['body']['result']['protocolVersion'] === '2025-03-26');
check('initialize serverInfo', $r['body']['result']['serverInfo']['name'] === 'rise-mcp');
$r = $s->handle($rpc('initialize', array('protocolVersion' => '1999-01-01')), $H);
check('initialize falls back to latest', $r['body']['result']['protocolVersion'] === '2025-06-18');
$r = $s->handle($rpc('ping'), $H);
check('ping ok', $r['status'] === 200 && isset($r['body']['result']));
$r = $s->handle(json_encode(array('jsonrpc' => '2.0', 'method' => 'notifications/initialized')), $H);
check('notification => 202 no body', $r['status'] === 202 && $r['body'] === null);
$r = $s->handle('not json', $H);
check('parse error => 400', $r['status'] === 400);
$r = $s->handle($rpc('nope/method'), $H);
check('unknown method => -32601', $r['body']['error']['code'] === -32601);

// --- tools/list scope filtering ---
$r = $s->handle($rpc('tools/list'), $H);
check('read_write sees write tools', count($r['body']['result']['tools']) === 3);
$audit2 = array();
$sRead = makeServer('read', $audit2);
$r = $sRead->handle($rpc('tools/list'), $H);
$names = array_column($r['body']['result']['tools'], 'name');
check('read token hides write tools', !in_array('project_create', $names, true) && in_array('projects_list', $names, true));

// --- tools/call ---
$r = $s->handle($rpc('tools/call', array('name' => 'projects_list', 'arguments' => array('limit' => 5))), $H);
check('tools/call ok', $r['body']['result']['isError'] === false
    && strpos($r['body']['result']['content'][0]['text'], 'projects_list') !== false);
$r = $sRead->handle($rpc('tools/call', array('name' => 'project_create', 'arguments' => array('title' => 'X'))), $H);
check('read token cannot write', $r['body']['result']['isError'] === true);
$r = $s->handle($rpc('tools/call', array('name' => 'missing_tool')), $H);
check('unknown tool => -32602', $r['body']['error']['code'] === -32602);
$r = $s->handle($rpc('tools/call', array('name' => 'boom')), $H);
check('executor exception => isError', $r['body']['result']['isError'] === true
    && strpos($r['body']['result']['content'][0]['text'], 'kaboom') !== false);
check('audit recorded calls', count($audit) >= 3);

// --- audit redaction ---
$summary = Store::summarize(array('title' => 'Hi', 'password' => 'hunter2', 'nested' => array('api_key' => 'abc')));
check('audit redacts secrets', strpos($summary, 'hunter2') === false && strpos($summary, '[redacted]') !== false);

echo $failures === 0 ? "\nALL TESTS PASSED\n" : "\n$failures TEST(S) FAILED\n";
exit($failures === 0 ? 0 : 1);
