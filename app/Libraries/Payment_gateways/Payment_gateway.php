<?php

namespace App\Libraries\Payment_gateways;

/**
 * Base class of an online payment gateway.
 *
 * A gateway only talks to the payment provider. The amount, currency and what is paid for (the context)
 * are decided on the server by Payment_processor and passed here as $payment. Never read them from the request.
 *
 * $payment keys: context, context_id, amount, currency, client_id, contact_user_id, title, description,
 * payment_method_id, payment_verification_code, return_url, cancel_url,
 * items (line items with the plugin data of the items, see Payment_processor::get_payment_items_from_rows())
 *
 * Register a new gateway: register_payment_gateway("my_gateway_type", "\\MyPlugin\\Libraries\\My_gateway");
 * The type is the payment_methods.type of the method (add its settings with the app_filter_payment_method_settings filter).
 * The provider should send the buyer back to $payment["return_url"] (payment_redirect/index/<code>, GET or POST).
 */
abstract class Payment_gateway {

    protected $payment_method; //payment method row with the settings merged as properties

    public function __construct($payment_method = null) {
        $this->payment_method = $payment_method;
    }

    /**
     * Start the checkout.
     * Return array("checkout_url" => "...") to redirect the buyer,
     * or array("checkout_form" => array("action" => "...", "fields" => array(...))) to post a form to the provider.
     * Add "gateway_data" => array(...) to keep provider references (session/order id) for verify_payment().
     * Throw an exception or return false on failure. The exception message is only logged, the buyer gets a generic error.
     * Throw Payment_buyer_exception to show the message to the buyer (only for errors the buyer can fix).
     */
    abstract public function create_checkout($payment);

    /**
     * Verify the payment with the provider after the buyer returns (or on a webhook).
     * $gateway_data = what create_checkout() returned as gateway_data, $request_data = GET/POST data of the return request (untrusted).
     * Return array("status" => "succeeded|failed|pending", "transaction_id" => "...", "amount" => paid amount, "currency" => "USD", "message" => "...")
     * Amount and currency must come from the provider (or a provider signed response), never from the request alone.
     */
    abstract public function verify_payment($payment, $gateway_data = array(), $request_data = array());

    /**
     * Whether the gateway can start a subscription (recurring) checkout. Only Stripe does it now.
     */
    public function supports_subscription() {
        return false;
    }

    /**
     * Return true when the provider always sends its own invoice to the buyer (ex: a merchant of record).
     * Then the payments of this method don't create invoices in the app, like the "Invoice by provider" option of the payment method.
     */
    public function issues_invoices() {
        return false;
    }

    /**
     * Return true when verify_payment() works without the buyer's return request (it asks the provider by the saved gateway_data).
     * Then the cron job re-checks the unfinished payments of this method, ex: paid but the webhook and the return never arrived.
     */
    public function can_recheck_payments() {
        return false;
    }

    //decimals of a currency in minor units
    public static function get_currency_decimals($currency = "") {
        $zero_decimal_currencies = array("BIF", "CLP", "DJF", "GNF", "JPY", "KMF", "KRW", "MGA", "PYG", "RWF", "UGX", "VND", "VUV", "XAF", "XOF", "XPF");
        return in_array(strtoupper(trim((string) $currency)), $zero_decimal_currencies) ? 0 : 2;
    }

    public static function round_amount($amount, $currency = "") {
        return round((float) $amount, self::get_currency_decimals($currency));
    }

    //amount as a plain string, ex: 10.50 or 1000 (for zero decimal currencies)
    public static function format_amount($amount, $currency = "") {
        return number_format(self::round_amount($amount, $currency), self::get_currency_decimals($currency), ".", "");
    }

    //amount in the smallest unit (cents)
    public static function to_minor_units($amount, $currency = "") {
        return (int) round(self::round_amount($amount, $currency) * pow(10, self::get_currency_decimals($currency)));
    }

    public static function from_minor_units($amount, $currency = "") {
        return $amount / pow(10, self::get_currency_decimals($currency));
    }

    protected function get_setting($name, $default = "") {
        if ($this->payment_method && isset($this->payment_method->$name)) {
            return $this->payment_method->$name;
        }

        return $default;
    }
}
