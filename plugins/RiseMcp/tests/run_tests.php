<?php
/**
 * Standalone test harness for the MCP dispatch + auth/scope logic.
 * Run: php plugins/RiseMcp/tests/run_tests.php
 * No CodeIgniter boot or database needed: Store/CrmTools are stubbed at
 * the Server boundary, and Store::summarize is tested directly.
 */

require __DIR__ . '/../Libraries/Server.php';
require __DIR__ . '/../Libraries/Store.php';
require __DIR__ . '/../Libraries/OAuth.php';
require __DIR__ . '/../Libraries/ErrorLogs.php';
require __DIR__ . '/../Libraries/CrmTools.php';

use RiseMcp\Libraries\Server;
use RiseMcp\Libraries\Store;
use RiseMcp\Libraries\OAuth;
use RiseMcp\Libraries\ErrorLogs;
use RiseMcp\Libraries\CrmTools;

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


// --- OAuth discovery ---
$base = 'https://intern.example.com';
$prm = OAuth::protectedResourceMetadata($base);
check('protected-resource resource', $prm['resource'] === $base . '/mcp');
check('protected-resource authorization_servers', $prm['authorization_servers'] === array($base));
check('protected-resource scopes', $prm['scopes_supported'] === array('read', 'read_write'));
$asm = OAuth::authorizationServerMetadata($base);
check('auth-server issuer/endpoints', $asm['issuer'] === $base
    && $asm['authorization_endpoint'] === $base . '/oauth/authorize'
    && $asm['token_endpoint'] === $base . '/oauth/token'
    && $asm['registration_endpoint'] === $base . '/oauth/register'
    && $asm['revocation_endpoint'] === $base . '/oauth/revoke');
check('auth-server grants/PKCE', $asm['grant_types_supported'] === array('authorization_code', 'refresh_token')
    && $asm['code_challenge_methods_supported'] === array('S256')
    && $asm['response_types_supported'] === array('code'));
check('www-authenticate header', OAuth::wwwAuthenticate($base)
    === 'Bearer resource_metadata="' . $base . '/.well-known/oauth-protected-resource"');

// --- 401 carries WWW-Authenticate ---
$audit3 = array();
$sAuth = new Server(
    function ($b) { return array('error' => 'Invalid token'); },
    function () { return array(); },
    function () { return null; },
    function () use (&$audit3) {},
    OAuth::wwwAuthenticate($base)
);
$r = $sAuth->handle($rpc('ping'), null);
check('401 has WWW-Authenticate resource_metadata', $r['status'] === 401
    && isset($r['headers']['WWW-Authenticate'])
    && strpos($r['headers']['WWW-Authenticate'], '/.well-known/oauth-protected-resource') !== false);

// --- dynamic client registration validation ---
$reg = OAuth::validateRegistration(array(
    'client_name' => 'ChatGPT',
    'redirect_uris' => array('https://chatgpt.com/connector/oauth/abc'),
    'grant_types' => array('authorization_code', 'refresh_token'),
    'response_types' => array('code'),
    'token_endpoint_auth_method' => 'none',
));
check('DCR valid public client', isset($reg['client']) && $reg['client']['client_name'] === 'ChatGPT');
check('DCR loopback http allowed', isset(OAuth::validateRegistration(array(
    'redirect_uris' => array('http://localhost:6274/oauth/callback')))['client']));
check('DCR non-loopback http rejected', isset(OAuth::validateRegistration(array(
    'redirect_uris' => array('http://evil.example.com/cb')))['error']));
check('DCR fragment rejected', isset(OAuth::validateRegistration(array(
    'redirect_uris' => array('https://example.com/cb#frag')))['error']));
check('DCR missing redirect_uris rejected', isset(OAuth::validateRegistration(array())['error']));
check('DCR bad grant rejected', isset(OAuth::validateRegistration(array(
    'redirect_uris' => array('https://example.com/cb'),
    'grant_types' => array('password')))['error']));
check('DCR defaults to public client (none)', OAuth::validateRegistration(array(
    'redirect_uris' => array('https://example.com/cb')))['client']['token_endpoint_auth_method'] === 'none');

// --- authorize validation ---
$client = (object) array('client_id' => 'rise_client_x',
    'redirect_uris' => json_encode(array('https://chatgpt.com/connector/oauth/abc')));
$verifier = str_repeat('a', 43);
$challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
$goodParams = array('client_id' => 'rise_client_x',
    'redirect_uri' => 'https://chatgpt.com/connector/oauth/abc',
    'response_type' => 'code', 'code_challenge' => $challenge,
    'code_challenge_method' => 'S256', 'scope' => 'read_write', 'state' => 'xyz');
