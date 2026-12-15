<?php

if (!function_exists('app_hooks')) {

    function app_hooks() {
        global $hooks;
        return $hooks;
    }
}

if (!function_exists('get_plugin_meta_data')) {

    function get_plugin_meta_data($plugin_name = "") {
        $plugin_info_array = array();

        if (!file_exists(PLUGINPATH . $plugin_name . "/index.php")) {
            return $plugin_info_array;
        }

        $plugin_index_file_contents = file_get_contents(PLUGINPATH . $plugin_name . "/index.php");

        preg_match('|Plugin Name:(.*)$|mi', $plugin_index_file_contents, $plugin_display_name);
        preg_match('|Plugin URL:(.*)$|mi', $plugin_index_file_contents, $plugin_url);
        preg_match('|Description:(.*)$|mi', $plugin_index_file_contents, $description);
        preg_match('|Version:(.*)|i', $plugin_index_file_contents, $version);
        preg_match('|Requires at least:(.*)$|mi', $plugin_index_file_contents, $requires_at_least);
        preg_match('|Author:(.*)$|mi', $plugin_index_file_contents, $author);
        preg_match('|Author URL:(.*)$|mi', $plugin_index_file_contents, $author_url);

        if (isset($plugin_display_name[1])) {
            $plugin_info_array['plugin_name'] = trim($plugin_display_name[1]);
        }

        if (isset($plugin_url[1])) {
            $plugin_info_array['plugin_url'] = trim($plugin_url[1]);
        }

        if (isset($description[1])) {
            $plugin_info_array['description'] = trim($description[1]);
        }

        if (isset($version[1])) {
            $plugin_info_array['version'] = trim($version[1]);
        } else {
            $plugin_info_array['version'] = 0;
        }

        if (isset($requires_at_least[1])) {
            $plugin_info_array['requires_at_least'] = trim($requires_at_least[1]);
        }

        if (isset($author[1])) {
            $plugin_info_array['author'] = trim($author[1]);
        }

        if (isset($author_url[1])) {
            $plugin_info_array['author_url'] = trim($author_url[1]);
        }

        return $plugin_info_array;
    }
}

if (!function_exists('register_installation_hook')) {

    function register_installation_hook($plugin_name, $function) {
        app_hooks()->add_action("app_hook_install_plugin_$plugin_name", $function);
    }
}

if (!function_exists('register_uninstallation_hook')) {

    function register_uninstallation_hook($plugin_name, $function) {
        app_hooks()->add_action("app_hook_uninstall_plugin_$plugin_name", $function);
    }
}

if (!function_exists('register_activation_hook')) {

    function register_activation_hook($plugin_name, $function) {

        app_hooks()->add_action("app_hook_activate_plugin_$plugin_name", $function);
    }
}

if (!function_exists('register_deactivation_hook')) {

    function register_deactivation_hook($plugin_name, $function) {
        app_hooks()->add_action("app_hook_deactivate_plugin_$plugin_name", $function);
    }
}

if (!function_exists('is_unsupported_plugin')) {

    function is_unsupported_plugin($plugin_name) {
        $plugin_info = get_plugin_meta_data($plugin_name);
        $app_version = get_setting("app_version");
        $error = "";

        if (get_array_value($plugin_info, "requires_at_least") && ($app_version < get_array_value($plugin_info, "requires_at_least"))) {
            $error = sprintf(app_lang("plugin_requires_at_least_error_message"), get_array_value($plugin_info, "requires_at_least"));
        }

        return $error;
    }
}

//save activated plugins to a config file as data
if (!function_exists('save_plugins_config')) {

    function save_plugins_config($plugins = array()) {
        if (is_multi_tenancy_enabled_for_plugins()) {
            //the config file is shared by all tenants and maintained by the admin (see get_plugins_of_config_file), a tenant's plugins are saved in its plugins setting
            return false;
        }

        $activated_plugins = array();
        foreach ($plugins as $plugin => $status) {
            if ($status === "activated") {
                array_push($activated_plugins, $plugin);
            }
        }

        $contents = json_encode($activated_plugins);
        file_put_contents(APPPATH . "Config/activated_plugins.json", $contents);
    }
}

