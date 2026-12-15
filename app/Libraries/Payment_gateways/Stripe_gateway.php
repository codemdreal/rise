<?php

namespace App\Libraries\Payment_gateways;

use App\Libraries\Stripe;

class Stripe_gateway extends Payment_gateway {

    public function supports_subscription() {
        return true;
    }

    public function create_checkout($payment) {
        $code = get_array_value($payment, "payment_verification_code");
        $is_subscription = get_array_value($payment, "context") === "subscription";

        $checkout_data = array(
            "subscription_id" => $is_subscription ? get_array_value($payment, "context_id") : 0,
            "currency" => get_array_value($payment, "currency"),
            "payment_amount" => get_array_value($payment, "amount"),
            "product_description" => get_array_value($payment, "description"),
            "product_name" => get_array_value($payment, "title"),
            "contact_user_id" => get_array_value($payment, "contact_user_id"),
            "client_id" => get_array_value($payment, "client_id"),
            "cancel_url" => get_array_value($payment, "cancel_url"),
            "success_url" => $is_subscription ? get_uri("stripe_redirect/subscription/$code") : get_uri("stripe_redirect/index/$code"),
        );

        //goes to the payment intent metadata, the webhook finds the payment with payment_verification_code
        $metadata = get_array_value($payment, "legacy_data");
        $metadata = is_array($metadata) ? $metadata : array();
        $metadata["payment_verification_code"] = $code;
        $metadata["payment_context"] = get_array_value($payment, "context");

        $Stripe = new Stripe();
        $checkout_url = $Stripe->get_stripe_checkout_session($checkout_data, $metadata);
        if (!$checkout_url) {
            return false;
        }

        $gateway_data = array();
        if ($is_subscription) {
            $gateway_data["setup_intent"] = get_array_value($metadata, "setup_intent");
        } else {
            $gateway_data["session_id"] = get_array_value($metadata, "session_id");
        }

        return array("checkout_url" => $checkout_url, "gateway_data" => $gateway_data);
    }

    public function verify_payment($payment, $gateway_data = array(), $request_data = array()) {
        $session_id = get_array_value($gateway_data, "session_id");
        if (!$session_id) {
            return array("status" => "failed");
        }

        $Stripe = new Stripe();
        $session = $Stripe->retrieve_session($session_id);
        if (!($session && $session->payment_intent)) {
            return array("status" => "pending");
        }

        $payment_intent = $Stripe->retrieve_payment_intent($session->payment_intent);
        if (!($payment_intent && $payment_intent->status == "succeeded")) {
            return array("status" => ($payment_intent && $payment_intent->status == "canceled") ? "failed" : "pending");
        }

        $currency = strtoupper($payment_intent->currency);
        $amount_received = isset($payment_intent->amount_received) && $payment_intent->amount_received ? $payment_intent->amount_received : $payment_intent->amount;

        return array(
            "status" => "succeeded",
            "transaction_id" => $payment_intent->id,
            "amount" => self::from_minor_units($amount_received, $currency),
            "currency" => $currency
        );
    }
}
