<?php
/** Standalone tests for RiseWebhooks Logic (no CodeIgniter boot needed). */
require __DIR__ . '/../Libraries/Logic.php';

use RiseWebhooks\Libraries\Logic;

$pass = 0; $fail = 0;
function check($label, $cond) {
    global $pass, $fail;
    if ($cond) { $pass++; } else { $fail++; echo "FAIL: $label\n"; }
}

// Event derivation
check('project created', Logic::eventsForHook('insert', 'projects', array()) === array('project.created'));
check('task updated', Logic::eventsForHook('update', 'tasks', array('title' => 'x')) === array('task.updated'));
check('task status', Logic::eventsForHook('update', 'tasks', array('status_id' => 2)) === array('task.updated', 'task.status_changed'));
check('lead vs client', Logic::eventsForHook('insert', 'clients', array('is_lead' => 1)) === array('lead.created'));
check('client', Logic::eventsForHook('insert', 'clients', array('is_lead' => 0)) === array('client.created'));
check('invoice deleted', Logic::eventsForHook('delete', 'invoices', array()) === array('invoice.deleted'));
check('payment', Logic::eventsForHook('insert', 'invoice_payments', array()) === array('payment.received'));
check('payment update ignored', Logic::eventsForHook('update', 'invoice_payments', array()) === array());
check('unknown table', Logic::eventsForHook('insert', 'users', array()) === array());
check('own table unknown', Logic::eventsForHook('insert', 'webhook_deliveries', array()) === array());
check('catalogue has payment+test', in_array('payment.received', Logic::events(), true) && in_array('webhook.test', Logic::events(), true));
check('catalogue size', count(Logic::events()) === 26);

// Signing
$body = '{"event":"lead.created"}';
$sig = Logic::sign('whsec_abc', $body);
check('sign format', strpos($sig, 'sha256=') === 0 && strlen($sig) === 71);
check('verify ok', Logic::verify('whsec_abc', $body, $sig));
check('verify tampered', !Logic::verify('whsec_abc', $body . ' ', $sig));
check('verify wrong secret', !Logic::verify('whsec_xyz', $body, $sig));

// Retry schedule
check('retry 1m', Logic::retryDelay(1) === 60);
check('retry 12h', Logic::retryDelay(5) === 43200);
check('retry give up', Logic::retryDelay(6) === null);
check('max attempts', Logic::maxAttempts() === 6);

// Mapping
$payload = array('name' => 'Acme', 'contact' => array('phone' => '+8801', 'email' => 'a@b.c'), 'message' => 'Hello');
$mapped = Logic::mapPayload($payload, array('company_name' => 'name', 'phone' => 'contact.phone', 'evil' => 'name'), array('company_name', 'phone'));
check('explicit mapping', $mapped === array('company_name' => 'Acme', 'phone' => '+8801'));
$auto = Logic::mapPayload($payload, array(), array('company_name', 'phone', 'description'));
check('auto aliases', $auto['company_name'] === 'Acme' && $auto['description'] === 'Hello');
$autoTask = Logic::mapPayload(array('title' => 'Fix it', 'points' => 3), array(), array('title', 'points'));
check('auto same-name', $autoTask === array('title' => 'Fix it', 'points' => 3));
check('dig missing', Logic::dig($payload, 'contact.nope') === null);
check('dig nested scalar', Logic::dig($payload, 'contact.email') === 'a@b.c');

// Payload cleaning
$p = Logic::payload('client.created', 5, array('company_name' => 'X', 'password' => 'secret'));
check('payload shape', $p['event'] === 'client.created' && $p['id'] === 5 && !isset($p['data']['password']));

// URL validation
check('https ok', Logic::validTargetUrl('https://example.com/hook'));
check('ftp blocked', !Logic::validTargetUrl('ftp://example.com'));
check('metadata blocked', !Logic::validTargetUrl('http://169.254.169.254/latest'));
check('garbage blocked', !Logic::validTargetUrl('not a url'));

