<?php

namespace App\Libraries;

use App\Libraries\Payment_gateways\Payment_gateway;

/**
 * Common flow of every online payment.
 *
 * 1. create_online_payment($payment): the amount/currency/context are decided on the server. Saves a verification row
 *    (type invoice_payment) with the expected payment and starts the gateway checkout (Payment_registry::get_gateway()).
 * 2. complete_online_payment($code, $request_data): the gateway verifies the payment with the provider, the paid amount and
 *    currency must match the expected payment, one request at a time processes it (database lock: redirect and webhook can't
 *    both process it, and a retry completes a payment whose request died, ex: server restart; the order is saved atomically),
 *    then the context handler runs: invoice → invoice payment, order → order + invoice + payment (order + payment on the order
 *    when the provider sends the invoice, see Payment_registry::is_invoice_by_provider()), custom → on_success callback.
 *
 * Invoice/order/subscription payments from the app start with start_online_payment_from_request() (pay_invoice/init_online_payment).
 * init_online_payment() and process_successful_payment() are kept for older callers (plugins, payments started before the update).
 */
class Payment_processor {

    private $ci;
    private $request;

    const PAYMENT_VERSION = 2;

    public function __construct($parent_controller_instance) {
        $this->ci = $parent_controller_instance;
        $this->request = \Config\Services::request(); // we can't use it from the passed instanace because it won't work when that's extended from security controller
    }

    /**
     * Start a payment of an invoice, store order or subscription from the posted payment form.
     * Only the ids and the chosen amount (partial payments) are taken from the request, everything else is loaded here.
     * Returns array("success" => true, "checkout_url" => ...) or array("success" => true, "checkout_form" => array("action", "fields"))
     * or array("success" => false, "message" => ...)
     * $data overrides the posted values (ex: the store checkout starts the order payment with its own verification code)
     */
    public function start_online_payment_from_request($login_user_id = 0, $data = array()) {
        try {
            $payment = $this->_prepare_payment_from_request($login_user_id, $data);
        } catch (\Exception $ex) {
            return array("success" => false, "message" => $ex->getMessage());
        }

        return $this->create_online_payment($payment);
    }

    //kept for older callers, returns the checkout url (or false)
    public function init_online_payment($login_user_id = 0) {
        $result = $this->start_online_payment_from_request($login_user_id);
        if (get_array_value($result, "success") && get_array_value($result, "checkout_url")) {
            return get_array_value($result, "checkout_url");
        }

        if (get_array_value($result, "message")) {
            log_message("notice", "Online payment: " . get_array_value($result, "message"));
        }

        return false;
    }

    private function _get_login_user() {
        return (isset($this->ci->login_user) && isset($this->ci->login_user->id) && $this->ci->login_user->id) ? $this->ci->login_user : null;
    }