$v = OAuth::validateAuthorizeParams($goodParams, $client);
check('authorize valid params', isset($v['params']) && $v['params']['scope'] === 'read_write'
    && $v['params']['state'] === 'xyz');
$v = OAuth::validateAuthorizeParams($goodParams, null);
check('authorize unknown client not redirectable', $v['error'] === 'invalid_client' && $v['redirectable'] === false);
$bad = $goodParams; $bad['redirect_uri'] = 'https://evil.example.com/cb';
$v = OAuth::validateAuthorizeParams($bad, $client);
check('authorize redirect_uri mismatch not redirectable', isset($v['error']) && $v['redirectable'] === false);
$bad = $goodParams; unset($bad['code_challenge'], $bad['code_challenge_method']);
$v = OAuth::validateAuthorizeParams($bad, $client);
check('authorize PKCE required', isset($v['error']) && $v['redirectable'] === true);
$bad = $goodParams; $bad['code_challenge_method'] = 'plain';
check('authorize plain PKCE rejected', isset(OAuth::validateAuthorizeParams($bad, $client)['error']));
$bad = $goodParams; $bad['response_type'] = 'token';
check('authorize response_type=code only', isset(OAuth::validateAuthorizeParams($bad, $client)['error']));
$bad = $goodParams; $bad['scope'] = 'admin:all';
$v = OAuth::validateAuthorizeParams($bad, $client);
check('authorize invalid scope', $v['error'] === 'invalid_scope');
check('redirectWith appends code+state', OAuth::redirectWith('https://x.example/cb', array('code' => 'c1', 'state' => 's'))
    === 'https://x.example/cb?code=c1&state=s');

// --- scope parsing / consent choice ---
check('scope default read_write', OAuth::parseScope(null)['scope'] === 'read_write');
check('scope read only', OAuth::parseScope('read')['requested_write'] === false);
check('scope aliases + offline_access', OAuth::parseScope('mcp:read mcp:write offline_access')['scope'] === 'read_write');
check('scope unknown invalid', OAuth::parseScope('openid')['valid'] === false);
check('consent cannot exceed request', OAuth::scopeWithinRequest('read_write', false) === false
    && OAuth::scopeWithinRequest('read', false) === true
    && OAuth::scopeWithinRequest('read_write', true) === true);

// --- PKCE ---
check('PKCE S256 verify ok', OAuth::pkceVerify($verifier, $challenge));
check('PKCE wrong verifier rejected', !OAuth::pkceVerify(str_repeat('b', 43), $challenge));
check('PKCE short verifier rejected', !OAuth::pkceVerify('short', $challenge));

// --- code/token expiry + hashing (single-use/rotation enforced in Store) ---
check('expiry past', OAuth::isExpired(date('Y-m-d H:i:s', time() - 60)));
check('expiry future', !OAuth::isExpired(date('Y-m-d H:i:s', time() + 600)));
check('secret hashing stable', OAuth::hashSecret('rise_code_x') === hash('sha256', 'rise_code_x'));
check('generated secrets prefixed', strpos(OAuth::newAuthCode(), 'rise_code_') === 0
    && strpos(OAuth::newRefreshToken(), 'rise_refresh_') === 0
    && strpos(OAuth::newClientId(), 'rise_client_') === 0);

// --- eligibility (non-admin denial) ---
$mkUser = function ($overrides) {
    return (object) array_merge(array('id' => 5, 'deleted' => 0, 'user_type' => 'staff',
        'is_admin' => 1, 'status' => 'active', 'disable_login' => 0), $overrides);
};
check('admin eligible', OAuth::eligibilityError($mkUser(array()), array()) === null);
check('non-admin staff denied', OAuth::eligibilityError($mkUser(array('is_admin' => 0)), array()) !== null);
check('client denied', OAuth::eligibilityError($mkUser(array('user_type' => 'client', 'is_admin' => 0)), array()) !== null);
check('inactive admin denied', OAuth::eligibilityError($mkUser(array('status' => 'inactive')), array()) !== null);
check('allowlist excludes admin', OAuth::eligibilityError($mkUser(array()), array(9)) !== null);
check('allowlist includes admin', OAuth::eligibilityError($mkUser(array()), array(5, 9)) === null);


// --- error log tools ---
$logDir = sys_get_temp_dir() . '/rise_mcp_logs_' . getmypid();
@mkdir($logDir, 0777, true);
$lines = array();
for ($i = 1; $i <= 600; $i++) {
    $lines[] = "line $i " . ($i === 599 ? 'CRITICAL boom password=hunter2 Bearer abc.def.ghi' : 'info');
}
file_put_contents($logDir . '/log-2026-12-15.log', implode("\n", $lines) . "\n");
file_put_contents($logDir . '/install.log', "installed ok\napi_key: sk-live-1234567890abcdef\n");
file_put_contents($logDir . '/not-a-log.txt', "secret\n");
$logs = new ErrorLogs($logDir);
$list = $logs->listFiles();
$names = array_column($list['files'], 'file');
check('error_logs_list only .log files', in_array('log-2026-12-15.log', $names, true)
    && in_array('install.log', $names, true) && !in_array('not-a-log.txt', $names, true));