// Incoming actions
$actions = Logic::incomingActions();
check('actions', array_keys($actions) === array('none', 'lead', 'client', 'task', 'project', 'ticket'));
check('lead defaults', $actions['lead']['defaults']['is_lead'] === 1);


// Visual builder helpers
$flat = Logic::flattenPayload(array('name' => 'Acme', 'contact' => array('phone' => '+8801', 'vip' => true), 'tags' => array('a', 'b')));
$paths = array_column($flat, 'path');
check('flatten nested', in_array('contact.phone', $paths, true) && in_array('tags.0', $paths, true));
check('flatten types', $flat[array_search('contact.vip', $paths)]['type'] === 'boolean');
check('target fields lead', isset(Logic::targetFields('lead')['company_name']));
check('target fields none', Logic::targetFields('none') === array());
check('sample payload', Logic::sampleIncomingPayload()['contact']['phone'] !== '');
check('outgoing sample', Logic::sampleOutgoingPayload('lead.created')['event'] === 'lead.created');

// Transforms: default + concat
$tp = array('first' => 'Md', 'last' => 'Real', 'city' => '');
check('transform concat', Logic::applyTransform($tp, array('concat' => array('first', 'last'), 'separator' => ' ')) === 'Md Real');
check('transform default', Logic::applyTransform($tp, array('path' => 'city', 'default' => 'Dhaka')) === 'Dhaka');
check('transform plain', Logic::applyTransform($tp, 'first') === 'Md');
$tm = Logic::mapPayload($tp, array('company_name' => array('concat' => array('first', 'last'))), array('company_name'));
check('mapPayload transform', $tm['company_name'] === 'Md Real');
$sm = Logic::sanitizeMapping(array('company_name' => array('path' => 'name', 'default' => 'X'), 'evil' => 'name', 'phone' => 'bad path!'), 'lead');
check('sanitize mapping object', isset($sm['company_name']['default']) && !isset($sm['evil']) && !isset($sm['phone']));

// Conditions
check('cond equals pass', Logic::evaluateConditions(array('source' => 'web'), array(array('path' => 'source', 'op' => 'equals', 'value' => 'web'))));
check('cond equals fail', !Logic::evaluateConditions(array('source' => 'ads'), array(array('path' => 'source', 'op' => 'equals', 'value' => 'web'))));
check('cond contains', Logic::evaluateConditions(array('msg' => 'Hello World'), array(array('path' => 'msg', 'op' => 'contains', 'value' => 'world'))));
check('cond exists/gt', Logic::evaluateConditions(array('amount' => 600), array(array('path' => 'amount', 'op' => 'gt', 'value' => '500'))));
check('cond empty passes', Logic::evaluateConditions(array(), array()));
check('sanitize conditions', count(Logic::sanitizeConditions(array(array('path' => 'a.b', 'op' => 'bogus', 'value' => '1'), array('path' => 'bad path')))) === 1);

// Dedupe
check('dedupe same', Logic::dedupeHash(array('id' => 7), 'id') === Logic::dedupeHash(array('id' => 7, 'x' => 1), 'id'));
check('dedupe missing null', Logic::dedupeHash(array(), 'id') === null);


