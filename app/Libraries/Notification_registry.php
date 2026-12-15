<?php

namespace App\Libraries;

/*
 * Bridge between plugins and the notification system.
 *
 * Plugins register their notification events, recipient terms and email templates
 * from their index.php (see register_notification_event(), register_notification_term()
 * and register_email_template() in plugin_helper). Nothing touches the database at
 * registration time; the needed rows are created when they're first used.
 *
 * Core events stay in get_notification_config(). A plugin can't override a core event,
 * term or email template through this registry.
 */

class Notification_registry {

    private static $events = array();
    private static $terms = array();
    private static $email_templates = array();
    private static $synced_events = array();
    private static $synced_templates = array();
    private static $core_event_names = null;

    const MAX_PLUGIN_DATA_LENGTH = 10000;

    //plugin index files are loaded before the helpers, so don't use get_array_value() here
    private static function _get($array, $key) {
        return (is_array($array) && array_key_exists($key, $array)) ? $array[$key] : null;
    }

    private static function _is_valid_key($key, $max_length = 100) {
        return is_string($key) && strlen($key) <= $max_length && preg_match('/^[a-z][a-z0-9_]*$/', $key);
    }

    private static $logged_errors = array();

    private static function _log_error($message) {
        if (!isset(self::$logged_errors[$message])) {
            self::$logged_errors[$message] = true; //log once per request
            log_message('error', '[Notification_registry] ' . $message);
        }
    }

    /*
     * $config keys:
     * category (required): lang key of the category shown in notification settings
     * notify_to (required): array of allowed terms; core terms (team_members, team, client_primary_contact...) or registered plugin terms
     * info: function ($notification, $plugin_data) returning array("url" => ...) or array("ajax_modal_url" => ..., "id" => ...) or array("app_modal_url" => ...)
     * description: function ($notification, $plugin_data, $for_slack) returning extra html/text shown under the notification
     * can_notify_user: function ($user, $context) returning false to skip a recipient (permission check)
     * email_template: name of a registered email template to use for the email, otherwise the general notification template is used
     * email_parser_data: function ($notification, $plugin_data) returning array("VAR" => value) for the email template
     * defaults: array("enable_web" => 1, "enable_email" => 0, "enable_slack" => 0, "notify_to_terms" => array(...)) used when the setting row is created
     */
    public static function add_event($event, $config = array()) {
        if (!self::_is_valid_key($event)) {
            self::_log_error("Invalid event name: " . (is_string($event) ? $event : gettype($event)));
            return false;
        }

        if (!is_array($config) || !self::_is_valid_key(self::_get($config, "category"), 50)) {
            self::_log_error("Event $event: a valid category is required.");
            return false;
        }

        $notify_to = self::_get($config, "notify_to");
        if (!is_array($notify_to) || !count($notify_to)) {
            self::_log_error("Event $event: notify_to must be a non-empty array.");
            return false;
        }

        foreach (array("info", "description", "can_notify_user", "email_parser_data") as $callback) {
            if (isset($config[$callback]) && !is_callable($config[$callback])) {
                self::_log_error("Event $event: $callback must be callable.");
                return false;
            }
        }

        $email_template = self::_get($config, "email_template");
        if ($email_template && !self::_is_valid_key($email_template, 50)) {
            self::_log_error("Event $event: invalid email template name.");
            return false;
        }

        $config["notify_to"] = array_values(array_unique(array_filter($notify_to, "is_string")));
        self::$events[$event] = $config;
        return true;
    }

    /*
     * $resolver: function ($context) returning an array of user ids
     * $context = array("event", "user_id" (creator), "options", "plugin_data")
     */
    public static function add_term($term, $resolver) {
        if (!self::_is_valid_key($term, 50) || !is_callable($resolver)) {
            self::_log_error("Invalid notification term: " . (is_string($term) ? $term : gettype($term)));
            return false;
        }

        if (in_array($term, \App\Models\Notification_settings_model::core_notify_to_terms())) {
            self::_log_error("Term $term is a core term and can't be registered.");
            return false;
        }

        self::$terms[$term] = $resolver;
        return true;
    }

    /*
     * $config keys:
     * category (required): lang key of the group shown in Settings > Email templates
     * subject (required), message (required): default subject and html message
     * variables: array of variable names (without braces) shown under the editor
     */
    public static function add_email_template($template_name, $config = array()) {
        if (!self::_is_valid_key($template_name, 50)) {
            self::_log_error("Invalid email template name: " . (is_string($template_name) ? $template_name : gettype($template_name)));
            return false;
        }

        if (!is_array($config) || !self::_is_valid_key(self::_get($config, "category"), 50) || !self::_get($config, "subject") || !self::_get($config, "message")) {
            self::_log_error("Email template $template_name: category, subject and message are required.");
            return false;
        }

        $variables = self::_get($config, "variables");
        $config["variables"] = is_array($variables) ? array_values(array_filter($variables, function ($variable) {
            return is_string($variable) && preg_match('/^[A-Z][A-Z0-9_]*$/', $variable);
        })) : array();

        self::$email_templates[$template_name] = $config;
        return true;
    }

