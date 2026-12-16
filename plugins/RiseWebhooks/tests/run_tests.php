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

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