// Multi-action pipeline
$pipe = Logic::sanitizeActions(array(
    array('key' => 'client', 'type' => 'client', 'mapping' => array('company_name' => 'name')),
    array('key' => 'proj', 'type' => 'project', 'mapping' => array('title' => 'project_title', 'client_id' => array('from_step' => 'client'))),
    array('key' => 'tasks', 'type' => 'task', 'loop_path' => 'items', 'enabled' => false,
        'mapping' => array('title' => 'title', 'project_id' => array('from_step' => 'proj')),
        'conditions' => array(array('path' => 'kind', 'op' => 'equals', 'value' => 'work'))),
    array('key' => 'client', 'type' => 'ticket', 'mapping' => array('title' => 'title')),
    array('type' => 'bogus'),
));
check('pipeline count', count($pipe) === 4);
check('pipeline order', $pipe[0]['type'] === 'client' && $pipe[1]['type'] === 'project' && $pipe[2]['loop_path'] === 'items');
check('pipeline disabled kept', $pipe[2]['enabled'] === false);
check('pipeline unique keys', $pipe[3]['key'] !== 'client');
check('pipeline from_step kept', $pipe[1]['mapping']['client_id']['from_step'] === 'client');
$linked = Logic::mapPayload(array('project_title' => 'Site'), $pipe[1]['mapping'], $actions['project']['fields'], array('client' => 42));
check('from_step resolves id', $linked['client_id'] === 42 && $linked['title'] === 'Site');
$legacy = Logic::endpointActions(array('action' => 'lead', 'mapping' => '{"company_name":"name"}'));
check('legacy single -> pipeline', count($legacy) === 1 && $legacy[0]['type'] === 'lead' && $legacy[0]['mapping']['company_name'] === 'name');
$multi = Logic::endpointActions(array('action' => 'lead', 'actions' => json_encode($pipe)));
check('stored pipeline wins', count($multi) === 4 && $multi[1]['type'] === 'project');
check('digRaw array', Logic::digRaw(array('items' => array(array('t' => 1))), 'items')[0]['t'] === 1);
check('project fields', isset(Logic::targetFields('project')['client_id']));


// n8n-style expressions
$ep = array('name' => 'Acme', 'contact' => array('email' => 'a@b.c'), 'amount' => 500, 'source' => 'web');
check('expr lone', Logic::resolveExpression($ep, '{{ $json.contact.email }}') === 'a@b.c');
check('expr keeps number', Logic::resolveExpression($ep, '{{ $json.amount }}') === 500);
check('expr mixed text', Logic::resolveExpression($ep, 'Lead {{ $json.name }} via {{ $json.source }}') === 'Lead Acme via web');
check('expr missing empty', Logic::resolveExpression($ep, 'x{{ $json.nope }}y') === 'xy');
check('expr step id', Logic::resolveExpression($ep, '{{ $steps.client }}', array('client' => 42)) === 42);
check('expr bracket', Logic::resolveExpression($ep, "{{ \$json['name'] }}") === 'Acme');
check('expr unsupported dropped', Logic::resolveExpression($ep, 'a {{ evil() }} b') === 'a  b');
check('sanitize expr keeps chip', Logic::sanitizeExpression('Hi {{ $json.name }} {{ phpinfo() }}') === 'Hi {{ $json.name }}');
$em = Logic::mapPayload($ep, array('company_name' => '{{ $json.name }} Ltd', 'phone' => array('expression' => '{{ $json.contact.phone }}', 'default' => 'n/a')), array('company_name', 'phone'));
check('mapPayload expression', $em['company_name'] === 'Acme Ltd' && $em['phone'] === 'n/a');
$esm = Logic::sanitizeMapping(array('company_name' => '{{ $json.name }}', 'website' => array('expression' => '{{ $json.site }}')), 'lead');
check('sanitize expression mapping', $esm['company_name']['expression'] === '{{ $json.name }}' && isset($esm['website']['expression']));

// Dry-run preview
$prev = Logic::previewPipeline(
    array('name' => 'Acme', 'title' => 'Site', 'items' => array(array('title' => 'A'), array('title' => 'B')), 'kind' => 'work'),
    array(
        array('key' => 'client', 'type' => 'client', 'mapping' => array('company_name' => '{{ $json.name }}')),
        array('key' => 'proj', 'type' => 'project', 'mapping' => array('title' => 'title')),
        array('key' => 'tasks', 'type' => 'task', 'loop_path' => 'items', 'mapping' => array('title' => 'title')),
        array('key' => 'skipme', 'type' => 'ticket', 'mapping' => array('title' => 'title'),
            'conditions' => array(array('path' => 'kind', 'op' => 'equals', 'value' => 'other'))),
        array('key' => 'bad', 'type' => 'lead', 'mapping' => array('phone' => 'nope')),
        array('key' => 'off', 'type' => 'task', 'enabled' => false, 'mapping' => array('title' => 'title')),
    ));
