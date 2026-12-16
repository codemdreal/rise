<?php
// Standalone unit tests: php plugins/SipCalling/tests/run_tests.php
error_reporting(E_ALL);
if (!defined('WRITEPATH')) define('WRITEPATH', sys_get_temp_dir() . '/sip_calling_test_' . getmypid() . '/');
@mkdir(WRITEPATH, 0777, true);
// Stub db_connect so Store can be constructed without CodeIgniter.
if (!function_exists('db_connect')) {
    function db_connect($group = null) {
        return new class {
            public function getPrefix() { return 'rise_'; }
        };
    }
}
require __DIR__ . '/../Libraries/Store.php';
use SipCalling\Libraries\Store;

$pass = 0; $fail = 0;
function check($name, $cond) { global $pass, $fail; if ($cond) { $pass++; echo "PASS $name\n"; } else { $fail++; echo "FAIL $name\n"; } }

$store = new Store();

// Encryption round-trip + tamper detection
$enc = $store->encrypt('trunk-secret-123');
check('encrypt hides plaintext', strpos($enc, 'trunk-secret') === false && strpos($enc, 'gcm1:') === 0);
check('decrypt round-trip', $store->decrypt($enc) === 'trunk-secret-123');
$tampered = substr($enc, 0, -4) . 'AAAA';
check('tampered ciphertext rejected', $store->decrypt($tampered) === '');
check('empty password stays empty', $store->encrypt('') === '' && $store->decrypt('') === '');

// Permission decision matrix
check('admin always allowed', Store::decide(true, false, 'deny') === true);
check('user deny beats role allow', Store::decide(false, true, 'deny') === false);
check('user allow beats role deny', Store::decide(false, false, 'allow') === true);
check('inherit uses role allow', Store::decide(false, true, 'inherit') === true);
check('inherit uses role deny', Store::decide(false, false, 'inherit') === false);

// Number cleaning
check('clean +880 number', Store::cleanNumber('+880 1712-345 678') === '+8801712345678');
check('clean local number', Store::cleanNumber('(01712) 345.678') === '01712345678');
check('clean strips letters', Store::cleanNumber('call 123') === '123');

// Prefilled Callix trunk defaults (admin only enters the password)
$d = Store::defaults();
check('default trunk name Callix', $d['name'] === 'Callix');
check('default host', $d['host'] === '123.0.31.250' && $d['domain'] === '123.0.31.250');
check('default port/transport', $d['port'] === 5060 && $d['transport'] === 'udp');
check('default username/caller', $d['username'] === '09644661205' && $d['caller_id'] === '09644661205');
check('default codecs', $d['codecs'] === 'G.711a,G.711u,G.729');
check('default dtmf/channels/registration', $d['dtmf'] === 'RFC2833' && $d['channels'] === 3 && $d['registration'] === true);
check('no default password', !isset($d['password']));

echo "\n$pass passed, $fail failed\n";
exit($fail ? 1 : 0);