//general_helper isn't loaded yet when the plugins are loaded
if (!function_exists('is_multi_tenancy_enabled_for_plugins')) {

    function is_multi_tenancy_enabled_for_plugins() {
        helper("general");
        return is_multi_tenancy_enabled();
    }
}

//plugins of Config/activated_plugins.json
//multi tenancy: the json isn't written by the app, it's the admin's single point to stop loading a plugin on every tenant
//(e.g. when a plugin breaks the database and the sites can't be reached), a plugin which isn't listed there is never loaded
if (!function_exists('get_plugins_of_config_file')) {

    function get_plugins_of_config_file() {
        $plugins = @json_decode(file_get_contents(APPPATH . "Config/activated_plugins.json"));
        if ($plugins && is_array($plugins)) {
            return $plugins;
        }

        return array();
    }
}

//get the plugins to load on this request
//single tenant: Config/activated_plugins.json
//multi tenancy: the plugins activated in the tenant's database which are also available for the tenant and listed in Config/activated_plugins.json
if (!function_exists('get_activated_plugins')) {

    function get_activated_plugins() {
        static $activated_plugins = null;
        if ($activated_plugins !== null) {
            return $activated_plugins;
        }

        $activated_plugins = array();

        if (!is_multi_tenancy_enabled_for_plugins()) {
            $activated_plugins = get_plugins_of_config_file();
            return $activated_plugins;
        }

        $tenant_settings = get_tenant_plugin_settings();
        $plugins = @unserialize(get_array_value($tenant_settings, "plugins") ?? "", array("allowed_classes" => false));
        if (!($plugins && is_array($plugins))) {
            return $activated_plugins;
        }

        $available_plugins = get_tenant_available_plugins($tenant_settings);
        foreach ($plugins as $plugin => $status) {
            if ($status === "activated" && in_array($plugin, $available_plugins, true)) {
                $activated_plugins[] = $plugin;
            }
        }

        return $activated_plugins;
    }
}

//multi tenancy: read the plugin settings from the tenant's database
//it runs before the app settings are loaded, so get_setting() can't be used
if (!function_exists('get_tenant_plugin_settings')) {

    function get_tenant_plugin_settings() {
        static $tenant_settings = null;
        if ($tenant_settings !== null) {
            return $tenant_settings;
        }

        $tenant_settings = array();

        try {
            $db = db_connect();
            $settings_table = $db->prefixTable("settings");
            $sql = "SELECT setting_name, setting_value FROM $settings_table WHERE setting_name IN ('plugins', 'tenant_available_plugins') AND deleted=0";

            //simpleQuery() doesn't trigger the DBQuery event
            //query() would initialize the events before the plugin namespaces are added, then the Config/Events.php of the plugins won't be found
            $query_result = $db->simpleQuery($sql);
            if (!$query_result) {
                throw new \RuntimeException(json_encode($db->error()));
            }

            $result_class = str_replace("Connection", "Result", get_class($db));
            $result = (new $result_class($db->connID, $query_result))->getResult();

            foreach ($result as $row) {
                $tenant_settings[$row->setting_name] = $row->setting_value;
            }
        } catch (\Throwable $e) {
            log_message("error", "Couldn't read the plugin settings of the tenant: " . $e->getMessage());
        }

        return $tenant_settings;
    }
}

//multi tenancy: the plugins a tenant can see and activate/deactivate
//hidden setting (no UI) in the tenant's database: tenant_available_plugins = JSON array of plugin folder names, e.g. ["Blog_Manager"]
//not set = no plugin is available for the tenant
//a plugin which isn't listed in Config/activated_plugins.json isn't available for any tenant
if (!function_exists('get_tenant_available_plugins')) {

    function get_tenant_available_plugins($tenant_settings = null) {
        if ($tenant_settings === null) {
            $tenant_settings = get_tenant_plugin_settings();
        }

        $plugins = @json_decode(get_array_value($tenant_settings, "tenant_available_plugins") ?? "");
        if (!($plugins && is_array($plugins))) {
            return array();
        }

        $config_file_plugins = get_plugins_of_config_file();

        $available_plugins = array();
        foreach ($plugins as $plugin) {
            //only existing plugin folders which are allowed in the config file
            if (is_string($plugin) && in_array($plugin, $config_file_plugins, true) && preg_match('/^[A-Za-z0-9_\-]+$/', $plugin) && file_exists(ROOTPATH . "plugins/" . $plugin . "/index.php")) {
                $available_plugins[] = $plugin;
            }
        }

        return $available_plugins;
    }
}

