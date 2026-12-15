<?php

namespace App\Libraries;

/*
 * Web Push with VAPID (RFC 8030 / 8291 / 8292), no 3rd party account or library: only the PHP openssl extension.
 *
 * - Keys: a P-256 key pair made on first use (settings web_push_vapid_public_key, web_push_vapid_private_key (encrypted)).
 * - The browser subscribes with the public key (assets/js/notification_handler.js) and saves the subscription
 *   (live_updates/save_push_subscription → push_subscriptions table).
 * - send($user_ids, $data): encrypted payload (aes128gcm) to every browser of the users, in parallel (curl_multi).
 *   Gone subscriptions (404/410) are deleted.
 * - Only the browsers' own push services are allowed as endpoints (filter app_filter_web_push_endpoint_hosts).
 */

class Web_push {

    const TTL = 43200; //12 hours, the push service drops older messages
    const MAX_PAYLOAD_LENGTH = 3000;
    const PARALLEL_REQUESTS = 50;
    const PUBLIC_KEY_DER_PREFIX = "3059301306072a8648ce3d020106082a8648ce3d030107034200";

    private static $keys = null;

    static function is_supported() {
        return extension_loaded("openssl") && function_exists("openssl_pkey_derive") && function_exists("curl_multi_init") && in_array("aes-128-gcm", openssl_get_cipher_methods()) ? true : false;
    }

    //on by default; Pusher (when enabled) sends the push notifications instead
    static function is_enabled() {
        return self::is_supported() && !Live_events::is_pusher_active() ? true : false;
    }

    //the browser's applicationServerKey (base64url of the raw public key)
    static function get_public_key() {
        $keys = self::_get_keys();
        return $keys ? $keys["public"] : "";
    }

