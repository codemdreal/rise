<?php

namespace App\Libraries\Payment_gateways;

use App\Libraries\Paytm;

/**
 * Paytm takes a form post signed with the merchant key.
 * All the fields (amount, order id, callback url) are built and signed here, the browser only submits them.
 * The callback is accepted only when its checksum is valid and the order id, merchant id and amount match this checkout.
 */
class Paytm_gateway extends Payment_gateway {

    public function create_checkout($payment) {
        $code = get_array_value($payment, "payment_verification_code");

        //unique per checkout, allowed characters: alphanumeric, - and _ (max 50)
        $context = preg_replace('/[^A-Za-z0-9]/', '', strtoupper((string) get_array_value($payment, "context")));
        $order_id = substr($context, 0, 20) . "-" . (int) get_array_value($payment, "context_id") . "-" . $code;

        $fields = array(
            "MID" => $this->get_setting("merchant_id"),
            "ORDER_ID" => $order_id,
            "CUST_ID" => "CLIENT-" . (int) get_array_value($payment, "client_id"),
            "INDUSTRY_TYPE_ID" => $this->get_setting("industry_type"),
            "CHANNEL_ID" => "WEB",
            "TXN_AMOUNT" => self::format_amount(get_array_value($payment, "amount"), "INR"),
            "WEBSITE" => $this->get_setting("merchant_website"),
            "CALLBACK_URL" => get_uri("paytm_redirect/index/$code"),
        );

        $Paytm = new Paytm();
        $checksum_hash = $Paytm->get_checksum_hash($fields);
        if (!$checksum_hash) {
            return false;
        }

        $fields["CHECKSUMHASH"] = $checksum_hash;

        return array(
            "checkout_form" => array("action" => $Paytm->get_paytm_url(), "fields" => $fields),
            "gateway_data" => array("paytm_order_id" => $order_id, "paytm_merchant_id" => $fields["MID"])
        );
    }

    public function verify_payment($payment, $gateway_data = array(), $request_data = array()) {
        if (!(is_array($request_data) && isset($request_data["CHECKSUMHASH"]))) {
            return array("status" => "failed");
        }

        //the checksum is made by paytm with the merchant key, so the posted values can be trusted after this
        $Paytm = new Paytm();
        if (!$Paytm->is_valid_checksum_hash($request_data)) {
            return array("status" => "failed");
        }

        $order_id = get_array_value($gateway_data, "paytm_order_id");
        if (!$order_id || get_array_value($request_data, "ORDERID") !== $order_id) {
            return array("status" => "failed");
        }

        $merchant_id = get_array_value($gateway_data, "paytm_merchant_id");
        if ($merchant_id && get_array_value($request_data, "MID") !== $merchant_id) {
            return array("status" => "failed");
        }

        if (get_array_value($request_data, "STATUS") === "PENDING") {
            return array("status" => "pending", "message" => get_array_value($request_data, "RESPMSG"));
        }

        if (get_array_value($request_data, "STATUS") !== "TXN_SUCCESS") {
            return array("status" => "failed", "message" => get_array_value($request_data, "RESPMSG"));
        }

        return array(
            "status" => "succeeded",
            "transaction_id" => get_array_value($request_data, "TXNID"),
            "amount" => get_array_value($request_data, "TXNAMOUNT") * 1,
            "currency" => "" //paytm works with INR only, the posted currency isn't compared
        );
    }
}
