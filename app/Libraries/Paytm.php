<?php

namespace App\Libraries;

class Paytm {

    private $paytm_url = "";
    private $paytm_secret_key = "";

    public function __construct() {
        //get credentials
        $Payment_methods_model = model("App\Models\Payment_methods_model");
        $paytm_config = $Payment_methods_model->get_oneline_payment_method("paytm");
        $this->paytm_secret_key = $paytm_config->secret_key;

        if ($paytm_config->paytm_testing_environment == "1") {
            $this->paytm_url = "https://securegw-stage.paytm.in/theia/processTransaction";
        } else {
            $this->paytm_url = "https://securegw.paytm.in/theia/processTransaction";
        }

        /*
          File from https://github.com/Paytm-Payments/Paytm_Web_Sample_Kit_PHP
          There has global variables used in this file to initiate refund operation.
          Since the refund facilities not available in this app, we don't need that.
          But to implement those, we've to modify this library file, otherwise there will be error.
         */
        require_once(APPPATH . "ThirdParty/Paytm/encdec_paytm.php");
    }

    public function get_paytm_url() {
        return $this->paytm_url;
    }

    //checksum hash of the form fields made on the server (Payment_gateways\Paytm_gateway)
    public function get_checksum_hash($values_array = array()) {
        if (!($values_array && $this->paytm_secret_key)) {
            return false;
        }

        return getChecksumFromArray($values_array, $this->paytm_secret_key);
    }

    /**
     * @deprecated the amount and the verification data came from the browser, so anyone could pay less or pay for another invoice.
     * Use Payment_processor::create_online_payment() which builds and signs the Paytm form on the server.
     */
    public function get_paytm_checksum_hash($values_array = array(), $verification_data_params = "") {
        log_message("error", "Paytm::get_paytm_checksum_hash() is removed for security reasons. Use Payment_processor::create_online_payment().");
        return false;
    }

    //verify the checksum hash after transaction
    public function is_valid_checksum_hash($post_data) {
        if (!(is_array($post_data) && count($post_data) && $this->paytm_secret_key)) {
            return false;
        }

        $paytm_checksum = isset($post_data["CHECKSUMHASH"]) ? $post_data["CHECKSUMHASH"] : "";
        if (!(is_string($paytm_checksum) && $paytm_checksum)) {
            return false;
        }

        //same as verifychecksum_e() of the paytm library, but with a timing safe and strict comparison
        foreach ($post_data as $value) {
            if (!is_scalar($value)) {
                return false;
            }
        }

        $array_list = removeCheckSumParam($post_data);
        ksort($array_list);
        $paytm_hash = decrypt_e($paytm_checksum, $this->paytm_secret_key);
        if (!(is_string($paytm_hash) && strlen($paytm_hash) > 4)) {
            return false;
        }

        $salt = substr($paytm_hash, -4);
        $website_hash = hash("sha256", getArray2StrForVerify($array_list) . "|" . $salt) . $salt;

        return hash_equals($website_hash, $paytm_hash);
    }
}