    public static function get_events() {
        return self::$events;
    }

    public static function get_event($event) {
        return self::_get(self::$events, $event);
    }

    public static function is_plugin_event($event) {
        return is_string($event) && array_key_exists($event, self::$events);
    }

    public static function get_terms() {
        return array_keys(self::$terms);
    }

    public static function get_email_templates() {
        return self::$email_templates;
    }

    public static function get_email_template($template_name) {
        return self::_get(self::$email_templates, $template_name);
    }

    //plugin events in the format of get_notification_config(), core events are never overridden
    public static function get_notification_config($core_events = array()) {
        self::$core_event_names = array_keys($core_events);
        $events = array();

        foreach (self::$events as $event => $config) {
            if (array_key_exists($event, $core_events)) {
                self::_log_error("Event $event is a core event and can't be registered.");
                continue;
            }

            $info = self::_get($config, "info");
            $events[$event] = array(
                "notify_to" => $config["notify_to"],
                "info" => function ($notification) use ($info) {
                    if (!$info) {
                        return array("url" => "");
                    }

                    $result = call_user_func($info, $notification, self::get_plugin_data($notification));
                    return is_array($result) ? $result : array("url" => "");
                }
            );
        }

        return $events;
    }

    //plugin data is saved as json in the notifications.description column
    public static function get_plugin_data($notification) {
        $description = "";
        if (is_object($notification) && isset($notification->description)) {
            $description = $notification->description;
        } else if (is_array($notification)) {
            $description = self::_get($notification, "description");
        }

        if (!$description || !is_string($description)) {
            return array();
        }

        $plugin_data = json_decode($description, true);
        return is_array($plugin_data) ? $plugin_data : array();
    }