    static function base64url_encode($value) {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    static function base64url_decode($value) {
        $value = strtr((string) $value, '-_', '+/');
        $padding = strlen($value) % 4;
        if ($padding) {
            $value .= str_repeat("=", 4 - $padding);
        }
        return base64_decode($value, true);
    }

    static function get_endpoint_hosts() {
        $hosts = array(
            "fcm.googleapis.com", //chrome, edge (chromium), opera, brave, samsung
            "android.googleapis.com",
            "updates.push.services.mozilla.com", //firefox
            "push.services.mozilla.com",
            "*.push.apple.com", //safari
            "*.notify.windows.com" //old edge
        );

        try {
            $hosts = app_hooks()->apply_filters('app_filter_web_push_endpoint_hosts', $hosts);
        } catch (\Throwable $ex) {
            //keep the default list
        }

        return is_array($hosts) ? $hosts : array();
    }

    static function is_valid_endpoint($endpoint) {
        $endpoint = (string) $endpoint;
        if (strlen($endpoint) > 1000 || !filter_var($endpoint, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($endpoint);
        if (!$parts || get_array_value($parts, "scheme") !== "https" || isset($parts["user"]) || isset($parts["port"])) {
            return false;
        }

        $host = strtolower((string) get_array_value($parts, "host"));
        foreach (self::get_endpoint_hosts() as $allowed_host) {
            $allowed_host = strtolower((string) $allowed_host);
            if ($host === $allowed_host) {
                return true;
            }

            if (strpos($allowed_host, "*.") === 0) {
                $domain = substr($allowed_host, 1); //".push.apple.com"
                if (strlen($host) > strlen($domain) && substr($host, -strlen($domain)) === $domain) {
                    return true;
                }
            }
        }

        return false;
    }

    static function is_valid_subscription_keys($p256dh, $auth) {
        $public_key = self::base64url_decode($p256dh);
        $auth_secret = self::base64url_decode($auth);
        return $public_key && strlen($public_key) === 65 && $public_key[0] === "\x04" && $auth_secret && strlen($auth_secret) === 16;
    }

    /*
     * $data: title, message, icon, notification_id, url_attributes, url, test_event ...
     * $options: badge = true → adds each user's unread notification count (badge) for the app icon badge
     * returns the number of browsers which accepted the message
     */
    static function send($user_ids, $data, $options = array()) {
        if (!self::is_enabled()) {
            return 0;
        }

        try {
            $Push_subscriptions_model = model("App\Models\Push_subscriptions_model");
            $subscriptions = $Push_subscriptions_model->get_user_subscriptions($user_ids);
            if (!$subscriptions) {
                return 0;
            }

            $keys = self::_get_keys();
            if (!$keys) {
                return 0;
            }

            $badge_counts = array();
            if (get_array_value($options, "badge")) {
                $subscribed_user_ids = array_unique(array_map(function ($subscription) {
                    return (int) $subscription->user_id;
                }, $subscriptions));
                $badge_counts = model("App\Models\Notifications_model")->get_unread_notification_counts($subscribed_user_ids);
            }

            $payloads = array();
            $requests = array();
            $jwt_list = array();
            foreach ($subscriptions as $subscription) {
                if (!self::is_valid_endpoint($subscription->endpoint)) {
                    $Push_subscriptions_model->delete_subscription_by_id($subscription->id);
                    continue;
                }

                $parts = parse_url($subscription->endpoint);
                $audience = "https://" . $parts["host"];
                if (!isset($jwt_list[$audience])) {
                    $jwt_list[$audience] = self::_get_vapid_jwt($audience, $keys["private_key"]);
                }

                //one payload per user: it carries the recipient's id, so a browser bound to another user can ignore it
                $user_id = (int) $subscription->user_id;
                if (!isset($payloads[$user_id])) {
                    $user_data = $data;
                    $user_data["user_id"] = $user_id;
                    if (isset($badge_counts[$user_id])) {
                        $user_data["badge"] = $badge_counts[$user_id];
                    }
                    $payloads[$user_id] = self::_prepare_payload($user_data);
                }

                $body = self::_encrypt($payloads[$user_id], $subscription->p256dh, $subscription->auth);
                if (!$jwt_list[$audience] || $body === false) {
                    continue;
                }

                $requests[] = array(
                    "id" => $subscription->id,
                    "endpoint" => $subscription->endpoint,
                    "body" => $body,
                    "headers" => array(
                        "Content-Type: application/octet-stream",
                        "Content-Encoding: aes128gcm",
                        "TTL: " . self::TTL,
                        "Urgency: high",
                        "Authorization: vapid t=" . $jwt_list[$audience] . ", k=" . $keys["public"]
                    )
                );
            }

            return self::_post_requests($requests, $Push_subscriptions_model);
        } catch (\Throwable $ex) {
            //never break the action which sends the notification
            log_message('error', '[Web push] ' . $ex->getMessage());
            return 0;
        }
    }

    private static function _prepare_payload($data) {
        $allowed = array("title", "message", "icon", "notification_id", "url_attributes", "url", "test_event", "badge", "user_id");
        $payload = array();
        foreach ($allowed as $key) {
            if (isset($data[$key]) && $data[$key] !== "") {
                $payload[$key] = is_scalar($data[$key]) ? $data[$key] : "";
            }
        }

        $json = json_encode(array("rise" => $payload));
        if (strlen($json) > self::MAX_PAYLOAD_LENGTH) {
            //long texts: keep the link, shorten the text
            $payload["message"] = mb_substr((string) get_array_value($payload, "message"), 0, 200) . "...";
            unset($payload["url_attributes"]);
            $json = json_encode(array("rise" => $payload));
        }

        return $json;
    }

    private static function _post_requests($requests, $Push_subscriptions_model) {
        $sent = 0;
        $errors_logged = 0;

        foreach (array_chunk($requests, self::PARALLEL_REQUESTS) as $chunk) {
            $multi_handle = curl_multi_init();
            $handles = array();

            foreach ($chunk as $key => $request) {
                $ch = curl_init($request["endpoint"]);
                curl_setopt($ch, CURLOPT_POST, true);
                curl_setopt($ch, CURLOPT_POSTFIELDS, $request["body"]);
                curl_setopt($ch, CURLOPT_HTTPHEADER, $request["headers"]);
                curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
                curl_setopt($ch, CURLOPT_TIMEOUT, 10);
                curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
                curl_multi_add_handle($multi_handle, $ch);
                $handles[$key] = $ch;
            }

            do {
                $status = curl_multi_exec($multi_handle, $running);
                if ($running) {
                    curl_multi_select($multi_handle, 1);
                }
            } while ($running && $status === CURLM_OK);

            foreach ($handles as $key => $ch) {
                $http_code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $request = $chunk[$key];

                if ($http_code >= 200 && $http_code < 300) {
                    $sent++;
                } else if ($http_code === 404 || $http_code === 410) {
                    $Push_subscriptions_model->delete_subscription_by_id($request["id"]); //unsubscribed or expired
                } else if ($errors_logged < 3) {
                    $errors_logged++;
                    $error = curl_error($ch);
                    log_message('error', '[Web push] ' . ($http_code ? "HTTP " . $http_code . ": " . mb_substr((string) curl_multi_getcontent($ch), 0, 300) : $error));
                }

                curl_multi_remove_handle($multi_handle, $ch);
            }

            curl_multi_close($multi_handle);
        }

        return $sent;
    }

    /* keys */

    private static function _get_keys() {
        if (self::$keys) {
            return self::$keys;
        }

        if (!self::is_supported()) {
            return false;
        }

        $public = get_setting("web_push_vapid_public_key");
        $private_encoded = get_setting("web_push_vapid_private_key");
        if ($public && $private_encoded) {
            $private_pem = decode_id($private_encoded, "web_push_vapid");
            $private_key = $private_pem ? openssl_pkey_get_private($private_pem) : false;
            if ($private_key) {
                self::$keys = array("public" => $public, "private_key" => $private_key);
                return self::$keys;
            }

            log_message('error', '[Web push] The VAPID private key can\'t be read (was the encryption key changed?). New keys are made.');
        }

        return self::_create_keys();
    }

    //new keys: the old subscriptions can't be used with them
    //(the first page loads of several users can come at once: one request makes them, the others use them)
    private static function _create_keys() {
        $db = db_connect('default');
        $lock_name = $db->escape("rise_web_push_keys_" . $db->database . "_" . $db->DBPrefix);
        $locked = false;
        try {
            $lock = $db->query("SELECT GET_LOCK($lock_name, 10) AS locked")->getRow();
            $locked = $lock && $lock->locked;

            //made by another request meanwhile (get_setting() has the values of this request's start)
            $settings_table = $db->prefixTable("settings");
            $rows = $db->query("SELECT setting_name, setting_value FROM $settings_table WHERE setting_name IN ('web_push_vapid_public_key', 'web_push_vapid_private_key') AND deleted=0")->getResult();
            $saved = array();
            foreach ($rows as $row) {
                $saved[$row->setting_name] = $row->setting_value;
            }

            $public = get_array_value($saved, "web_push_vapid_public_key");
            $private_pem = decode_id(get_array_value($saved, "web_push_vapid_private_key"), "web_push_vapid");
            $private_key = $public && $private_pem ? openssl_pkey_get_private($private_pem) : false;
            if ($private_key) {
                self::$keys = array("public" => $public, "private_key" => $private_key);
                return self::$keys;
            }

            return self::_make_new_keys();
        } finally {
            if ($locked) {
                $db->query("SELECT RELEASE_LOCK($lock_name)");
            }
        }
    }

    private static function _make_new_keys() {
        $key = self::_new_ec_key();
        if (!$key || !openssl_pkey_export($key, $private_pem)) {
            log_message('error', '[Web push] Can\'t create the VAPID keys: ' . openssl_error_string());
            return false;
        }

        $public = self::base64url_encode(self::_get_raw_public_key($key));

        $Settings_model = model("App\Models\Settings_model");
        $Settings_model->save_setting("web_push_vapid_public_key", $public);
        $Settings_model->save_setting("web_push_vapid_private_key", encode_id($private_pem, "web_push_vapid"));
        model("App\Models\Push_subscriptions_model")->delete_all();

        self::$keys = array("public" => $public, "private_key" => $key);
        return self::$keys;
    }

    private static function _new_ec_key() {
        return openssl_pkey_new(array(
            "curve_name" => "prime256v1",
            "private_key_type" => OPENSSL_KEYTYPE_EC
        ));
    }

    //uncompressed point: 0x04 || X || Y
    private static function _get_raw_public_key($key) {
        $details = openssl_pkey_get_details($key);
        $x = str_pad($details["ec"]["x"], 32, "\0", STR_PAD_LEFT);
        $y = str_pad($details["ec"]["y"], 32, "\0", STR_PAD_LEFT);
        return "\x04" . $x . $y;
    }

    private static function _get_public_key_from_raw($raw_public_key) {
        $pem = "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::PUBLIC_KEY_DER_PREFIX) . $raw_public_key), 64, "\n") . "-----END PUBLIC KEY-----\n";
        return openssl_pkey_get_public($pem);
    }

    /* VAPID (RFC 8292): ES256 JWT for the push service origin */

    private static function _get_vapid_jwt($audience, $private_key) {
        $subject = get_setting("email_sent_from_address");
        if ($subject && filter_var($subject, FILTER_VALIDATE_EMAIL)) {
            $subject = "mailto:" . $subject;
        } else {
            $subject = base_url();
        }

        $header = self::base64url_encode(json_encode(array("typ" => "JWT", "alg" => "ES256")));
        $claims = self::base64url_encode(json_encode(array(
            "aud" => $audience,
            "exp" => time() + 12 * 60 * 60,
            "sub" => $subject
        ), JSON_UNESCAPED_SLASHES));

        if (!openssl_sign($header . "." . $claims, $der_signature, $private_key, OPENSSL_ALGO_SHA256)) {
            log_message('error', '[Web push] Can\'t sign the VAPID token.');
            return false;
        }

        $signature = self::_der_to_raw_signature($der_signature);
        return $signature ? $header . "." . $claims . "." . self::base64url_encode($signature) : false;
    }

    //DER SEQUENCE { INTEGER r, INTEGER s } → r || s (32 bytes each)
    private static function _der_to_raw_signature($der) {
        $offset = 0;
        if (ord($der[$offset++]) !== 0x30) {
            return false;
        }

        $length = ord($der[$offset++]);
        if ($length & 0x80) {
            $offset += $length & 0x7f;
        }

        $raw = "";
        for ($i = 0; $i < 2; $i++) {
            if (ord($der[$offset++]) !== 0x02) {
                return false;
            }
            $int_length = ord($der[$offset++]);
            $int = substr($der, $offset, $int_length);
            $offset += $int_length;
            $int = ltrim($int, "\0");
            if (strlen($int) > 32) {
                return false;
            }
            $raw .= str_pad($int, 32, "\0", STR_PAD_LEFT);
        }

        return $raw;
    }

    /* payload encryption (RFC 8291, aes128gcm content coding) */

    //$local_key, $salt: only for the RFC 8291 test vector
    private static function _encrypt($payload, $p256dh, $auth, $local_key = null, $salt = null) {
        $user_public_key = self::base64url_decode($p256dh);
        $auth_secret = self::base64url_decode($auth);
        if (!self::is_valid_subscription_keys($p256dh, $auth)) {
            return false;
        }

        $user_key = self::_get_public_key_from_raw($user_public_key);
        $local_key = $local_key ? $local_key : self::_new_ec_key();
        if (!$user_key || !$local_key) {
            return false;
        }

        $local_public_key = self::_get_raw_public_key($local_key);
        $shared_secret = openssl_pkey_derive($user_key, $local_key); // key_length deprecated in PHP 8.5; P-256 secret is 32 bytes
        if ($shared_secret === false) {
            return false;
        }
        $shared_secret = str_pad($shared_secret, 32, "\0", STR_PAD_LEFT);

        $salt = $salt ? $salt : random_bytes(16);

        //IKM = HKDF(auth_secret, ecdh_secret, "WebPush: info" || 0x00 || ua_public || as_public, 32)
        $prk_key = hash_hmac("sha256", $shared_secret, $auth_secret, true);
        $key_info = "WebPush: info\0" . $user_public_key . $local_public_key;
        $ikm = substr(hash_hmac("sha256", $key_info . "\x01", $prk_key, true), 0, 32);

        $prk = hash_hmac("sha256", $ikm, $salt, true);
        $content_encryption_key = substr(hash_hmac("sha256", "Content-Encoding: aes128gcm\0\x01", $prk, true), 0, 16);
        $nonce = substr(hash_hmac("sha256", "Content-Encoding: nonce\0\x01", $prk, true), 0, 12);

        //one record: payload + 0x02 (last record delimiter)
        $tag = "";
        $encrypted = openssl_encrypt($payload . "\x02", "aes-128-gcm", $content_encryption_key, OPENSSL_RAW_DATA, $nonce, $tag);
        if ($encrypted === false) {
            return false;
        }

        //header: salt (16) || record size (4) || key id length (1) || key id (local public key)
        return $salt . pack("N", 4096) . chr(strlen($local_public_key)) . $local_public_key . $encrypted . $tag;
    }
}
