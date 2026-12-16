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
check('actions', array_keys($actions) === array('none', 'lead', 'client', 'task', 'ticket'));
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

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