if (!function_exists('register_update_hook')) {

    function register_update_hook($plugin_name, $function) {
        app_hooks()->add_action("app_hook_update_plugin_$plugin_name", $function);
    }
}

if (!function_exists('register_data_insert_hook')) {

    function register_data_insert_hook($function) {
        app_hooks()->add_action("app_hook_data_insert", $function);
    }
}

if (!function_exists('register_data_update_hook')) {

    function register_data_update_hook($function) {
        app_hooks()->add_action("app_hook_data_update", $function);
    }
}

if (!function_exists('register_data_delete_hook')) {

    function register_data_delete_hook($function) {
        app_hooks()->add_action("app_hook_data_delete", $function);
    }
}

if (!function_exists('register_before_insert_filter_hook')) {

    function register_before_insert_filter_hook($function) {
        app_hooks()->add_action("app_filter_data_before_insert", $function);
    }
}

/*
 * Notification bridge for plugins (call these from the plugin's index.php)
 * Details: App\Libraries\Notification_registry
 *
 * register_notification_event("my_plugin_document_approved", array(
 *     "category" => "my_plugin_documents",
 *     "notify_to" => array("team_members", "team", "my_plugin_document_owner"),
 *     "info" => function ($notification, $plugin_data) {
 *         return array("url" => get_uri("my_plugin/view/" . get_array_value($plugin_data, "document_id")));
 *     },
 *     "defaults" => array("enable_web" => 1, "enable_email" => 1, "notify_to_terms" => array("my_plugin_document_owner")),
 *     "email_template" => "my_plugin_document_approved", //optional
 * ));
 *
 * Trigger: log_notification("my_plugin_document_approved", array("plugin_data" => array("document_id" => 5)));
 */
if (!function_exists('register_notification_event')) {

    function register_notification_event($event, $config = array()) {
        return \App\Libraries\Notification_registry::add_event($event, $config);
    }
}

//$resolver = function ($context) { return array(user ids); }, $context has event, user_id (creator), options and plugin_data
if (!function_exists('register_notification_term')) {

    function register_notification_term($term, $resolver) {
        return \App\Libraries\Notification_registry::add_term($term, $resolver);
    }
}

//$config = array("category" => "my_plugin", "subject" => "...", "message" => "<html>", "variables" => array("DOCUMENT_TITLE", ...))
if (!function_exists('register_email_template')) {

    function register_email_template($template_name, $config = array()) {
        return \App\Libraries\Notification_registry::add_email_template($template_name, $config);
    }
}

/**
 * Online payments (see App\Libraries\Payment_registry and Payment_processor::create_online_payment())
 *
 * Add a payment gateway for a payment method type (the class extends App\Libraries\Payment_gateways\Payment_gateway):
 * register_payment_gateway("my_gateway", "\\MyPlugin\\Libraries\\My_gateway");
 *
 * Take payments for something other than an invoice (ex: a payslip):
 * register_payment_context("my_plugin_payslip", array(
 *     "on_success" => function ($payment, $transaction) { ...mark the payslip paid...; return "my_plugin/payslips/" . $payment["context_id"]; },
 *     "can_pay" => function ($payment) { return true; } //optional
 * ));
 */
if (!function_exists('register_payment_gateway')) {

    function register_payment_gateway($payment_method_type, $class_name) {
        return \App\Libraries\Payment_registry::add_gateway($payment_method_type, $class_name);
    }
}

if (!function_exists('register_payment_context')) {

    function register_payment_context($context, $config = array()) {
        return \App\Libraries\Payment_registry::add_context($context, $config);
    }
}
