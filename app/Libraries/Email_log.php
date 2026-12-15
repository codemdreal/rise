<?php

namespace App\Libraries;

/**
 * Saves every email sent by send_app_mail() in the email_logs table (always, the module setting only shows/hides the report)
 *
 * The sender can describe the email by $options["email_log"]:
 *  context        a-z, 0-9, _ (like invoice, notification, ticket), max 50 chars
 *  context_id     id of the context
 *  template_name  email template name
 *  hide_message   true for emails with passwords, sign in/sign up links or other secrets. The message isn't saved.
 *  message        save this message instead of the sent one (like without a tracking image)
 */
class Email_log {

    private static $max_message_length = 2000000; //2 MB, a bigger message is cut
    private static $max_error_length = 2000;
    private static $last_logs = array(); //context => [context_id => [id, to_email, cc]] saved in this request

    /**
     * last email log of a record in this request (used by the activity logs of sent invoices, estimates...)
     */
    public static function get_last_log($context, $context_id) {
        return isset(self::$last_logs[$context][(int) $context_id]) ? self::$last_logs[$context][(int) $context_id] : null;
    }

    /**
     * save the email before sending it
     *
     * @return int log id, 0 when it couldn't be saved (sending goes on)
     */
    public static function save($to, $subject, $message, $options = array(), $email_settings = array(), $convert_message_to_html = true) {
        try {
            $options = is_array($options) ? $options : array();
            $log_info = get_array_value($options, "email_log");
            $log_info = is_array($log_info) ? $log_info : array();

            $hide_message = get_array_value($log_info, "hide_message") ? 1 : 0;
            $message_to_save = null;
            if (!$hide_message) {
                $custom_message = get_array_value($log_info, "message");
                $message_to_save = is_string($custom_message) ? $custom_message : (string) $message;
                if ($convert_message_to_html) {
                    $message_to_save = htmlspecialchars_decode($message_to_save);
                }

                if (strlen($message_to_save) > self::$max_message_length) {
                    $message_to_save = mb_strcut($message_to_save, 0, self::$max_message_length);
                }
            }

            $data = array(
                "context" => self::_clean_key(get_array_value($log_info, "context"), 50),
                "context_id" => (int) get_array_value($log_info, "context_id"),
                "template_name" => self::_clean_key(get_array_value($log_info, "template_name"), 100),
                "to_email" => self::_emails_to_string($to),
                "cc" => self::_emails_to_string(get_array_value($options, "cc")),
                "bcc" => self::_emails_to_string(get_array_value($options, "bcc")),
                "reply_to" => mb_substr(self::_emails_to_string(get_array_value($options, "reply_to")), 0, 255),
                "from_email" => mb_substr((string) get_array_value($email_settings, "from_address"), 0, 255),
                "subject" => (string) $subject,
                "message" => $message_to_save,
                "message_hidden" => $hide_message,
                "attachments" => self::_attachment_names(get_array_value($options, "attachments")),
                "protocol" => mb_substr((string) get_array_value($email_settings, "protocol"), 0, 50),
                "status" => "pending",
                "created_by" => self::_login_user_id(),
                "created_at" => get_current_utc_time()
            );

            $Email_logs_model = model("App\Models\Email_logs_model");
            $log_id = $Email_logs_model->insert_log($data);

            if ($log_id && $data["context"] && $data["context_id"]) {
                self::$last_logs[$data["context"]][$data["context_id"]] = array("id" => $log_id, "to_email" => $data["to_email"], "cc" => $data["cc"]);
            }

            return $log_id;
        } catch (\Throwable $ex) {
            //never stop sending the email (like before running the upgrade script)
            log_message('error', 'Email log: ' . $ex->getMessage());
            return 0;
        }
    }

    /**
     * update the status after sending
     */
    public static function update_status($log_id, $success, $error = "") {
        $log_id = (int) $log_id;
        if (!$log_id) {
            return false;
        }

        try {
            $data = array("status" => $success ? "sent" : "failed");
            if ($success) {
                $data["sent_at"] = get_current_utc_time();
            } else {
                $error = trim(strip_tags(html_entity_decode((string) $error, ENT_QUOTES | ENT_HTML5, "UTF-8")));
                $data["error"] = $error ? mb_substr($error, 0, self::$max_error_length) : null;
            }

            $Email_logs_model = model("App\Models\Email_logs_model");
            return $Email_logs_model->update_log($log_id, $data);
        } catch (\Throwable $ex) {
            log_message('error', 'Email log: ' . $ex->getMessage());
            return false;
        }
    }

    private static function _clean_key($value, $max_length) {
        $value = is_string($value) ? strtolower(trim($value)) : "";
        if (!$value || strlen($value) > $max_length || !preg_match('/^[a-z][a-z0-9_]*$/', $value)) {
            return "";
        }
        return $value;
    }

    private static function _emails_to_string($emails) {
        if (!$emails) {
            return "";
        }

        if (!is_array($emails)) {
            $emails = explode(",", (string) $emails);
        }

        $clean_emails = array();
        foreach ($emails as $key => $value) {
            //CI also accepts array("email" => "name")
            $email = is_string($key) ? $key : $value;
            if (is_string($email) && trim($email)) {
                $clean_emails[] = trim($email);
            }
        }

        return implode(", ", array_unique($clean_emails));
    }

    //only the file names are saved, some attachments are temporary files
    private static function _attachment_names($attachments) {
        if (!$attachments || !is_array($attachments)) {
            return null;
        }

        $names = array();
        foreach ($attachments as $attachment) {
            if (!is_array($attachment)) {
                continue;
            }

            $file_name = get_array_value($attachment, "file_name");
            if (!$file_name) {
                $file_path = trim((string) get_array_value($attachment, "file_path"));
                $file_name = $file_path ? basename(parse_url($file_path, PHP_URL_PATH) ?: $file_path) : "";
            }

            if ($file_name) {
                $names[] = mb_substr((string) $file_name, 0, 255);
            }
        }

        return $names ? json_encode($names) : null;
    }

    private static function _login_user_id() {
        try {
            if (is_cli()) {
                return 0;
            }

            $Users_model = model("App\Models\Users_model");
            return (int) $Users_model->login_user_id();
        } catch (\Throwable $ex) {
            return 0;
        }
    }

}
