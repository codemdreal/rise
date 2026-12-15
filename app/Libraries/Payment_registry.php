<?php

namespace App\Libraries;

/**
 * Online payment gateways and payment contexts.
 *
 * Gateway = a payment provider (payment_methods.type => class extending Payment_gateways\Payment_gateway).
 * Context = what is paid for. Built in: invoice, order (store) and subscription. Plugins can add their own
 * (ex: payslip, donation) and take payments without an invoice with Payment_processor::create_online_payment().
 *
 * Plugins register them with register_payment_gateway() / register_payment_context() (plugin_helper),
 * or with the filters app_filter_payment_gateways / app_filter_payment_contexts.
 */
class Payment_registry {

    private static $gateways = array(
        "stripe" => "\\App\\Libraries\\Payment_gateways\\Stripe_gateway",
        "paypal_payments_standard" => "\\App\\Libraries\\Payment_gateways\\Paypal_gateway",
        "paytm" => "\\App\\Libraries\\Payment_gateways\\Paytm_gateway",
    );
    private static $contexts = array();
    private static $core_contexts = array("invoice", "order", "subscription");

    //helpers aren't loaded yet when plugins register (plugin index.php / RiseCustomHooks.php)
    private static function _get($array, $key) {
        return (is_array($array) && array_key_exists($key, $array)) ? $array[$key] : null;
    }

    private static function _is_valid_key($key) {
        return is_string($key) && preg_match('/^[a-z0-9_]{1,50}$/', $key);
    }

    private static function _log_error($message) {
        log_message("error", "Payment_registry: " . $message);
        return false;
    }

    //$class_name: a class extending App\Libraries\Payment_gateways\Payment_gateway
    public static function add_gateway($payment_method_type, $class_name) {
        if (!self::_is_valid_key($payment_method_type) || !is_string($class_name) || !$class_name) {
            return self::_log_error("Invalid gateway $payment_method_type.");
        }

        self::$gateways[$payment_method_type] = $class_name;
        return true;
    }

    public static function get_gateways() {
        $gateways = self::$gateways;
        try {
            $gateways = app_hooks()->apply_filters('app_filter_payment_gateways', $gateways);
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        return is_array($gateways) ? $gateways : self::$gateways;
    }

    /**
     * Returns the gateway object of a payment method row (with settings) or null when the type has no gateway class.
     * Payment methods of plugins which handle the payments themselves (app_hook_invoice_payment_extension) have no gateway here.
     */
    public static function get_gateway($payment_method_info) {
        $type = $payment_method_info && isset($payment_method_info->type) ? $payment_method_info->type : "";
        $class_name = self::_get(self::get_gateways(), $type);
        if (!$class_name || !class_exists($class_name)) {
            return null;
        }

        $gateway = new $class_name($payment_method_info);
        if (!($gateway instanceof Payment_gateways\Payment_gateway)) {
            self::_log_error("$class_name should extend App\\Libraries\\Payment_gateways\\Payment_gateway.");
            return null;
        }

        return $gateway;
    }

    /**
     * $config:
     * on_success: function ($payment, $transaction) – required. Called once per payment after the gateway confirmed it
     *     and the paid amount/currency matched. $transaction has transaction_id, amount, currency, payment_method_id.
     *     Return a redirect path (ex: "payslips/view/5") or nothing to use the payment's redirect_to.
     * can_pay: function ($payment) – optional. Called before the checkout starts, return false (or an error message) to stop it.
     * title: optional label of the context.
     */
    public static function add_context($context, $config = array()) {
        if (!self::_is_valid_key($context)) {
            return self::_log_error("Invalid context $context.");
        }

        if (in_array($context, self::$core_contexts)) {
            return self::_log_error("The context $context is reserved.");
        }

        if (!is_array($config) || !is_callable(self::_get($config, "on_success"))) {
            return self::_log_error("The context $context needs an on_success callback.");
        }

        self::$contexts[$context] = $config;
        return true;
    }

    public static function get_context($context) {
        $contexts = self::$contexts;
        try {
            $contexts = app_hooks()->apply_filters('app_filter_payment_contexts', $contexts);
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        if (!is_array($contexts) || in_array($context, self::$core_contexts)) {
            return null;
        }

        $config = self::_get($contexts, $context);
        return (is_array($config) && is_callable(self::_get($config, "on_success"))) ? $config : null;
    }

    public static function is_core_context($context) {
        return in_array($context, self::$core_contexts);
    }

    /**
     * Whether the provider of a payment method sends the invoice (option "Invoice by provider" or the gateway says so).
     * Payments of such a method don't create invoices in the app and the method isn't offered on the app invoices.
     */
    public static function is_invoice_by_provider($payment_method_info) {
        $payment_method_info = is_array($payment_method_info) ? (object) $payment_method_info : $payment_method_info;
        if (!($payment_method_info && isset($payment_method_info->type))) {
            return false;
        }

        if (isset($payment_method_info->invoice_by_provider) && $payment_method_info->invoice_by_provider) {
            return true;
        }

        $gateway = self::get_gateway($payment_method_info);
        return $gateway ? (bool) $gateway->issues_invoices() : false;
    }
}