    //validate the plugin data which came from log_notification() and return the json, or an empty string
    public static function prepare_plugin_data($plugin_data) {
        if (!$plugin_data) {
            return "";
        }

        if (is_string($plugin_data)) {
            if (strlen($plugin_data) > self::MAX_PLUGIN_DATA_LENGTH) {
                self::_log_error("Plugin data is too long.");
                return "";
            }
            $plugin_data = json_decode($plugin_data, true);
        }

        if (!is_array($plugin_data) || !count($plugin_data)) {
            return "";
        }

        $json = json_encode($plugin_data, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if (!$json || strlen($json) > self::MAX_PLUGIN_DATA_LENGTH) {
            self::_log_error("Plugin data is too long or invalid.");
            return "";
        }

        return $json;
    }

    //user ids from the registered terms which are selected in the notification setting and allowed for the event
    public static function get_term_user_ids($event, $selected_terms, $context) {
        $event_config = self::get_event($event);
        if (!$event_config || !is_array($selected_terms)) {
            return array();
        }

        $user_ids = array();
        foreach ($selected_terms as $term) {
            $resolver = self::_get(self::$terms, $term);
            if (!$resolver || !in_array($term, $event_config["notify_to"])) {
                continue;
            }

            try {
                $result = call_user_func($resolver, $context);
            } catch (\Throwable $ex) {
                log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
                continue;
            }

            if (!is_array($result)) {
                continue;
            }

            foreach ($result as $user_id) {
                if (is_numeric($user_id) && (int) $user_id > 0) {
                    $user_ids[(int) $user_id] = (int) $user_id;
                }
            }
        }

        return array_values($user_ids);
    }

    public static function can_notify_user($event, $user, $context) {
        $callback = self::_get(self::get_event($event) ?: array(), "can_notify_user");
        if (!$callback) {
            return true;
        }

        try {
            return call_user_func($callback, $user, $context) !== false;
        } catch (\Throwable $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
            return false; //don't notify if the permission check failed
        }
    }

    public static function get_description($notification, $for_slack = false) {
        $event = is_object($notification) && isset($notification->event) ? $notification->event : "";
        $callback = self::_get(self::get_event($event) ?: array(), "description");
        if (!$callback) {
            return "";
        }

        try {
            $description = call_user_func($callback, $notification, self::get_plugin_data($notification), $for_slack);
            return is_string($description) ? $description : "";
        } catch (\Throwable $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
            return "";
        }
    }

    public static function get_email_parser_data($notification) {
        $callback = self::_get(self::get_event($notification->event) ?: array(), "email_parser_data");
        if (!$callback) {
            return array();
        }

        try {
            $result = call_user_func($callback, $notification, self::get_plugin_data($notification));
        } catch (\Throwable $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
            return array();
        }

        $parser_data = array();
        if (is_array($result)) {
            foreach ($result as $key => $value) {
                if (is_string($key) && preg_match('/^[A-Z][A-Z0-9_]*$/', $key) && (is_scalar($value) || is_null($value))) {
                    $parser_data[$key] = (string) $value;
                }
            }
        }

        return $parser_data;
    }

    //email template name of a plugin event, only if the template is registered and its row exists
    public static function get_event_email_template($event) {
        $template_name = self::_get(self::get_event($event) ?: array(), "email_template");
        if (!$template_name || !self::get_email_template($template_name)) {
            return "";
        }

        return self::sync_email_templates($template_name) ? $template_name : "";
    }

    //create the missing notification setting rows of the plugin events
    public static function sync_notification_settings($only_event = "") {
        $events = self::$events;
        if ($only_event) {
            if (!self::is_plugin_event($only_event)) {
                return false;
            }
            $events = array($only_event => self::$events[$only_event]);
        }

        $events = array_diff_key($events, self::$synced_events);
        if (!count($events)) {
            return true;
        }

        $core_events = self::_get_core_event_names();
        $Notification_settings_model = model("App\Models\Notification_settings_model");
        $db = db_connect('default');
        $table = $db->prefixTable('notification_settings');

        $existing_events = array();
        $rows = $db->table($table)->select("event")->whereIn("event", array_keys($events))->get()->getResult();
        foreach ($rows as $row) {
            $existing_events[$row->event] = true;
        }

        $max_sort = (int) self::_get((array) $db->table($table)->selectMax("sort")->get()->getRow(), "sort");

        foreach ($events as $event => $config) {
            self::$synced_events[$event] = true;

            if (isset($existing_events[$event]) || in_array($event, $core_events)) {
                continue;
            }

            $defaults = self::_get($config, "defaults");
            $defaults = is_array($defaults) ? $defaults : array();

            $default_terms = self::_get($defaults, "notify_to_terms");
            $default_terms = is_array($default_terms) ? array_intersect($default_terms, $config["notify_to"], $Notification_settings_model->notify_to_terms()) : array();
            $default_terms = array_diff($default_terms, array("team", "team_members"));

            $max_sort++;
            $data = array(
                "event" => $event,
                "category" => $config["category"],
                "enable_email" => self::_get($defaults, "enable_email") ? 1 : 0,
                "enable_web" => self::_get($defaults, "enable_web") ? 1 : 0,
                "enable_slack" => self::_get($defaults, "enable_slack") ? 1 : 0,
                "notify_to_team" => "",
                "notify_to_team_members" => "",
                "notify_to_terms" => implode(",", $default_terms),
                "sort" => $max_sort
            );

            $Notification_settings_model->ci_save($data);
        }

        return true;
    }

    //create the missing default rows of the plugin email templates
    public static function sync_email_templates($only_template = "") {
        $templates = self::$email_templates;
        if ($only_template) {
            if (!self::get_email_template($only_template)) {
                return false;
            }
            $templates = array($only_template => self::$email_templates[$only_template]);
        }

        $templates = array_diff_key($templates, self::$synced_templates);
        if (!count($templates)) {
            return true;
        }

        $db = db_connect('default');
        $table = $db->prefixTable('email_templates');

        $existing_templates = array();
        $rows = $db->table($table)->select("template_name")->whereIn("template_name", array_keys($templates))->where("template_type", "default")->where("deleted", 0)->get()->getResult();
        foreach ($rows as $row) {
            $existing_templates[$row->template_name] = true;
        }

        $Email_templates_model = model("App\Models\Email_templates_model");
        foreach ($templates as $template_name => $config) {
            self::$synced_templates[$template_name] = true;

            if (isset($existing_templates[$template_name])) {
                continue;
            }

            $data = array(
                "template_name" => $template_name,
                "email_subject" => $config["subject"],
                "default_message" => $config["message"],
                "custom_message" => "",
                "template_type" => "default",
                "language" => ""
            );
            $Email_templates_model->ci_save($data);
        }

        return true;
    }

    private static function _get_core_event_names() {
        if (self::$core_event_names === null) {
            helper('notifications');
            get_notification_config(); //it sets the core event names
        }

        return self::$core_event_names ? self::$core_event_names : array();
    }
}
