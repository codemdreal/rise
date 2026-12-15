<?php
/** Standalone tests: php plugins/SocialLogin/tests/run_tests.php */
require __DIR__ . '/../Libraries/SocialAuth.php';
use SocialLogin\Libraries\SocialAuth;

$pass = 0; $fail = 0;
function check($name, $cond) {
    global $pass, $fail;
    if ($cond) { $pass++; } else { $fail++; echo "FAIL: $name\n"; }
}

// Provider URL building
$g = SocialAuth::authorizeUrl('google', 'gid', 'https://x.test/social_login/google/callback', 'st1');
check('google url host', strpos($g, 'https://accounts.google.com/o/oauth2/v2/auth?') === 0);
check('google url params', strpos($g, 'client_id=gid') !== false && strpos($g, 'state=st1') !== false
    && strpos($g, 'scope=openid+email+profile') !== false && strpos($g, 'response_type=code') !== false
    && strpos($g, urlencode('https://x.test/social_login/google/callback')) !== false);
$f = SocialAuth::authorizeUrl('facebook', 'fid', 'https://x.test/social_login/facebook/callback', 'st2');
check('facebook url host', strpos($f, 'https://www.facebook.com/v21.0/dialog/oauth?') === 0);
check('facebook url params', strpos($f, 'client_id=fid') !== false && strpos($f, 'state=st2') !== false
    && strpos($f, 'scope=email%2Cpublic_profile') !== false);
check('unknown provider null', SocialAuth::authorizeUrl('twitter', 'x', 'y', 'z') === null);
check('isProvider', SocialAuth::isProvider('google') && SocialAuth::isProvider('facebook') && !SocialAuth::isProvider('x'));

// State validation
$s = SocialAuth::newState();
check('state length', strlen($s) === 48 && ctype_xdigit($s));
check('state unique', SocialAuth::newState() !== $s);
check('state match', SocialAuth::stateMatches($s, $s));
check('state mismatch', !SocialAuth::stateMatches($s, 'wrong'));
check('state empty expected', !SocialAuth::stateMatches('', ''));
check('state null given', !SocialAuth::stateMatches($s, null));
check('state null expected', !SocialAuth::stateMatches(null, $s));

// Email checks
check('email normalize', SocialAuth::normalizeEmail('  User@Example.COM ') === 'user@example.com');
check('email invalid', SocialAuth::normalizeEmail('not-an-email') === null);
check('email empty', SocialAuth::normalizeEmail('') === null);

// Domain allowlist
check('domains empty allows all', SocialAuth::emailDomainAllowed('a@any.com', ''));
check('domains match', SocialAuth::emailDomainAllowed('a@digi5.net', "digi5.net\nsmecube.com"));
check('domains @ prefix', SocialAuth::emailDomainAllowed('a@digi5.net', '@digi5.net'));
check('domains comma list', SocialAuth::emailDomainAllowed('a@smecube.com', 'digi5.net, smecube.com'));
check('domains reject', !SocialAuth::emailDomainAllowed('a@gmail.com', 'digi5.net'));
check('domains subdomain not implicit', !SocialAuth::emailDomainAllowed('a@mail.digi5.net', 'digi5.net'));
check('domains parse dedupe', SocialAuth::parseDomains('a.com, @a.com b.com') === array('a.com', 'b.com'));

// Secret masking
check('mask empty', SocialAuth::maskSecret('') === '');
check('mask short', SocialAuth::maskSecret('abc') === '••••');
check('mask long keeps last4 only', SocialAuth::maskSecret('supersecretvalue1234') === '••••••••1234');
check('mask never full', strpos(SocialAuth::maskSecret('supersecretvalue1234'), 'supersecret') === false);

// Safe redirect
check('redirect same host', SocialAuth::isSafeRedirect('https://intern.digi5.net/dashboard', 'https://intern.digi5.net/'));
check('redirect other host', !SocialAuth::isSafeRedirect('https://evil.com/dashboard', 'https://intern.digi5.net/'));
check('redirect relative rejected', !SocialAuth::isSafeRedirect('/dashboard', 'https://intern.digi5.net/'));
check('redirect userinfo rejected', !SocialAuth::isSafeRedirect('https://intern.digi5.net@evil.com/', 'https://intern.digi5.net/'));
check('redirect empty', !SocialAuth::isSafeRedirect('', 'https://intern.digi5.net/'));

// Name splitting
check('split name', SocialAuth::splitName('Md Real', 'x@y.com') === array('Md', 'Real'));
check('split single', SocialAuth::splitName('Madonna', 'x@y.com') === array('Madonna', ''));
check('split fallback email', SocialAuth::splitName('', 'john@y.com') === array('John', ''));

// Email match (connect flow)
check('emails match exact', SocialAuth::emailsMatch('a@digi5.net', 'a@digi5.net'));
check('emails match case-insensitive', SocialAuth::emailsMatch('User@Gmail.com', 'user@gmail.com'));
check('emails mismatch refused', !SocialAuth::emailsMatch('other@gmail.com', 'user@gmail.com'));
check('emails invalid refused', !SocialAuth::emailsMatch('nope', 'user@gmail.com'));
check('emails empty refused', !SocialAuth::emailsMatch('', ''));

// Link lookup precedence
check('linked wins over email', SocialAuth::resolveLoginUser(7, array(9)) === 7);
check('linked wins over ambiguous email', SocialAuth::resolveLoginUser(7, array(9, 10)) === 7);
check('email single', SocialAuth::resolveLoginUser(null, array(9)) === 9);
check('email ambiguous refused', SocialAuth::resolveLoginUser(null, array(9, 10)) === 0);
check('email none', SocialAuth::resolveLoginUser(null, array()) === null);
check('email dupes deduped', SocialAuth::resolveLoginUser(null, array(9, 9)) === 9);

// Require-connect gate logic
check('gate on, ready, no link', SocialAuth::needsConnect(true, array('google'), array()));
check('gate on, ready, linked ready', !SocialAuth::needsConnect(true, array('google'), array('google')));
check('gate on, linked other only', SocialAuth::needsConnect(true, array('google'), array('facebook')));
check('gate off never', !SocialAuth::needsConnect(false, array('google'), array()));
check('gate no ready provider', !SocialAuth::needsConnect(true, array(), array()));
check('gate either provider satisfies', !SocialAuth::needsConnect(true, array('google', 'facebook'), array('facebook')));

echo "$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
