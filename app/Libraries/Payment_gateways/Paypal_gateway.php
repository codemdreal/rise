<?php

namespace App\Libraries\Payment_gateways;

use App\Libraries\Paypal;

class Paypal_gateway extends Payment_gateway {

    public function create_checkout($payment) {
        $code = get_array_value($payment, "payment_verification_code");

        $checkout_data = array(
            "currency" => get_array_value($payment, "currency"),
            "payment_amount" => get_array_value($payment, "amount"),
            "product_name" => get_array_value($payment, "title"),
            "product_description" => get_array_value($payment, "description"),
            "cancel_url" => get_array_value($payment, "cancel_url"),
            "success_url" => get_uri("paypal_redirect/index/$code"),
        );

        $gateway_data = array();
        $Paypal = new Paypal();
        $checkout_url = $Paypal->get_paypal_checkout_url($checkout_data, $gateway_data);
        if (!($checkout_url && get_array_value($gateway_data, "paypal_payment_id"))) {
            return false;
        }

        return array("checkout_url" => $checkout_url, "gateway_data" => $gateway_data);
    }

    public function verify_payment($payment, $gateway_data = array(), $request_data = array()) {
        $paypal_payment_id = get_array_value($gateway_data, "paypal_payment_id");

        //the buyer can return with any paypal payment, accept only the one created for this checkout
        if (!$paypal_payment_id || get_array_value($request_data, "paymentId") !== $paypal_payment_id) {
            return array("status" => "failed");
        }

        $Paypal = new Paypal();
        $checkout_info = $Paypal->is_valid_ipn($request_data);
        if (!$checkout_info) {
            return array("status" => "failed");
        }

        $transaction = get_array_value($checkout_info->transactions, 0);
        if (!($transaction && isset($transaction->amount->total))) {
            return array("status" => "failed");
        }

        return array(
            "status" => "succeeded",
            "transaction_id" => $checkout_info->id,
            "amount" => $transaction->amount->total * 1,
            "currency" => strtoupper($transaction->amount->currency)
        );
    }
}