    private function _prepare_payment_from_request($login_user_id = 0, $data = array()) {
        $get_value = function ($key) use ($data) {
            return array_key_exists($key, $data) ? $data[$key] : $this->request->getPost($key);
        };

        $invoice_id = (int) $get_value("invoice_id");
        $subscription_id = (int) $get_value("subscription_id");
        $verification_code = $get_value("verification_code");
        $verification_code = is_string($verification_code) ? $verification_code : "";
        $payment_method_id = (int) $get_value("payment_method_id");

        $login_user = $login_user_id ? $this->_get_login_user() : null;
        if ($login_user_id && !($login_user && $login_user->id == $login_user_id && $login_user->user_type === "client")) {
            throw new \Exception(app_lang("access_denied"));
        }

        //the payment method should be available for the client payments
        //(methods whose provider sends the invoice can't pay the app invoices/subscriptions)
        $is_available_payment_method = false;
        foreach ($this->ci->Payment_methods_model->get_available_online_payment_methods(array("for_invoice" => ($invoice_id || $subscription_id))) as $available_payment_method) {
            if (get_array_value($available_payment_method, "id") == $payment_method_id) {
                $is_available_payment_method = true;
            }
        }

        if (!$payment_method_id || !$is_available_payment_method) {
            throw new \Exception(app_lang("error_occurred"));
        }

        $payment = array("payment_method_id" => $payment_method_id);

        if ($invoice_id) {
            $invoice_info = $this->ci->Invoices_model->get_one($invoice_id);
            if (!($invoice_info && $invoice_info->id && !$invoice_info->deleted && $invoice_info->type !== "credit_note" && !in_array($invoice_info->status, array("cancelled", "credited")))) {
                throw new \Exception(app_lang("error_occurred"));
            }

            if ($login_user) {
                if ($invoice_info->client_id != $login_user->client_id) {
                    throw new \Exception(app_lang("access_denied"));
                }

                $contact_user_id = $login_user->id;
                $redirect_to = "invoices/preview/$invoice_id";
            } else {
                //public invoice payment, the posted values should match the verification data of the public link
                $contact_user_id = $this->request->getPost("contact_user_id");
                if (!validate_invoice_verification_code($verification_code, array("invoice_id" => $this->request->getPost("invoice_id"), "client_id" => $this->request->getPost("client_id"), "contact_id" => $contact_user_id)) || $this->request->getPost("client_id") != $invoice_info->client_id) {
                    throw new \Exception(app_lang("access_denied"));
                }

                $redirect_to = "pay_invoice/index/$verification_code";
            }

            $this->_validate_client_can_pay_online($invoice_info->client_id);

            $invoice_total_summary = $this->ci->Invoices_model->get_invoice_total_summary($invoice_id);
            $balance_due = $invoice_total_summary->balance_due * 1;
            $currency = $invoice_total_summary->currency;

            if ($balance_due <= 0) {
                throw new \Exception(app_lang("error_occurred"));
            }

            $payment_amount = $balance_due;
            if (get_setting("allow_partial_invoice_payment_from_clients")) {
                //the amount entered by the client, it's what will be charged and recorded (checked again after the payment)
                $payment_amount = unformat_currency((string) $this->request->getPost("payment_amount"));
                if (!is_numeric($payment_amount)) {
                    throw new \Exception(app_lang("error_occurred"));
                }

                $payment_amount = Payment_gateway::round_amount($payment_amount, $currency);
                if ($payment_amount > Payment_gateway::round_amount($balance_due, $currency) + 0.000001) {
                    throw new \Exception(app_lang("invoice_over_payment_error_message"));
                }
            }

            $payment["context"] = "invoice";
            $payment["context_id"] = $invoice_id;
            $payment["client_id"] = $invoice_info->client_id;
            $payment["contact_user_id"] = (int) $contact_user_id;
            $payment["title"] = $invoice_info->display_id;
            $payment["description"] = app_lang("pay_invoice") . ": (" . to_currency($payment_amount, $currency . " ") . ")";
            $payment["redirect_to"] = $redirect_to;
            $payment["legacy_data"] = array("verification_code" => $login_user ? "" : $verification_code);
            $payment["items"] = self::get_invoice_payment_items($invoice_info);
        } else if ($subscription_id) {
            if (!$login_user) {
                throw new \Exception(app_lang("access_denied"));
            }

            $subscription_info = $this->ci->Subscriptions_model->get_one($subscription_id);
            if (!($subscription_info && $subscription_info->id && !$subscription_info->deleted && $subscription_info->client_id == $login_user->client_id && $subscription_info->status === "pending" && $subscription_info->type !== "app" && !$subscription_info->stripe_subscription_id)) {
                throw new \Exception(app_lang("access_denied"));
            }

            $this->_validate_client_can_pay_online($subscription_info->client_id);

            $subscription_total_summary = $this->ci->Subscriptions_model->get_subscription_total_summary($subscription_id);
            $payment_amount = $subscription_total_summary->balance_due * 1;
            $currency = $subscription_total_summary->currency;

            $payment["context"] = "subscription";
            $payment["context_id"] = $subscription_id;
            $payment["client_id"] = $subscription_info->client_id;
            $payment["contact_user_id"] = $login_user->id;
            $payment["title"] = $subscription_info->display_id;
            $payment["description"] = app_lang("pay_subscription") . ": (" . to_currency($payment_amount, $currency . " ") . ")";
            $payment["redirect_to"] = "subscriptions/preview/$subscription_id";
            $payment["legacy_data"] = array("verification_code" => "");
            $payment["items"] = self::get_payment_items_from_rows($this->ci->Subscription_items_model->get_all_where(array("subscription_id" => $subscription_id, "deleted" => 0), 0, 0, "sort")->getResult());
        } else if ($verification_code) {
            //paying for an order from the store, the amount is the total of the confirmed order
            if (!$login_user) {
                throw new \Exception(app_lang("access_denied"));
            }

            $order_verification_data = $this->_get_order_verification_data($verification_code, $login_user->id, $login_user->client_id);
            if (!$order_verification_data) {
                throw new \Exception(app_lang("access_denied"));
            }

            $this->_validate_client_can_pay_online($login_user->client_id);

            $order_total_summary = $this->ci->Orders_model->get_order_total_summary_from_verification_data($order_verification_data);
            $payment_amount = $order_total_summary->balance_due * 1;
            $currency = $order_total_summary->currency;

            $payment["context"] = "order";
            $payment["context_id"] = 0;
            $payment["client_id"] = $login_user->client_id;
            $payment["contact_user_id"] = $login_user->id;
            $payment["title"] = app_lang("process_payment");
            $payment["description"] = app_lang("process_payment") . ": (" . to_currency($payment_amount, $currency . " ") . ")";
            $payment["redirect_to"] = "store/process_order";
            $payment["legacy_data"] = array("verification_code" => $verification_code);
            $payment["items"] = self::get_payment_items_from_rows(get_array_value($order_verification_data, "order_items"));
        } else {
            throw new \Exception(app_lang("error_occurred"));
        }

        $payment["amount"] = $payment_amount;
        $payment["currency"] = $currency;

        return $payment;
    }

    private function _validate_client_can_pay_online($client_id) {
        $client_info = $this->ci->Clients_model->get_one($client_id);
        if (!($client_info && $client_info->id && !$client_info->deleted) || $client_info->disable_online_payment) {
            throw new \Exception(app_lang("online_payment_not_allowed_message"));
        }
    }

    /**
     * Start an online payment for anything (invoice, order or a registered context like a payslip).
     * The caller is responsible for the access check and must pass trusted values, never the posted amount as is.
     *
     * $payment = array(
     *     "context" => "invoice|order|subscription|<registered context>",
     *     "context_id" => 5,
     *     "amount" => 100.50,
     *     "currency" => "USD",
     *     "payment_method_id" => 2, //an online payable payment method with a gateway (stripe, paypal, paytm or a registered one)
     *     "client_id" => 1, "contact_user_id" => 3, //optional for custom contexts
     *     "title" => "Payslip #5", "description" => "...",
     *     "redirect_to" => "my_plugin/payslips/5", //after the payment and on cancel
     *     "data" => array(), //anything the context handler needs later
     * );
     * Returns array("success" => true, "checkout_url" => "...") or array("success" => true, "checkout_form" => array("action" => "...", "fields" => array()))
     * or array("success" => false, "message" => "...")
     */
    /*
     * line items of a payment, for gateways that need them (ex: Paddle checkout with the price ids saved by a plugin).
     * Available to gateways as $payment["items"]: [["title", "description", "quantity", "unit_type", "rate", "total", "item_id", "plugin_data" => array()], ...]
     * The amount to charge is still $payment["amount"] (an invoice can be paid partially).
     */
    public static function get_payment_items_from_rows($rows) {
        $items = array();
        if (!is_array($rows)) {
            return $items;
        }

        foreach ($rows as $row) {
            $row = (array) $row;
            $items[] = array(
                "title" => (string) get_array_value($row, "title"),
                "description" => (string) get_array_value($row, "description"),
                "quantity" => get_array_value($row, "quantity") * 1,
                "unit_type" => (string) get_array_value($row, "unit_type"),
                "rate" => get_array_value($row, "rate") * 1,
                "total" => get_array_value($row, "total") * 1,
                "item_id" => (int) get_array_value($row, "item_id"),
                "plugin_data" => Store_manager::clean_plugin_data(Store_manager::get_plugin_data(get_array_value($row, "plugin_data")))
            );
        }

        return $items;
    }