check('error_logs_list has size/modified', isset($list['files'][0]['size_bytes'], $list['files'][0]['modified']));
$read = $logs->read('log-2026-12-15.log', 10);
check('error_log_read tail lines', $read['lines_returned'] === 10
    && strpos($read['content'], 'line 600') !== false
    && strpos($read['content'], 'line 100 ') === false);
$read = $logs->read('log-2026-12-15.log', 10000);
check('error_log_read capped at 500 lines', $read['lines_returned'] <= 500);
$read = $logs->read('log-2026-12-15.log', 200, 'CRITICAL');
check('error_log_read search filter', $read['lines_returned'] === 1
    && strpos($read['content'], 'CRITICAL') !== false);
check('error_log_read redacts password + bearer', strpos($read['content'], 'hunter2') === false
    && strpos($read['content'], 'abc.def.ghi') === false
    && strpos($read['content'], '[redacted]') !== false);
$read = $logs->read('install.log');
check('error_log_read redacts api key', strpos($read['content'], 'sk-live') === false);
foreach (array('../Database.php', '../../app/Config/Database.php', '/etc/passwd.log',
    'sub/dir.log', '..log', 'log-2026-12-15.log/../install.log', 'not-a-log.txt') as $evil) {
    $rejected = false;
    try {
        $logs->read($evil);
    } catch (Throwable $e) {
        $rejected = true;
    }
    check("error_log_read traversal rejected: $evil", $rejected);
}
check('isLogFilename valid', ErrorLogs::isLogFilename('log-2026-12-15.log'));
check('redact db url + rise token', strpos(
    ErrorLogs::redact('mysql://rise:s3cret@db/rise rise_mcp_abcdef123456'), 's3cret') === false
    && strpos(ErrorLogs::redact('token rise_mcp_abcdef123456'), 'abcdef') === false);
@unlink($logDir . '/log-2026-12-15.log');
@unlink($logDir . '/install.log');
@unlink($logDir . '/not-a-log.txt');
@rmdir($logDir);

// --- role permission validation ---
$norm = CrmTools::validatePermissions(array('can_create_tasks' => true, 'can_delete_tasks' => '', 'leave' => '', 'client' => 'read_only'));
check('permission bool normalized', $norm['can_create_tasks'] === '1' && $norm['can_delete_tasks'] === '');
check('permission enum kept', $norm['client'] === 'read_only' && $norm['leave'] === '');
foreach (array(array('nope' => '1'), array('can_create_tasks' => 'yes'), array('leave' => 'own'), array()) as $badPerms) {
    $rejected = false;
    try { CrmTools::validatePermissions($badPerms); } catch (Throwable $e) { $rejected = true; }
    check('permission invalid rejected: ' . json_encode($badPerms), $rejected);
}
$spec = CrmTools::permissionSpec();
check('permission spec covers admin+delete keys', isset($spec['can_manage_all_kinds_of_settings'], $spec['can_delete_projects'], $spec['invoice']));

// --- pipeline + brainstorming tool definitions (v1.2.0) ---
$defs = (new ReflectionClass(CrmTools::class))->newInstanceWithoutConstructor()->definitions();
$names = array_column($defs, 'name');
check('tool names unique', count(array_unique($names)) === count($names));
foreach (array('pipeline_list','pipeline_get','pipeline_create','pipeline_update','pipeline_delete','pipeline_restore',
    'pipeline_item_list','pipeline_item_create','pipeline_item_update','pipeline_item_delete',
    'pipeline_convert_feature','pipeline_convert_task',
    'brainstorm_board_list','brainstorm_board_get','brainstorm_board_create','brainstorm_board_update',
    'brainstorm_board_delete','brainstorm_board_restore') as $toolName) {
    check("tool defined: $toolName", in_array($toolName, $names, true));
}
$byName = array();
foreach ($defs as $d) $byName[$d['name']] = $d;
check('pipeline_list is read', empty($byName['pipeline_list']['write']));
check('pipeline_delete is write + confirm required',
    !empty($byName['pipeline_delete']['write'])
    && in_array('confirm', $byName['pipeline_delete']['inputSchema']['required'], true));
check('brainstorm_board_delete confirm required',
    in_array('confirm', $byName['brainstorm_board_delete']['inputSchema']['required'], true));

echo $failures === 0 ? "\nALL TESTS PASSED\n" : "\n$failures TEST(S) FAILED\n";
exit($failures === 0 ? 0 : 1);