check('preview client', $prev[0]['status'] === 'would_create' && $prev[0]['data']['company_name'] === 'Acme');
check('preview auto-link placeholder', $prev[1]['data']['client_id'] === '(client id)');
check('preview loop', $prev[2]['loop_count'] === 2 && $prev[2]['data']['title'] === 'A' && $prev[2]['data']['project_id'] === '(project id)');
check('preview skipped', $prev[3]['status'] === 'skipped');
check('preview missing required', $prev[4]['status'] === 'error');
check('preview disabled', $prev[5]['status'] === 'disabled');


// Visual flow builder
$flow = Logic::sanitizeFlow(array(
    'nodes' => array(
        array('key' => 'trigger', 'type' => 'trigger', 'x' => 40, 'y' => 160),
        array('key' => 'if1', 'type' => 'condition', 'x' => 320, 'y' => 160,
            'conditions' => array(array('path' => 'amount', 'op' => 'gt', 'value' => '500'))),
        array('key' => 'lead1', 'type' => 'lead', 'x' => 600, 'y' => 60,
            'mapping' => array('company_name' => '{{ $json.name }}')),
        array('key' => 'task1', 'type' => 'task', 'x' => 600, 'y' => 280,
            'mapping' => array('title' => 'title')),
        array('key' => 'http1', 'type' => 'http', 'x' => 880, 'y' => 60,
            'config' => array('url' => 'https://example.com/hook', 'method' => 'POST',
                'auth_type' => 'bearer', 'auth_credential' => 'tok123')),
        array('key' => 'bogus', 'type' => 'nope'),
    ),
    'connections' => array(
        array('from' => 'trigger', 'to' => 'if1', 'port' => 'main'),
        array('from' => 'if1', 'to' => 'lead1', 'port' => 'true'),
        array('from' => 'if1', 'to' => 'task1', 'port' => 'false'),
        array('from' => 'lead1', 'to' => 'http1', 'port' => 'main'),
        array('from' => 'lead1', 'to' => 'lead1', 'port' => 'main'),
        array('from' => 'lead1', 'to' => 'ghost', 'port' => 'main'),
    ),
));
check('flow nodes sanitized', count($flow['nodes']) === 5);
check('flow conns sanitized', count($flow['connections']) === 4);
check('flow positions kept', $flow['nodes'][2]['x'] === 600 && $flow['nodes'][2]['y'] === 60);
check('flow http auth kept', $flow['nodes'][4]['config']['auth_type'] === 'bearer');
check('flow order from trigger', Logic::flowOrder($flow)[0] === 'trigger');
$fp = Logic::previewFlow(array('name' => 'Acme', 'title' => 'Fix', 'amount' => 900), $flow);
check('flow preview trigger', $fp['trigger']['status'] === 'triggered');
check('flow preview true branch', $fp['if1']['status'] === 'true' && $fp['lead1']['status'] === 'would_create');
check('flow preview false not reached', $fp['task1']['status'] === 'not_reached');
check('flow preview http', $fp['http1']['status'] === 'would_send');
$fp2 = Logic::previewFlow(array('name' => 'Acme', 'title' => 'Fix', 'amount' => 10), $flow);
check('flow preview false branch', $fp2['if1']['status'] === 'false' && $fp2['task1']['status'] === 'would_create'
    && $fp2['lead1']['status'] === 'not_reached');
$legacyFlow = Logic::endpointFlow(array('action' => 'lead', 'mapping' => '{"company_name":"name"}'));
check('legacy -> flow trigger+node', count($legacyFlow['nodes']) === 2
    && $legacyFlow['nodes'][0]['type'] === 'trigger' && count($legacyFlow['connections']) === 1);
$storedFlow = Logic::endpointFlow(array('actions' => json_encode($flow)));
check('stored flow roundtrip', count($storedFlow['nodes']) === 5);
check('endpointActions from flow', count(Logic::endpointActions(array('actions' => json_encode($flow)))) === 4);