    //invoice items with the plugin data of the order items (invoice created from an order) or of the library items
    public static function get_invoice_payment_items($invoice_info) {
        $Invoice_items_model = model("App\Models\Invoice_items_model");
        $invoice_items = $Invoice_items_model->get_all_where(array("invoice_id" => $invoice_info->id, "deleted" => 0), 0, 0, "sort")->getResult();

        $order_items_of_item = array();
        if ($invoice_info->order_id) {
            $Order_items_model = model("App\Models\Order_items_model");
            foreach ($Order_items_model->get_all_where(array("order_id" => $invoice_info->order_id, "deleted" => 0), 0, 0, "sort")->getResult() as $order_item) {
                $order_items_of_item[$order_item->item_id][] = $order_item;
            }
        }

        $Items_model = model("App\Models\Items_model");
        $library_items = array();
        $rows = array();
        foreach ($invoice_items as $invoice_item) {
            $row = (array) $invoice_item;
            $item_id = $invoice_item->item_id;

            if (isset($order_items_of_item[$item_id]) && $order_items_of_item[$item_id]) {
                $row["plugin_data"] = array_shift($order_items_of_item[$item_id])->plugin_data;
            } else if ($item_id) {
                if (!isset($library_items[$item_id])) {
                    $library_items[$item_id] = $Items_model->get_one($item_id);
                }
                $row["plugin_data"] = $library_items[$item_id]->plugin_data;
            }

            $rows[] = $row;
        }

        return self::get_payment_items_from_rows($rows);
    }

    public function create_online_payment($payment = array()) {
        $context = get_array_value($payment, "context");
        $currency = strtoupper(trim((string) get_array_value($payment, "currency")));
        $amount = Payment_gateway::round_amount(get_array_value($payment, "amount"), $currency);
        $payment_method_id = (int) get_array_value($payment, "payment_method_id");
        $redirect_to = (string) get_array_value($payment, "redirect_to");

        $error = function ($message = "") {
            return array("success" => false, "message" => $message ? $message : app_lang("error_occurred"));
        };

        $context_config = Payment_registry::is_core_context($context) ? null : Payment_registry::get_context($context);
        if (!Payment_registry::is_core_context($context) && !$context_config) {
            log_message("error", "Online payment: unknown payment context " . $context);
            return $error();
        }

        if ($amount <= 0 || !$currency || strlen($currency) > 10) {
            return $error(app_lang("error_occurred"));
        }

        //store checkout is paused (maintenance), a payment that is already made is still completed
        if ($context === "order" && Store_manager::is_checkout_paused($this->_get_login_user())) {
            return $error(Store_manager::get_checkout_paused_message());
        }

        $payment_method_info = $this->ci->Payment_methods_model->get_one_with_settings($payment_method_id);
        if (!($payment_method_info && $payment_method_info->id && !$payment_method_info->deleted && $payment_method_info->online_payable)) {
            return $error();
        }

        $minimum_payment_amount = $payment_method_info->minimum_payment_amount ? $payment_method_info->minimum_payment_amount * 1 : 0;
        if ($amount < $minimum_payment_amount) {
            return $error(app_lang('minimum_payment_validation_message') . " " . to_currency($minimum_payment_amount, $currency . " "));
        }

        $gateway = Payment_registry::get_gateway($payment_method_info);
        if (!$gateway) {
            return $error();
        }

        if ($context === "subscription" && !$gateway->supports_subscription()) {
            return $error();
        }

        $payment_verification_code = make_random_string();

        $legacy_data = get_array_value($payment, "legacy_data");
        $legacy_data = is_array($legacy_data) ? $legacy_data : array();

        $payment = array(
            "context" => $context,
            "context_id" => (int) get_array_value($payment, "context_id"),
            "amount" => $amount,
            "currency" => $currency,
            "payment_method_id" => $payment_method_id,
            "client_id" => (int) get_array_value($payment, "client_id"),
            "contact_user_id" => (int) get_array_value($payment, "contact_user_id"),
            "title" => (string) get_array_value($payment, "title"),
            "description" => (string) get_array_value($payment, "description"),
            "redirect_to" => $redirect_to,
            "cancel_url" => get_uri($redirect_to),
            "return_url" => get_uri("payment_redirect/index/$payment_verification_code"),
            "data" => is_array(get_array_value($payment, "data")) ? get_array_value($payment, "data") : array(),
            "items" => self::get_payment_items_from_rows(get_array_value($payment, "items")),
            "payment_verification_code" => $payment_verification_code,
        );

        if ($context_config && is_callable(get_array_value($context_config, "can_pay"))) {
            $can_pay = call_user_func(get_array_value($context_config, "can_pay"), $payment);
            if ($can_pay !== true && $can_pay !== null) {
                return $error(is_string($can_pay) ? $can_pay : app_lang("access_denied"));
            }
        }

        //older code reads these keys from the verification params (Stripe_redirect::subscription, stripe metadata)
        $payment["legacy_data"] = array(
            "verification_code" => get_array_value($legacy_data, "verification_code") ? get_array_value($legacy_data, "verification_code") : "",
            "invoice_id" => $context === "invoice" ? $payment["context_id"] : 0,
            "subscription_id" => $context === "subscription" ? $payment["context_id"] : 0,
            "contact_user_id" => $payment["contact_user_id"],
            "client_id" => $payment["client_id"],
            "payment_method_id" => $payment_method_id,
        );

        try {
            $checkout = $gateway->create_checkout($payment);
        } catch (\App\Libraries\Payment_gateways\Payment_buyer_exception $ex) {
            return $error($ex->getMessage());
        } catch (\Exception $ex) {
            //setup or provider errors are for the admin, the buyer gets a generic error
            log_message("error", "Online payment checkout failed (payment method $payment_method_id): " . $ex->getMessage());
            return $error(app_lang("something_went_wrong"));
        }

        $checkout_url = get_array_value($checkout ? $checkout : array(), "checkout_url");
        $checkout_form = get_array_value($checkout ? $checkout : array(), "checkout_form");
        if (!$checkout_url && !$checkout_form) {
            return $error();
        }

        $gateway_data = get_array_value($checkout, "gateway_data");
        $gateway_data = is_array($gateway_data) ? $gateway_data : array();

        $params = array_merge($payment["legacy_data"], $gateway_data, array(
            "payment_version" => self::PAYMENT_VERSION,
            "payment" => $payment,
            "gateway_data" => $gateway_data,
        ));
        unset($params["payment"]["legacy_data"]);

        //an order payment keeps its own copy of the confirmed cart: the buyer's next checkout overwrites the shared snapshot
        //and a completed payment deletes it, then this payment (ex: paid in another tab, completed by a retry) still has its cart
        if ($context === "order" && get_array_value($params, "verification_code")) {
            $order_snapshot = $this->_get_order_snapshot(get_array_value($params, "verification_code"));
            $params_with_snapshot = array_merge($params, array("order_snapshot" => $order_snapshot));
            if ($order_snapshot && strlen(serialize($params_with_snapshot)) <= 60000) { //params is a text column
                $params = $params_with_snapshot;
            }
        }

        $verification_data = array(
            "type" => "invoice_payment",
            "code" => $payment_verification_code,
            "params" => serialize($params)
        );

        if (!$this->ci->Verification_model->ci_save($verification_data)) {
            return $error();
        }

        $result = array("success" => true, "payment_verification_code" => $payment_verification_code);
        if ($checkout_url) {
            $result["checkout_url"] = $checkout_url;
        } else {
            $result["checkout_form"] = $checkout_form;
        }

        return $result;
    }

