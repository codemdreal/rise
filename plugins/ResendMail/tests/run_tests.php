<?php
// Standalone payload tests: php plugins/ResendMail/tests/run_tests.php
$settings = array();
function get_setting($key = "") { global $settings; return isset($settings[$key]) ? $settings[$key] : ""; }
function get_array_value($array, $key) { return is_array($array) && isset($array[$key]) ? $array[$key] : null; }
function get_email_thread_headers($options) { return isset($options["headers"]) ? $options["headers"] : array(); }

require __DIR__ . "/../Libraries/Resend_mailer.php";
use ResendMail\Libraries\Resend_mailer;

$fail = 0;
function check($name, $cond) { global $fail; echo ($cond ? "PASS" : "FAIL") . " $name\n"; if (!$cond) $fail++; }

// Resend sender wins over core sender
$settings = array("resend_from_name" => "DIGI5", "resend_from_address" => "crm@digi5.net", "resend_reply_to" => "hello@digi5.net");
$p = Resend_mailer::build_payload("a@x.com, b@y.com", "Hi", "<p>Body</p>", array("cc" => "c@z.com"), array("from_address" => "core@digi5.net", "from_name" => "Core"), "");
check("from uses resend sender", $p["from"] === "DIGI5 <crm@digi5.net>");
check("to split", $p["to"] === array("a@x.com", "b@y.com"));
check("cc", $p["cc"] === array("c@z.com"));
check("reply_to from setting", $p["reply_to"] === array("hello@digi5.net"));
check("no bcc key", !isset($p["bcc"]));

// Fallback to core sender, per-mail reply_to wins
$settings = array();
$p = Resend_mailer::build_payload(array("a@x.com"), "Hi", "Body", array("reply_to" => "me@digi5.net"), array("from_address" => "core@digi5.net", "from_name" => "Core"), "");
check("from fallback", $p["from"] === "Core <core@digi5.net>");
check("reply_to option wins", $p["reply_to"] === array("me@digi5.net"));

// Ticket prefix settings are separate
$settings = array("ticket_resend_from_address" => "support@digi5.net");
$p = Resend_mailer::build_payload("a@x.com", "Hi", "Body", array(), array("from_address" => "core@digi5.net", "from_name" => ""), "ticket_");
check("ticket sender separate", $p["from"] === "support@digi5.net");

// Attachments base64, missing files skipped
$tmp = tempnam(sys_get_temp_dir(), "resend-test-");
file_put_contents($tmp, "hello");
$p = Resend_mailer::build_payload("a@x.com", "Hi", "Body", array("attachments" => array(
    array("file_path" => $tmp, "file_name" => "note.txt"),
    array("file_path" => "/no/such/file.pdf", "file_name" => "x.pdf"),
)), array("from_address" => "core@digi5.net", "from_name" => ""), "");
check("attachment encoded", count($p["attachments"]) === 1 && $p["attachments"][0]["content"] === base64_encode("hello") && $p["attachments"][0]["filename"] === "note.txt");
unlink($tmp);

echo $fail ? "$fail FAILED\n" : "ALL PASS\n";
exit($fail ? 1 : 0);