// Transform node + outgoing flow preview
$transformed = Logic::applyTransformNode(
    array('event' => 'lead.created', 'data' => array('company_name' => 'Acme', 'phone' => '+8801')),
    array('mapping' => array('name' => '{{ $json.data.company_name }}', 'contact.phone' => '{{ $json.data.phone }}',
        'source' => 'rise-crm')));
check('transform mapping', $transformed['name'] === 'Acme' && $transformed['contact']['phone'] === '+8801'
    && $transformed['source'] === 'rise-crm' && !isset($transformed['event']));
$outFlow = Logic::sanitizeFlow(array(
    'nodes' => array(
        array('key' => 'trigger', 'type' => 'event_trigger'),
        array('key' => 'tr1', 'type' => 'transform',
            'config' => array('mapping' => array('name' => '{{ $json.data.company_name }}'))),
        array('key' => 'http1', 'type' => 'http',
            'config' => array('url' => 'https://example.com/in', 'auth_type' => 'apikey',
                'auth_header' => 'X-Key', 'auth_credential' => 'k1')),
    ),
    'connections' => array(
        array('from' => 'trigger', 'to' => 'tr1'), array('from' => 'tr1', 'to' => 'http1'),
    ),
));
$op = Logic::previewFlow(Logic::sampleOutgoingPayload('lead.created'), $outFlow);
check('outgoing flow preview', $op['trigger']['status'] === 'triggered'
    && $op['tr1']['status'] === 'transformed' && $op['tr1']['data']['name'] === 'Acme Ltd'
    && $op['http1']['status'] === 'would_send'
    && strpos($op['http1']['data']['body'], 'Acme Ltd') !== false);

// Incoming authorization
check('auth none ok', Logic::verifyIncomingAuth('none', array(), null, array(), '{}', '1.2.3.4')[0]);
check('auth bearer ok', Logic::verifyIncomingAuth('bearer', array(), hash('sha256', 'tok'),
    array('authorization' => 'Bearer tok'), '{}', '1.2.3.4')[0]);
check('auth bearer bad', !Logic::verifyIncomingAuth('bearer', array(), hash('sha256', 'tok'),
    array('authorization' => 'Bearer nope'), '{}', '1.2.3.4')[0]);
check('auth apikey custom header', Logic::verifyIncomingAuth('apikey', array('header' => 'X-My-Key'),
    hash('sha256', 'k'), array('x-my-key' => 'k'), '{}', '1.2.3.4')[0]);
check('auth basic ok', Logic::verifyIncomingAuth('basic', array('username' => 'u'),
    hash('sha256', 'p'), array('authorization' => 'Basic ' . base64_encode('u:p')), '{}', '1.2.3.4')[0]);
check('auth basic bad user', !Logic::verifyIncomingAuth('basic', array('username' => 'u'),
    hash('sha256', 'p'), array('authorization' => 'Basic ' . base64_encode('x:p')), '{}', '1.2.3.4')[0]);
$hmacBody = '{"a":1}';
check('auth hmac ok', Logic::verifyIncomingAuth('hmac',
    array('header' => 'X-Sig', 'algo' => 'sha256', 'secret' => 's3cret'), null,
    array('x-sig' => 'sha256=' . hash_hmac('sha256', $hmacBody, 's3cret')), $hmacBody, '1.2.3.4')[0]);
check('auth hmac tampered', !Logic::verifyIncomingAuth('hmac',
    array('header' => 'X-Sig', 'algo' => 'sha256', 'secret' => 's3cret'), null,
    array('x-sig' => 'sha256=' . hash_hmac('sha256', $hmacBody, 's3cret')), '{"a":2}', '1.2.3.4')[0]);