    //returns the params of a payment started with create_online_payment(), or null for older payments
    public static function get_online_payment_params($verification_info) {
        if (!($verification_info && isset($verification_info->params) && is_string($verification_info->params))) {
            return null;
        }

        $params = @unserialize($verification_info->params, array("allowed_classes" => false));
        if (!(is_array($params) && get_array_value($params, "payment_version") == self::PAYMENT_VERSION && is_array(get_array_value($params, "payment")))) {
            return null;
        }

        return $params;
    }

    /**
     * Unfinished online payments the cron job should check now: of gateways that can_recheck_payments(), not checked recently.
     * Ex: paid, but the webhook and the buyer's return never arrived (the provider gave up retrying, wrong webhook url).
     * Returns the payment verification codes.
     */
    public function get_online_payments_to_recheck($limit = 20) {
        $codes = array();
        $gateways = array();
        $rows = $this->ci->Verification_model->get_unfinished_online_payments(10, 500)->getResult();
        foreach ($rows as $row) {
            if (count($codes) >= $limit) {
                break;
            }

            $params = self::get_online_payment_params($row);
            if (!$params || get_array_value($params, "recheck_after") > time()) {
                continue;
            }

            $payment_method_id = (int) get_array_value(get_array_value($params, "payment"), "payment_method_id");
            if (!array_key_exists($payment_method_id, $gateways)) {
                $gateway = Payment_registry::get_gateway($this->ci->Payment_methods_model->get_one_with_settings($payment_method_id));
                $gateways[$payment_method_id] = $gateway && $gateway->can_recheck_payments();
            }

            if ($gateways[$payment_method_id]) {
                $codes[] = $row->code;
            }
        }

        return $codes;
    }

    /**
     * Check an unfinished online payment with the provider and complete it when it's paid (same as the webhook).
     * Unpaid ones are checked again later (the wait grows with the age, up to 12 hours), for 30 days. Returns the status.
     */
    public function recheck_online_payment($payment_verification_code) {
        $result = $this->complete_online_payment($payment_verification_code, array(), array("redirect" => false));
        $status = get_array_value($result ? $result : array(), "status");
        if (get_array_value($result, "success") || $status === "not_found" || $status === "processing") {
            return $status;
        }

        //schedule the next check, with the lock: never overwrite the completion of another request
        $verification_info = $this->ci->Verification_model->get_online_payment_verification($payment_verification_code);
        $lock = $verification_info ? $this->ci->Verification_model->lock_online_payment($verification_info->id, 0) : "";
        if (!$lock) {
            return $status;
        }

        $verification_info = $this->ci->Verification_model->get_online_payment_verification($payment_verification_code);
        $params = self::get_online_payment_params($verification_info);
        if ($params && !get_array_value($params, "completed_redirect_to")) {
            $now = time();
            $first_checked_at = get_array_value($params, "recheck_started_at") ? (int) get_array_value($params, "recheck_started_at") : $now;
            $age = $now - $first_checked_at;
            $params["recheck_started_at"] = $first_checked_at;
            $params["recheck_after"] = $now + max(600, min(43200, $age));

            //failed = not paid at the provider or doesn't match (logged), nothing to wait for
            if ($status === "failed" || $age > 30 * 86400) {
                $params["recheck_stopped"] = $status ? $status : "expired";
            }

            $this->ci->Verification_model->update_params($verification_info->id, serialize($params));
        }

        $this->ci->Verification_model->unlock_online_payment($lock);
        return $status;
    }

    public function is_online_payment($payment_verification_code = "") {
        return self::get_online_payment_params($this->ci->Verification_model->get_online_payment_verification($payment_verification_code)) ? true : false;
    }

