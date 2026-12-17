<?php

namespace ResendMail\Libraries;

/**
 * Sends CRM mail through the Resend API (https://resend.com/docs/api-reference/emails/send-email).
 * Settings live in the normal settings table with the context prefix ("" or "ticket_"):
 *   {prefix}resend_api_key        encrypted with encrypt_secret_value(), never shown back
 *   {prefix}resend_from_name      Resend-only sender name (falls back to the core from name)
 *   {prefix}resend_from_address   Resend-only sender address (falls back to the core from address)
 *   {prefix}resend_reply_to       Resend-only reply-to (a per-mail reply_to option wins)
 * The SMTP settings are untouched, so switching the protocol back to SMTP keeps working.
 */
class Resend_mailer {

    const API_URL = "https://api.resend.com/emails";

    /** Build the Resend API payload from send_app_mail() arguments. Pure, unit-tested. */
    public static function build_payload($to, $subject, $message, $options, $email_settings, $prefix) {
        $options = is_array($options) ? $options : array();

        $from_address = trim((string) get_setting($prefix . "resend_from_address"));
        if (!$from_address) {
            $from_address = trim((string) get_array_value($email_settings, "from_address"));
        }
        $from_name = trim((string) get_setting($prefix . "resend_from_name"));
        if (!$from_name) {
            $from_name = trim((string) get_array_value($email_settings, "from_name"));
        }
        $from = $from_name ? $from_name . " <" . $from_address . ">" : $from_address;

        $payload = array(
            "from" => $from,
            "to" => self::address_list($to),
            "subject" => (string) $subject,
            "html" => (string) $message,
        );

        $cc = self::address_list(get_array_value($options, "cc"));
        if ($cc) {
            $payload["cc"] = $cc;
        }
        $bcc = self::address_list(get_array_value($options, "bcc"));
        if ($bcc) {
            $payload["bcc"] = $bcc;
        }

        $reply_to = get_array_value($options, "reply_to");
        if (!$reply_to) {
            $reply_to = trim((string) get_setting($prefix . "resend_reply_to"));
        }
        if ($reply_to) {
            $payload["reply_to"] = self::address_list($reply_to);
        }

        $headers = function_exists("get_email_thread_headers") ? get_email_thread_headers($options) : array();
        if ($headers) {
            $payload["headers"] = $headers;
        }

        $attachments = array();
        $files = get_array_value($options, "attachments");
        if (is_array($files)) {
            foreach ($files as $file) {
                $file_path = trim((string) get_array_value($file, "file_path"));
                if (!$file_path || !is_file($file_path)) {
                    continue;
                }
                $content = @file_get_contents($file_path);
                if ($content === false) {
                    continue;
                }
                $file_name = get_array_value($file, "file_name");
                $attachments[] = array(
                    "filename" => $file_name ? $file_name : basename($file_path),
                    "content" => base64_encode($content),
                );
            }
        }
        if ($attachments) {
            $payload["attachments"] = $attachments;
        }

        return $payload;
    }

    /** "a@x.com, b@y.com" or array -> clean array of addresses. */
    public static function address_list($value) {
        if (!$value) {
            return array();
        }
        $parts = is_array($value) ? $value : explode(",", (string) $value);
        $result = array();
        foreach ($parts as $part) {
            $part = trim((string) $part);
            if ($part !== "") {
                $result[] = $part;
            }
        }
        return $result;
    }

    /** Send one mail. Returns true/false, failure reason in $error (never contains the API key). */
    public function send($to, $subject, $message, $options, $email_settings, &$error = "") {
        $prefix = (string) get_array_value($email_settings, "setting_prefix");
        $api_key = decrypt_secret_value((string) get_setting($prefix . "resend_api_key"));
        if (!$api_key) {
            $error = "Resend API key is not set. Add it in Settings > Email > Resend.";
            log_message("error", "Email: " . $error);
            return false;
        }

        $payload = self::build_payload($to, $subject, $message, $options, $email_settings, $prefix);
        if (!$payload["to"] || strpos($payload["from"], "@") === false) {
            $error = "Resend sender or recipient address is missing.";
            log_message("error", "Email: " . $error);
            return false;
        }

        $ch = curl_init(self::API_URL);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => array(
                "Authorization: Bearer " . $api_key,
                "Content-Type: application/json",
            ),
            CURLOPT_POSTFIELDS => json_encode($payload),
        ));
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $curl_error = curl_error($ch);
        curl_close($ch);

        if ($status >= 200 && $status < 300) {
            return true;
        }

        $detail = "";
        $decoded = json_decode((string) $body, true);
        if (is_array($decoded)) {
            $detail = trim((string) get_array_value($decoded, "message"));
        }
        $error = "Resend API error (HTTP " . $status . ")" . ($detail ? ": " . $detail : ($curl_error ? ": " . $curl_error : ""));
        log_message("error", "Email: " . $error);
        return false;
    }
}
