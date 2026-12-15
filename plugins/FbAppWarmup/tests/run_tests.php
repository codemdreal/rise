<?php
/** Standalone tests: php plugins/FbAppWarmup/tests/run_tests.php */
require __DIR__ . '/../Libraries/Warmup.php';
use FbAppWarmup\Libraries\Warmup;

$pass = 0; $fail = 0;
function check($name, $cond) {
    global $pass, $fail;
    if ($cond) { $pass++; } else { $fail++; echo "FAIL: $name\n"; }
}

// Catalogue validity
$all = Warmup::allPermissions();
check('catalogue non-empty', count($all) >= 15);
check('catalogue unique', count($all) === count(array_unique($all)));
foreach (array('public_profile','email','pages_show_list','pages_read_engagement',
    'pages_manage_posts','pages_manage_metadata','pages_read_user_content',
    'pages_manage_engagement','instagram_basic','instagram_content_publish',
    'instagram_manage_comments','instagram_manage_messages','ads_read',
    'ads_management','business_management','pages_messaging') as $p) {
    check("catalogue has $p", Warmup::isPermission($p));
}
check('deprecated publish_to_groups absent', !Warmup::isPermission('publish_to_groups'));
check('deprecated groups_access_member_info absent', !Warmup::isPermission('groups_access_member_info'));
check('unknown permission rejected', !Warmup::isPermission('user_friends_xyz'));

// Endpoint mapping: every permission has a user-token read endpoint
foreach ($all as $p) {
    $spec = Warmup::specFor($p);
    check("spec $p", $spec && strpos($spec['endpoint'], '/me') === 0 && $spec['token'] === 'user'
        && !empty($spec['note']));
}
check('spec unknown null', Warmup::specFor('nope') === null);
check('email endpoint', Warmup::specFor('email')['endpoint'] === '/me?fields=id,email');
check('ads endpoint', strpos(Warmup::specFor('ads_read')['endpoint'], '/me/adaccounts') === 0);
check('business endpoint', strpos(Warmup::specFor('business_management')['endpoint'], '/me/businesses') === 0);
check('pages endpoint', strpos(Warmup::specFor('pages_show_list')['endpoint'], '/me/accounts') === 0);

// Selection filtering (unknown dropped, deduped, catalogue order)
check('filter selected', Warmup::filterSelected(array('email','bogus','email','public_profile'))
    === array('public_profile','email'));
check('filter empty', Warmup::filterSelected(array()) === array());
check('filter non-array', Warmup::filterSelected('email') === array());

// App-token calls
$calls = Warmup::appCalls('123456');
check('app calls count', count($calls) === 3);
check('app info endpoint', $calls[0]['endpoint'] === '/123456?fields=id,name,category');
check('app roles endpoint', $calls[1]['endpoint'] === '/123456/roles');
check('app subscriptions endpoint', $calls[2]['endpoint'] === '/123456/subscriptions');
check('graph url', Warmup::graphUrl('/me') === 'https://graph.facebook.com/v21.0/me');

// Dialog URL: selected scopes only, public_profile always present
$url = Warmup::dialogUrl('111', 'https://crm.test/fb_warmup/callback', 'st9', array('email','ads_read','bogus'));
check('dialog host', strpos($url, 'https://www.facebook.com/v21.0/dialog/oauth?') === 0);
check('dialog client', strpos($url, 'client_id=111') !== false);
check('dialog state', strpos($url, 'state=st9') !== false);
check('dialog scopes', strpos($url, urlencode('public_profile,email,ads_read')) !== false);
check('dialog redirect', strpos($url, urlencode('https://crm.test/fb_warmup/callback')) !== false);

// State + masking
$s = Warmup::newState();
check('state length', strlen($s) === 48 && ctype_xdigit($s));
check('state match', Warmup::stateMatches($s, $s));
check('state mismatch', !Warmup::stateMatches($s, 'x'));
check('state empty', !Warmup::stateMatches('', ''));
check('mask empty', Warmup::maskSecret('') === '');
check('mask short', Warmup::maskSecret('abc') === '••••');
check('mask long', Warmup::maskSecret('supersecretvalue1234') === '••••••••1234');

// Redaction: secrets, tokens and URL params never survive
$secret = 'appsecretvalue9999';
$token = 'EAABwzLixnjYBOTokenValue123';
$dirty = "failed client_secret=$secret access_token=$token token $token secret $secret";
$clean = Warmup::redact($dirty, array($secret, $token));
check('redact secret gone', strpos($clean, $secret) === false);
check('redact token gone', strpos($clean, $token) === false);
check('redact marker present', strpos($clean, '[redacted]') !== false);
check('redact plain text untouched', Warmup::redact('hello world', array($secret)) === 'hello world');

// Result parsing with mocked Graph responses
$r = Warmup::parseResult(200, '{"id":"1","name":"My App"}');
check('parse ok object', $r['success'] && $r['http_status'] === 200 && strpos($r['message'], 'My App') !== false);
$r = Warmup::parseResult(200, '{"data":[{"id":"1"},{"id":"2"}]}');
check('parse ok list count', $r['success'] && strpos($r['message'], '2 item(s)') !== false);
$r = Warmup::parseResult(200, '{"data":[]}');
check('parse ok empty list', $r['success'] && strpos($r['message'], '0 item(s)') !== false);
$r = Warmup::parseResult(400, '{"error":{"message":"Invalid OAuth access token.","type":"OAuthException","code":190,"error_subcode":463}}');
check('parse graph error', !$r['success'] && $r['http_status'] === 400
    && strpos($r['message'], 'Invalid OAuth') !== false && strpos($r['message'], '190/463') !== false);
$r = Warmup::parseResult(400, '{"error":{"message":"bad secret ' . $secret . '"}}', array($secret));
check('parse error redacts secret', strpos($r['message'], $secret) === false);
$r = Warmup::parseResult(0, '');
check('parse network error', !$r['success'] && strpos($r['message'], 'No response') !== false);
$r = Warmup::parseResult(500, '<html>oops</html>');
check('parse unexpected', !$r['success'] && strpos($r['message'], 'Unexpected') !== false);

// Granted permissions parsing
$g = Warmup::grantedFromPermissions('{"data":[{"permission":"email","status":"granted"},'
    . '{"permission":"ads_read","status":"declined"},{"permission":"public_profile","status":"granted"}]}');
check('granted parsed', $g === array('email', 'public_profile'));
check('granted empty body', Warmup::grantedFromPermissions('') === array());
check('granted error body', Warmup::grantedFromPermissions('{"error":{"code":190}}') === array());

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
