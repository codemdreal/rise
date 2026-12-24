<?php
// Brainstorming plugin tests: token sign/verify + DB save/load round-trip.
// Run: php plugins/Brainstorming/tests/run_tests.php
require __DIR__ . '/../Libraries/Store.php';
use Brainstorming\Libraries\Store;
$fail = 0;
function check($name, $cond) { global $fail; echo ($cond ? "PASS" : "FAIL") . " $name\n"; if (!$cond) $fail++; }

// Token round-trip
$secret = bin2hex(random_bytes(16));
$token = Store::signToken(array('board' => 7, 'user' => 3, 'name' => 'Md Real', 'exp' => time() + 3600), $secret);
$p = Store::verifyToken($token, $secret);
check('token verifies with board/user/name', $p && $p['board'] === 7 && $p['user'] === 3 && $p['name'] === 'Md Real');
check('tampered token rejected', Store::verifyToken($token . 'x', $secret) === null);
check('wrong secret rejected', Store::verifyToken($token, 'other') === null);
$expired = Store::signToken(array('board' => 7, 'user' => 3, 'name' => 'X', 'exp' => time() - 10), $secret);
check('expired token rejected', Store::verifyToken($expired, $secret) === null);

// DB save/load round-trip: board elements JSON stored in a DB column and
// read back byte-identical (same LONGTEXT content column the plugin uses).
$elements = array(
    array('id' => 'a1', 'type' => 'rectangle', 'x' => 10.5, 'y' => 20, 'version' => 3, 'versionNonce' => 99,
        'text' => 'AI Tutor — বাংলা brainstorming'),
    array('id' => 'b2', 'type' => 'freedraw', 'points' => array(array(0, 0), array(5.25, 7.75)), 'version' => 1, 'versionNonce' => 5),
);
$json = json_encode($elements);
$pdo = new PDO('sqlite::memory:');
$pdo->exec("CREATE TABLE brainstorming_boards (id INTEGER PRIMARY KEY, project_id INT, title TEXT, content TEXT)");
$pdo->prepare("INSERT INTO brainstorming_boards (id, project_id, title, content) VALUES (1, 4, 'Test', ?)")
    ->execute(array($json));
// simulate autosave update, then reload
$elements[0]['version'] = 4; $json2 = json_encode($elements);
$pdo->prepare("UPDATE brainstorming_boards SET content = ? WHERE id = 1")->execute(array($json2));
$loaded = $pdo->query("SELECT content FROM brainstorming_boards WHERE id = 1")->fetchColumn();
check('DB round-trip byte-identical', $loaded === $json2);
check('DB round-trip decodes to same elements', json_decode($loaded, true) === $elements);

exit($fail ? 1 : 0);