check('ip allow exact', Logic::ipAllowed('203.0.113.10', array('203.0.113.10')));
check('ip allow cidr', Logic::ipAllowed('203.0.113.55', array('203.0.113.0/24')));
check('ip deny cidr', !Logic::ipAllowed('198.51.100.9', array('203.0.113.0/24')));
check('ip empty allowlist', Logic::ipAllowed('198.51.100.9', array()));
check('auth ip blocks bearer', !Logic::verifyIncomingAuth('bearer',
    array('ip_allowlist' => array('203.0.113.0/24')), hash('sha256', 'tok'),
    array('authorization' => 'Bearer tok'), '{}', '198.51.100.9')[0]);
$authCfg = Logic::sanitizeAuthConfig('apikey', array('header' => 'Bad Header!', 'ip_allowlist' => "203.0.113.10, junk, 10.0.0.0/8"));
check('sanitize auth config', $authCfg['header'] === 'X-Api-Key' && count($authCfg['ip_allowlist']) === 2);

// Facebook/Meta webhook auth + handshake + entry[] expansion
$metaBody = '{"object":"page","entry":[{"id":"123","time":1700000000,"messaging":[{"sender":{"id":"u1"},"message":{"text":"hi"}}]},{"id":"456","changes":[{"field":"leadgen","value":{"leadgen_id":"99"}}]}]}';
$metaCfg = array('secret' => 'appsecret', 'verify_token_hash' => hash('sha256', 'vtok'));
check('meta signature-256 ok', Logic::verifyIncomingAuth('meta', $metaCfg, null,
    array('x-hub-signature-256' => 'sha256=' . hash_hmac('sha256', $metaBody, 'appsecret')),
    $metaBody, '1.2.3.4')[0]);
check('meta signature-256 tampered', !Logic::verifyIncomingAuth('meta', $metaCfg, null,
    array('x-hub-signature-256' => 'sha256=' . hash_hmac('sha256', $metaBody, 'appsecret')),
    '{"object":"page","entry":[]}', '1.2.3.4')[0]);
check('meta signature missing', !Logic::verifyIncomingAuth('meta', $metaCfg, null,
    array(), $metaBody, '1.2.3.4')[0]);
check('meta sha1 fallback ok', Logic::verifyIncomingAuth('meta', $metaCfg, null,
    array('x-hub-signature' => 'sha1=' . hash_hmac('sha1', $metaBody, 'appsecret')),
    $metaBody, '1.2.3.4')[0]);
check('meta handshake ok', Logic::metaVerifyChallenge(
    array('hub_mode' => 'subscribe', 'hub_verify_token' => 'vtok', 'hub_challenge' => '1158201444'),
    $metaCfg) === '1158201444');
check('meta handshake dotted keys', Logic::metaVerifyChallenge(
    array('hub.mode' => 'subscribe', 'hub.verify_token' => 'vtok', 'hub.challenge' => '42'),
    $metaCfg) === '42');
check('meta handshake bad token', Logic::metaVerifyChallenge(
    array('hub_mode' => 'subscribe', 'hub_verify_token' => 'wrong', 'hub_challenge' => '42'),
    $metaCfg) === null);
check('meta handshake bad mode', Logic::metaVerifyChallenge(
    array('hub_mode' => 'unsubscribe', 'hub_verify_token' => 'vtok', 'hub_challenge' => '42'),
    $metaCfg) === null);
$entries = Logic::expandMetaEntries(json_decode($metaBody, true));
check('meta entries expanded', count($entries) === 2
    && $entries[0]['object'] === 'page' && $entries[0]['id'] === '123'
    && $entries[0]['_meta']['entry_id'] === '123'
    && Logic::dig($entries[0], 'messaging.0.message.text') === 'hi'
    && Logic::dig($entries[1], 'changes.0.value.leadgen_id') === '99'
    && !isset($entries[0]['entry']));
check('meta entries passthrough', Logic::expandMetaEntries(array('a' => 1)) === array(array('a' => 1)));
$metaSan = Logic::sanitizeAuthConfig('meta', array('secret' => 's', 'verify_token_hash' => 'nothex'));
check('meta sanitize drops bad hash', $metaSan['secret'] === 's' && !isset($metaSan['verify_token_hash']));
check('meta in auth types', in_array('meta', Logic::authTypes(), true));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