    /**
     * Finish a payment started with create_online_payment().
     * $request_data: GET/POST data of the gateway return request (passed to the gateway, untrusted).
     * $options: "redirect" => false on webhooks (returns a result array instead of redirecting).
     */
    public function complete_online_payment($payment_verification_code = "", $request_data = array(), $options = array()) {
        $redirect = get_array_value($options, "redirect") === false ? false : true;

        $verification_info = $this->ci->Verification_model->get_online_payment_verification($payment_verification_code);
        $params = self::get_online_payment_params($verification_info);
        if (!$params) {
            if ($redirect) {
                show_404();
            }

            return array("success" => false, "status" => "not_found");
        }

        $payment = get_array_value($params, "payment");
        $gateway_data = get_array_value($params, "gateway_data");
        $gateway_data = is_array($gateway_data) ? $gateway_data : array();

        //already completed by another request (ex: the stripe webhook before the buyer returned)
        //(claimed without completed_redirect_to = the processing request died, ex: server restart: complete it now)
        if ($verification_info->deleted && get_array_value($params, "completed_redirect_to")) {
            return $this->_finish_completed_payment($verification_info, $params, $redirect);
        }

        $payment_method_info = $this->ci->Payment_methods_model->get_one_with_settings(get_array_value($payment, "payment_method_id"));
        $gateway = Payment_registry::get_gateway($payment_method_info);
        if (!$gateway) {
            return $this->_payment_failed($payment, app_lang("error_occurred"), $redirect, "Gateway not found of payment method " . get_array_value($payment, "payment_method_id"));
        }

        try {
            $result = $gateway->verify_payment($payment, $gateway_data, is_array($request_data) ? $request_data : array());
        } catch (\Exception $ex) {
            return $this->_payment_failed($payment, app_lang("error_occurred"), $redirect, "Payment verification error: " . $ex->getMessage(), "error");
        }

        $status = get_array_value($result ? $result : array(), "status");
        if ($status !== "succeeded") {
            $message = get_array_value($result ? $result : array(), "message");
            $message = $message ? clean_data(strip_tags((string) $message)) : app_lang($status === "pending" ? "online_payment_pending_message" : "online_payment_failed_message");
            return $this->_payment_failed($payment, $message, $redirect, "", $status === "pending" ? "pending" : "failed");
        }

        $transaction = array(
            "transaction_id" => (string) get_array_value($result, "transaction_id"),
            "amount" => get_array_value($result, "amount") * 1,
            "currency" => strtoupper(trim((string) get_array_value($result, "currency"))),
            "payment_method_id" => get_array_value($payment, "payment_method_id"),
            "payment_verification_code" => $payment_verification_code,
        );

        //the paid amount and currency must be the expected ones
        $expected_amount = get_array_value($payment, "amount") * 1;
        $expected_currency = get_array_value($payment, "currency");
        $paid_amount = Payment_gateway::round_amount($transaction["amount"], $expected_currency);
        $is_currency_mismatch = $transaction["currency"] && strtoupper($expected_currency) !== $transaction["currency"];
        if (!$transaction["transaction_id"] || $paid_amount + 0.000001 < $expected_amount || $is_currency_mismatch) {
            $log = "Online payment mismatch, code: $payment_verification_code, transaction: " . $transaction["transaction_id"] . ", paid: " . $transaction["amount"] . " " . $transaction["currency"] . ", expected: $expected_amount $expected_currency";
            return $this->_payment_failed($payment, app_lang("online_payment_verification_failed_message") . " " . $transaction["transaction_id"], $redirect, $log);
        }

        //only one request can process it at a time. The lock (not the soft delete) decides it: the database frees it when
        //the request dies (ex: server restart), then the webhook retry or the buyer's reload completes the payment.
        $lock = $this->ci->Verification_model->lock_online_payment($verification_info->id);
        if (!$lock) {
            //being processed right now: the webhook gets a non 2xx response and retries later
            return $this->_payment_failed($payment, app_lang("online_payment_pending_message"), $redirect, "", "processing");
        }

        //another request may have completed it while this one waited
        $verification_info = $this->ci->Verification_model->get_online_payment_verification($payment_verification_code);
        $params = self::get_online_payment_params($verification_info);
        if (!$params || get_array_value($params, "completed_redirect_to")) {
            $this->ci->Verification_model->unlock_online_payment($lock);
            if ($params) {
                return $this->_finish_completed_payment($verification_info, $params, $redirect);
            }

            return $redirect ? app_redirect(get_array_value($payment, "redirect_to")) : array("success" => true, "status" => "completed");
        }

        if ($verification_info->deleted) {
            log_message("notice", "Online payment $payment_verification_code: completing a payment whose processing was interrupted, transaction: " . $transaction["transaction_id"]);
        }

        $this->ci->Verification_model->claim_online_payment($verification_info->id);

        try {
            $redirect_to = $this->_process_payment_context($payment, $transaction, $params);
        } catch (\Throwable $ex) {
            try {
                $this->ci->Verification_model->release_online_payment($verification_info->id);
            } catch (\Throwable $release_ex) {
                //the connection is lost (ex: database restart): the claimed row is completed by the next try (claimed + not completed)
            }
            $this->ci->Verification_model->unlock_online_payment($lock);
            //error = not saved, try again (webhooks: answer non 2xx), unlike failed = the payment doesn't match
            return $this->_payment_failed($payment, app_lang("online_payment_verification_failed_message") . " " . $transaction["transaction_id"], $redirect, "Online payment processing failed: " . $ex->getMessage(), "error");
        }

        $params["completed_redirect_to"] = $redirect_to;
        $params["transaction"] = $transaction;
        $this->ci->Verification_model->update_params($verification_info->id, serialize($params));
        $this->ci->Verification_model->unlock_online_payment($lock);

        try {
            app_hooks()->do_action("app_hook_online_payment_completed", array("payment" => $payment, "transaction" => $transaction));
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        if (!$redirect) {
            return array("success" => true, "status" => "completed", "redirect_to" => $redirect_to);
        }

        $this->ci->Verification_model->delete_permanently($verification_info->id);

        $session = \Config\Services::session();
        $session->setFlashdata("success_message", app_lang("payment_success_message"));
        app_redirect($redirect_to);
    }

    private function _finish_completed_payment($verification_info, $params, $redirect) {
        $payment = get_array_value($params, "payment");
        $redirect_to = get_array_value($params, "completed_redirect_to");
        if (!$redirect) {
            if (!$redirect_to) {
                return array("success" => false, "status" => "processing", "message" => app_lang("online_payment_pending_message"));
            }

            return array("success" => true, "status" => "completed", "redirect_to" => $redirect_to);
        }

        if ($redirect_to) {
            //completed by the webhook, the buyer is back now
            $this->ci->Verification_model->delete_permanently($verification_info->id);

            $session = \Config\Services::session();
            $session->setFlashdata("success_message", app_lang("payment_success_message"));
            app_redirect($redirect_to);
        }

        //being processed by another request right now
        app_redirect(get_array_value($payment, "redirect_to"));
    }

    private function _payment_failed($payment, $message, $redirect, $log = "", $status = "failed") {
        if ($log) {
            log_message("error", $log);
        }

        if (!$redirect) {
            return array("success" => false, "status" => $status, "message" => $message);
        }

        $session = \Config\Services::session();
        $session->setFlashdata("error_message", $message);
        app_redirect(get_array_value($payment, "redirect_to"));
    }

    //returns the redirect path after the payment
    private function _process_payment_context($payment, $transaction, $params) {
        $context = get_array_value($payment, "context");
        $redirect_to = get_array_value($payment, "redirect_to");

        if ($context === "invoice") {
            $invoice_id = get_array_value($payment, "context_id");
            $invoice_info = $this->ci->Invoices_model->get_one($invoice_id);
            if (!($invoice_info && $invoice_info->id)) {
                throw new \Exception("Invoice $invoice_id not found.");
            }

            $this->_save_invoice_payment($invoice_id, $transaction, get_array_value($payment, "contact_user_id"));
            return $redirect_to;
        } else if ($context === "order") {
            //the order, its items and its payment are saved in one database transaction: a request that dies (ex: server restart)
            //leaves nothing half saved, and a retry finds the paid order/invoice by the transaction id instead of creating another one
            $created_by = get_array_value($payment, "contact_user_id");
            if (!$this->_should_create_invoice_after_payment($payment, $transaction)) {
                $order_info = $this->_get_paid_order_of_transaction($transaction);
                $order_id = $order_info ? $order_info->id : 0;
                $is_new = !$order_id;
                if ($is_new) {
                    $order_id = $this->_run_in_db_transaction(function () use ($params, $transaction) {
                        $order_id = $this->_process_non_invoice_payment($params, false);
                        if (!$order_id) {
                            throw new \Exception("Order couldn't be created.");
                        }

                        $this->_save_order_payment($order_id, $transaction);
                        return $order_id;
                    });
                }

                //released after the commit: plugins deliver their part (ex: licenses) to a saved order
                $this->_release_paid_order($order_id, $is_new || !$order_info->delivered_at, $created_by);
                return "store/order_preview/$order_id";
            }

            $invoice_payment_info = $this->_get_invoice_payment_of_transaction($transaction);
            if ($invoice_payment_info) {
                $invoice_id = $invoice_payment_info->invoice_id;
                $this->_finish_invoice_payment($invoice_id, $invoice_payment_info->id, false, $created_by);
                return "invoices/preview/$invoice_id";
            }

            $saved = $this->_run_in_db_transaction(function () use ($params, $transaction, $created_by) {
                $invoice_id = $this->_process_non_invoice_payment($params);
                if (!$invoice_id) {
                    throw new \Exception("Order couldn't be created.");
                }

                return array("invoice_id" => $invoice_id, "invoice_payment_id" => $this->_insert_invoice_payment($invoice_id, $transaction, $created_by));
            });

            $this->_finish_invoice_payment($saved["invoice_id"], $saved["invoice_payment_id"], true, $created_by);
            return "invoices/preview/" . $saved["invoice_id"];
        } else if ($context === "subscription") {
            throw new \Exception("Subscriptions are started from stripe_redirect/subscription.");
        }

        $context_config = Payment_registry::get_context($context);
        if (!$context_config) {
            throw new \Exception("Unknown payment context $context.");
        }

        $result = call_user_func(get_array_value($context_config, "on_success"), $payment, $transaction);
        if ($result === false) {
            throw new \Exception("The $context payment handler failed.");
        }

        return (is_string($result) && $result) ? $result : $redirect_to;
    }

    //saves the payment once per transaction, returns the payment id (0 when it already exists)
    private function _save_invoice_payment($invoice_id, $transaction, $created_by) {
        $existing = $this->_get_invoice_payment_of_transaction($transaction);
        if ($existing) {
            $this->_finish_invoice_payment($existing->invoice_id, $existing->id, false, $created_by); //ex: a retry after an interrupted processing
            return 0;
        }

        $invoice_payment_id = $this->_insert_invoice_payment($invoice_id, $transaction, $created_by);
        $this->_finish_invoice_payment($invoice_id, $invoice_payment_id, true, $created_by);

        return $invoice_payment_id;
    }

    private function _get_invoice_payment_of_transaction($transaction) {
        $transaction_id = get_array_value($transaction, "transaction_id");
        if (!$transaction_id) {
            return null;
        }

        $existing = $this->ci->Invoice_payments_model->get_one_where(array("transaction_id" => $transaction_id, "deleted" => 0));
        return $existing->id ? $existing : null;
    }

    private function _insert_invoice_payment($invoice_id, $transaction, $created_by) {
        $transaction_id = get_array_value($transaction, "transaction_id");

        $invoice_payment_data = array(
            "invoice_id" => $invoice_id,
            "payment_date" => get_current_utc_time(),
            "payment_method_id" => get_array_value($transaction, "payment_method_id"),
            "note" => "",
            "amount" => get_array_value($transaction, "amount"),
            "transaction_id" => $transaction_id,
            "created_at" => get_current_utc_time(),
            "created_by" => $created_by,
        );

        $invoice_payment_id = $this->ci->Invoice_payments_model->ci_save($invoice_payment_data);
        if (!$invoice_payment_id) {
            throw new \Exception("Invoice payment couldn't be saved.");
        }

        return $invoice_payment_id;
    }

    //after the payment is saved (a retry of an interrupted processing updates the status again, without notifying twice)
    private function _finish_invoice_payment($invoice_id, $invoice_payment_id, $notify, $created_by) {
        //as receiving payment for the invoice, we'll remove the 'draft' status from the invoice (by the app, not by the payer)
        Activity_log_tracker::run_as_app(function () use ($invoice_id) {
            return $this->ci->Invoices_model->update_invoice_status($invoice_id);
        });

        if ($notify) {
            log_notification("invoice_payment_confirmation", array("invoice_payment_id" => $invoice_payment_id, "invoice_id" => $invoice_id), "0");
            log_notification("invoice_online_payment_received", array("invoice_payment_id" => $invoice_payment_id, "invoice_id" => $invoice_id), $created_by);
        }
    }

    //runs the callback in one database transaction (all saved or nothing, also when the server stops in the middle)
    private function _run_in_db_transaction($callback) {
        $db = db_connect("default");
        $db->transBegin();

        try {
            $result = $callback();
            if ($db->transStatus() === false || !$db->transCommit()) {
                throw new \Exception("The payment couldn't be saved.");
            }
        } catch (\Throwable $ex) {
            try {
                $db->transRollback();
            } catch (\Throwable $rollback_ex) {
                //the connection is lost (ex: database restart): the database rolled it back already
            }

            throw $ex;
        }

        return $result;
    }

    /**
     * Whether the paid order should get an invoice in the app.
     * No, when the provider of the payment method sends the invoice (Payment_registry::is_invoice_by_provider()).
     * Plugins can change it per payment with the app_filter_create_invoice_after_payment filter.
     */
    private function _should_create_invoice_after_payment($payment, $transaction) {
        $payment_method_info = $this->ci->Payment_methods_model->get_one_with_settings(get_array_value($payment, "payment_method_id"));
        $create_invoice = !Payment_registry::is_invoice_by_provider($payment_method_info);

        try {
            $create_invoice = app_hooks()->apply_filters("app_filter_create_invoice_after_payment", $create_invoice, array(
                "payment" => $payment,
                "transaction" => $transaction,
                "payment_method_info" => $payment_method_info
            ));
        } catch (\Exception $ex) {
            log_message("error", "[ERROR] {exception}", array("exception" => $ex));
        }

        return $create_invoice ? true : false;
    }

    //the order is paid without an invoice (the provider sends the invoice), keep the payment on the order
    private function _save_order_payment($order_id, $transaction) {
        $order_info = $this->ci->Orders_model->get_one($order_id);
        if ($order_info->paid_at) {
            return false;
        }

        $order_payment_data = array(
            "payment_method_id" => get_array_value($transaction, "payment_method_id"),
            "transaction_id" => get_array_value($transaction, "transaction_id"),
            "paid_amount" => get_array_value($transaction, "amount"),
            "paid_at" => get_current_utc_time()
        );

        $saved = Activity_log_tracker::run_as_app(function () use ($order_payment_data, $order_id) {
            return $this->ci->Orders_model->ci_save($order_payment_data, $order_id);
        });
        if (!$saved) {
            throw new \Exception("Order payment couldn't be saved.");
        }

        return true;
    }

    //the order paid by this transaction (saved by an earlier, interrupted processing)
    private function _get_paid_order_of_transaction($transaction) {
        $transaction_id = get_array_value($transaction, "transaction_id");
        if (!$transaction_id) {
            return null;
        }

        $order_info = $this->ci->Orders_model->get_one_where(array(
            "transaction_id" => $transaction_id,
            "payment_method_id" => get_array_value($transaction, "payment_method_id"),
            "deleted" => 0
        ));

        return ($order_info->id && $order_info->paid_at) ? $order_info : null;
    }

    //release the paid order (once: Store_manager skips a released one), notify when it's a new release
    private function _release_paid_order($order_id, $notify, $created_by) {
        $released = Activity_log_tracker::run_as_app(function () use ($order_id) {
            return Store_manager::release_order($order_id);
        });
        if (!$released) {
            //not released now (ex: busy): the payment stays unfinished, the retry (webhook, cron re-check) releases it
            throw new \Exception("Order $order_id couldn't be released.");
        }

        if ($notify) {
            log_notification("new_order_received", array("order_id" => $order_id), $created_by);
        }
    }

    private function _get_order_verification_data($verification_code, $contact_user_id, $client_id) {
        $verification_info = $this->ci->Verification_model->get_details(array("code" => $verification_code, "type" => "invoice_payment"))->getRow();
        if (!($verification_info && $verification_info->id)) {
            return false;
        }

        $verification_data = @unserialize($verification_info->params);
        if (!is_array($verification_data) || !get_array_value($verification_data, "order_items") || get_array_value($verification_data, "client_contact_id") != $contact_user_id || get_array_value($verification_data, "client_id") != $client_id) {
            return false;
        }

        return $verification_data;
    }

    //returns the invoice id of the created order, or the order id when $create_invoice is false
    private function _process_order_payment($verification_code, $verification_data, $create_invoice = true) {

        // create order first
        $order_data = array(
            "client_id" => get_array_value($verification_data, "client_id"),
            "order_date" => get_today_date(),
            "note" => get_array_value($verification_data, "order_note"),
            "created_by" => get_array_value($verification_data, "client_contact_id"),
            "status_id" => get_setting("order_status_after_payment") ? get_setting("order_status_after_payment") : $this->ci->Order_status_model->get_first_status(),
            "tax_id" => get_array_value($verification_data, 'tax_id') ? get_array_value($verification_data, 'tax_id') : 0,
            "tax_id2" => get_array_value($verification_data, 'tax_id2') ? get_array_value($verification_data, 'tax_id2') : 0,
            "company_id" => get_default_company_id(),
            "created_by_hash" => get_array_value($verification_data, "created_by_hash"),
            "files" => get_array_value($verification_data, "files")
        );

        $order_data = array_merge($order_data, get_next_display_id("order"));

        $order_data = clean_data($order_data);

        $order_id = $this->ci->Orders_model->ci_save($order_data);
        if (!$order_id) {
            log_message("error", "Order creation failed.");
            return 0;
        }

        // save custom fields
        $custom_field_values = get_array_value($verification_data, "custom_field_values");
        if ($custom_field_values) {

            // set post value to work later with the existing function
            $this->request->setGlobal('post', $custom_field_values);
            $_POST = array_merge($_POST, $custom_field_values);

            save_custom_fields("orders", $order_id, 0, "client"); // this functionality is available for clients only
        }

        // save items to this order from the confirmed snapshot
        // the cart items were kept in the cart during the payment, move them to this order
        // (older snapshots are objects of soft deleted cart items)
        $order_items = get_array_value($verification_data, "order_items");
        $order_item_fields = array("title", "description", "quantity", "unit_type", "rate", "total", "item_id", "sort", "options", "recurring", "repeat_every", "repeat_type", "no_of_cycles", "plugin_data");
        foreach ($order_items as $order_item) {
            $order_item = (array) $order_item;
            $order_item_id = get_array_value($order_item, "id");

            $order_item_data = array("order_id" => $order_id, "deleted" => 0, "created_by" => get_array_value($verification_data, "client_contact_id"));
            foreach ($order_item_fields as $field) {
                if (array_key_exists($field, $order_item)) {
                    $order_item_data[$field] = $order_item[$field];
                }
            }

            $existing_item = $order_item_id ? $this->ci->Order_items_model->get_one($order_item_id) : null;
            if ($existing_item && $existing_item->id && !$existing_item->order_id) {
                $this->ci->Order_items_model->ci_save($order_item_data, $existing_item->id);
            } else {
                //the cart item was removed/used meanwhile, create a new item
                $order_item_data["created_by_hash"] = get_array_value($verification_data, "created_by_hash");
                $this->ci->Order_items_model->ci_save($order_item_data);
            }
        }

        // create invoice
        $invoice_id = 0;
        if ($create_invoice) {
            $invoice_info = $this->ci->Invoices_model->get_one_where(array("order_id" => $order_id, "deleted" => 0));
            if ($invoice_info->id) {
                $invoice_id = $invoice_info->id;
            } else { //create invoice
                $invoice_id = create_invoice_from_order($order_id);
            }
        }

        $this->ci->Settings_model->save_setting("user_" . get_array_value($verification_data, "client_contact_id") . "_order_payment_hash", "", "user");
        $this->_delete_verification_data($verification_code);

        return $create_invoice ? $invoice_id : $order_id;
    }

    //returns the order verification data (the confirmed cart) of a payment without invoice
    private function _get_non_invoice_payment_verification_data($payment_verification_data) {
        $verification_code = get_array_value($payment_verification_data, "verification_code");
        if (!$verification_code) {
            // verification code is required to continue
            // this is the verification code where the payment should be processed
            log_message("error", "Verification code is required to process non-invoice payment.");
            return null;
        }

        //the payment's own copy of the cart (payments started before 2026-11-05 have only the shared snapshot)
        $order_snapshot = get_array_value($payment_verification_data, "order_snapshot");
        if (is_array($order_snapshot) && get_array_value($order_snapshot, "order_items")) {
            return $order_snapshot;
        }

        $verification_data = $this->_get_order_snapshot($verification_code);
        if (!$verification_data) {
            log_message("error", "Verification code is invalid to process non-invoice payment.");
            return null;
        }

        return $verification_data;
    }

    //the confirmed cart (order items, note, custom fields...) saved by the store checkout, null when missing
    private function _get_order_snapshot($verification_code) {
        $options = array("code" => $verification_code, "type" => "invoice_payment");
        $verification_info = $this->ci->Verification_model->get_details($options)->getRow();
        if (!($verification_info && $verification_info->id)) {
            return null;
        }

        $verification_data = @unserialize($verification_info->params);
        $order_items = is_array($verification_data) ? get_array_value($verification_data, "order_items") : null;
        if (!($order_items && count($order_items))) {
            // currently we only support order payment without invoice
            return null;
        }

        return $verification_data;
    }

    //returns the invoice id of the created order (the order id when $create_invoice is false), 0 on failure
    private function _process_non_invoice_payment($payment_verification_data, $create_invoice = true) {
        $verification_data = $this->_get_non_invoice_payment_verification_data($payment_verification_data);
        if (!$verification_data) {
            return 0;
        }

        return $this->_process_order_payment(get_array_value($payment_verification_data, "verification_code"), $verification_data, $create_invoice);
    }

    private function _delete_verification_data($verification_code = "") {
        if (!$verification_code) {
            return;
        }

        $options = array("code" => $verification_code, "type" => "invoice_payment");
        $verification_info = $this->ci->Verification_model->get_details($options)->getRow();

        if ($verification_info && $verification_info->id) {
            $this->ci->Verification_model->delete_permanently($verification_info->id);
        }
    }

    /**
     * Older flow: the gateway verified the payment and the caller passes the paid amount + transaction id.
     * Used by payments started before the update and by plugins. New code should use complete_online_payment().
     */
    public function process_successful_payment($online_payment_data, $payment_verification_info, $show_success_message_anyway = false) {

        // assuming the payment is valid by the payment method
        $payment_verification_data = @unserialize($payment_verification_info->params);
        if (!is_array($payment_verification_data)) {
            log_message("error", "Invalid payment verification data.");
            exit;
        }

        $transaction_id = get_array_value($online_payment_data, "transaction_id");
        $invoice_id = get_array_value($payment_verification_data, "invoice_id");
        $created_by = get_array_value($payment_verification_data, "contact_user_id");
        $payment_amount = get_array_value($online_payment_data, "payment_amount") * 1;
        $is_invoice_payment = true;

        if (!$transaction_id) {
            log_message("error", "Transaction id is required to process the payment.");
            exit;
        }

        // check if already a payment done with this transaction
        $existing = $this->ci->Invoice_payments_model->get_one_where(array("transaction_id" => $transaction_id));

        if (!$invoice_id && !$existing->id) {
            //the order is created only when the full order total is paid
            $order_verification_data = $this->_get_non_invoice_payment_verification_data($payment_verification_data);
            if (!$order_verification_data) {
                exit;
            }

            $order_total = $this->ci->Orders_model->get_order_total_summary_from_verification_data($order_verification_data)->balance_due * 1;
            if ($payment_amount + 0.000001 < round($order_total, 2)) {
                log_message("error", "Online payment mismatch of order, transaction: $transaction_id, paid: $payment_amount, expected: $order_total");
                $session = \Config\Services::session();
                $session->setFlashdata("error_message", app_lang("online_payment_verification_failed_message") . " " . $transaction_id);
                app_redirect("store/process_order");
            }

            $invoice_id = $this->_process_non_invoice_payment($payment_verification_data);
            if (!$invoice_id) {
                exit;
            }
            $is_invoice_payment = false;
        } else if (!$invoice_id) {
            $invoice_id = $existing->invoice_id;
            $is_invoice_payment = false;
        }

        if (!$existing->id) {
            $this->_save_invoice_payment($invoice_id, array(
                "transaction_id" => $transaction_id,
                "amount" => $payment_amount,
                "payment_method_id" => get_array_value($payment_verification_data, "payment_method_id")
            ), $created_by);
        }

        // this param is required because on stripe the payment will be done by webhook
        // so if the payment is already done, don't show the success message
        if ($existing->id && !$show_success_message_anyway) {
            return;
        }

        $verification_code = get_array_value($payment_verification_data, "verification_code");
        if ($verification_code && $is_invoice_payment) {
            // this verification code is for public invoice preview and that shouldn't be deleted
            $redirect_to = "pay_invoice/index/$verification_code";
        } else {
            $redirect_to = "invoices/preview/$invoice_id";
        }

        // in this new system, there will always be a verification code
        // so, we can delete it here
        $this->ci->Verification_model->delete_permanently($payment_verification_info->id);

        $session = \Config\Services::session();
        $session->setFlashdata("success_message", app_lang("payment_success_message"));
        app_redirect($redirect_to);
    }
}
