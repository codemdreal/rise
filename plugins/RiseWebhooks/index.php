<?php
/*
Plugin Name: Rise Webhooks
Plugin URL: https://intern.digi5.net/webhooks_settings
Description: Incoming + outgoing webhooks for Rise CRM. Advanced visual webhooks: dashboard stats/charts, payload visualizer, visual field mapping with transforms, capture test data, conditions, duplicate detection, outgoing preview, replay, search/filter, headers/response viewer and CSV export. Incoming creates leads/clients/tasks/tickets; outgoing sends signed (HMAC-SHA256) events with retries.
Version: 3.1.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/

// Plugin namespace is only autoloaded once ACTIVATED, so load explicitly
// for install/activate/uninstall hooks (same fix as RiseMcp).
if (!class_exists('RiseWebhooks\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Logic.php';
    require_once __DIR__ . '/Libraries/Store.php';
    require_once __DIR__ . '/Libraries/Dispatcher.php';
}

register_installation_hook("RiseWebhooks", function () {
    (new \RiseWebhooks\Libraries\Store())->install();
});

register_activation_hook("RiseWebhooks", function () {
    (new \RiseWebhooks\Libraries\Store())->install();
});

register_deactivation_hook("RiseWebhooks", function () {
    // Keep endpoints/subscriptions/logs on deactivation; uninstall removes them.
});

register_uninstallation_hook("RiseWebhooks", function () {
    (new \RiseWebhooks\Libraries\Store())->uninstall();
});

// Settings sidebar entry (admin settings menu).
app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "rise_webhooks", "url" => "webhooks_settings");
    return $settings_menu;
});

// Incoming webhooks are called by external systems with a token URL,
// so they must be exempt from browser CSRF protection.
app_hooks()->add_filter('app_filter_app_csrf_exclude_uris', function ($uris) {
    $uris[] = "webhook/in";
    $uris[] = "webhook/in/*";
    return $uris;
});

// Outgoing events from Crud_model data hooks (covers UI, REST API, MCP
// and incoming-webhook creates alike, since all go through ci_save).
app_hooks()->add_action('app_hook_data_insert', function ($hook) {
    (new \RiseWebhooks\Libraries\Dispatcher())->handleHook('insert', is_array($hook) ? $hook : array());
});
app_hooks()->add_action('app_hook_data_update', function ($hook) {
    (new \RiseWebhooks\Libraries\Dispatcher())->handleHook('update', is_array($hook) ? $hook : array());
});
app_hooks()->add_action('app_hook_data_delete', function ($hook) {
    (new \RiseWebhooks\Libraries\Dispatcher())->handleHook('delete', is_array($hook) ? $hook : array());
});

// Online payment completed -> payment.received (invoice_payments insert
// also fires via data hook; Dispatcher de-dupes by entity mapping only
// for insert, so guard here against double-send when both fire).
app_hooks()->add_action('app_hook_online_payment_completed', function ($hook) {
    try {
        $payment = is_array($hook) && isset($hook['payment']) ? (array) $hook['payment'] : array();
        if (empty($payment)) {
            return;
        }
        // If this payment was just inserted through ci_save, the data
        // hook already sent payment.received; only send here when the
        // payload carries no id (gateway callback without a model save).
        if (!empty($payment['id'])) {
            return;
        }
        (new \RiseWebhooks\Libraries\Dispatcher())->dispatch('payment.received', null, $payment);
    } catch (\Throwable $e) {
        log_message('error', '[RiseWebhooks] ' . $e->getMessage());
    }
});

// Retry due deliveries on every RISE cron run.
app_hooks()->add_action('app_hook_after_cron_run', function () {
    try {
        (new \RiseWebhooks\Libraries\Dispatcher())->processRetries();
    } catch (\Throwable $e) {
        log_message('error', '[RiseWebhooks] retry: ' . $e->getMessage());
    }
});
