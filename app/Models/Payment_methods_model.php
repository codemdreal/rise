<?php

namespace App\Models;

class Payment_methods_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'payment_methods';
        parent::__construct($this->table);
    }

    //define different types of payment gateway settings
    function get_settings($type = "") {

        $settings = array(
            "stripe" => array(
                array("name" => "pay_button_text", "text" => app_lang("pay_button_text"), "type" => "text", "default" => "Stripe"),
                array("name" => "secret_key", "text" => "Secret Key", "type" => "secret", "required" => true, "default" => ""),
                array("name" => "publishable_key", "text" => "Publishable Key", "type" => "text", "default" => ""),
                array("name" => "enable_stripe_ideal_payment", "text" => "Enable iDEAL Payment", "type" => "boolean", "default" => "0"),
                array("name" => "webhook_listener_link", "text" => app_lang("webhook_listener_link"), "type" => "regenerative_key_url", "initial_url" => get_uri("webhooks_listener/stripe_payment")),
            ),
            "client_wallet" => array(
                array("name" => "enable_client_wallet", "text" => app_lang("enable_client_wallet"), "type" => "boolean", "default" => "0"),
                array("name" => "auto_balance_invoice_payments", "text" => app_lang("auto_balance_invoice_payments"), "type" => "boolean", "default" => "0"),
            ),
            "paypal_payments_standard" => array(
                array("name" => "pay_button_text", "text" => app_lang("pay_button_text"), "type" => "text", "default" => "PayPal Standard"),
                array("name" => "client_id", "text" => app_lang("google_client_id"), "type" => "text", "default" => ""),
                array("name" => "client_secret", "text" => app_lang("google_client_secret"), "type" => "secret", "required" => true, "default" => ""),
                array("name" => "paypal_live", "text" => "Paypal Live", "type" => "boolean", "default" => "0")
            ),
            "paytm" => array(
                array("name" => "pay_button_text", "text" => app_lang("pay_button_text"), "type" => "text", "default" => "Paytm"),
                array("name" => "paytm_testing_environment", "text" => app_lang("testing_environment"), "type" => "boolean", "default" => "0"),
                array("name" => "merchant_id", "text" => "Merchant ID", "type" => "text", "default" => ""),
                array("name" => "secret_key", "text" => "Secret Key", "type" => "secret", "required" => true, "default" => ""),
                array("name" => "merchant_website", "text" => "Merchant Website", "type" => "text", "default" => ""),
                array("name" => "industry_type", "text" => "Industry Type", "type" => "text", "default" => ""),
            ),
        );

        $settings = app_hooks()->apply_filters('app_filter_payment_method_settings', $settings);

        if ($type && get_array_value($settings, $type)) {
            return get_array_value($settings, $type);
        } else {
            return array();
        }
    }

    function get_one_with_settings($id = 0) {
        $info = $this->get_one($id);
        return $this->_merge_online_settings_with_default($info);
    }

    function get_one_with_settings_by_type($type = "") {
        $info = $this->get_one_where(array("deleted" => 0, "type" => $type));
        return $this->_merge_online_settings_with_default($info);
    }

    function get_oneline_payment_method($type) {
        $info = $this->get_one_where(array("deleted" => 0, "type" => $type, "online_payable" => 1));
        return $this->_merge_online_settings_with_default($info);
    }

    private function _merge_online_settings_with_default($info) {
        $settings = $this->get_settings($info->type);
        $settings_data = $info->settings ? @unserialize($info->settings) : array();

        if (!is_array($settings_data)) {
            $settings_data = array();
        }

        if (is_array($settings)) {
            foreach ($settings as $setting) {
                $setting_name = is_array($setting) ? get_array_value($setting, "name") : "";
                $info->$setting_name = get_array_value($settings_data, $setting_name);
                if (get_array_value($setting, "type") === "secret") {
                    //saved encrypted (older plain values are returned as they are)
                    $info->$setting_name = decrypt_secret_value($info->$setting_name);
                }
                $is_boolean = get_array_value($setting, "type") === "boolean";
                //a saved boolean "0" is a real value (otherwise a default "1" can never be turned off)
                if (($is_boolean && !array_key_exists($setting_name, $settings_data)) || (!$is_boolean && !$info->$setting_name)) {
                    $info->$setting_name = get_array_value($setting, "default");
                }
            }
        }

        return $info;
    }

    function get_details($options = array()) {
        $payment_methods_table = $this->db->prefixTable('payment_methods');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where = " AND $payment_methods_table.id=$id";
        }

        $online_payable = $this->_get_clean_value($options, "online_payable");
        if ($online_payable) {
            $where .= " AND $payment_methods_table.online_payable=$online_payable";
        }

        $available_on_invoice = $this->_get_clean_value($options, "available_on_invoice");
        if ($available_on_invoice) {
            $where .= " AND $payment_methods_table.available_on_invoice=$available_on_invoice";
        }

        $sql = "SELECT $payment_methods_table.*
        FROM $payment_methods_table
        WHERE $payment_methods_table.deleted=0 $where
        ORDER BY $payment_methods_table.sort ASC";
        return $this->db->query($sql);
    }

    function delete($id = 0, $undo = false) {

        $exists = $this->get_one_where(array("id" => $id));
        if ($exists->online_payable == 1) {
            //online payable types can't be deleted
            return false;
        } else {
            return parent::delete($id, $undo);
        }
    }

    //options: for_invoice = true to skip the methods whose provider sends the invoice (they can't pay the app invoices)
    function get_available_online_payment_methods($options = array()) {

        $settings = $this->get_details(array("online_payable" => 1, "available_on_invoice" => 1))->getResult();
        $for_invoice = get_array_value($options, "for_invoice");

        $final_settings = array();
        foreach ($settings as $setting) {
            $setting = $this->_merge_online_settings_with_default($setting);
            $setting->invoice_by_provider = \App\Libraries\Payment_registry::is_invoice_by_provider($setting) ? 1 : 0;
            if ($for_invoice && $setting->invoice_by_provider) {
                continue;
            }

            $final_settings[] = (array) $setting;
        }
        return $final_settings;
    }

    function get_payment_methods_dropdown($is_add_payment_modal = false, $selected_payment_method = 0) {
        $options = array("deleted" => 0);
        $payment_methods_dropdown = array(array("id" => "", "text" => "- " . app_lang("payment_method") . " -"));
        if ($is_add_payment_modal) {
            // which payment method has been added manually
            $options["online_payable"] = 0;
            $payment_methods_dropdown = array();
        }

        $payment_methods = $this->get_all_where($options)->getResult();

        foreach ($payment_methods as $payment_method) {
            $is_selected = false;
            if ($payment_method->id == $selected_payment_method) {
                $is_selected = true;
            }

            if ($payment_method->type === "client_wallet") {

                // check the client_wallet settings 
                $client_wallet_payment_method_info = $this->get_one_with_settings_by_type("client_wallet");
                if (!($client_wallet_payment_method_info && $client_wallet_payment_method_info->enable_client_wallet)) {
                    continue;
                }
            }

            $payment_methods_dropdown[] = array("id" => $payment_method->id, "text" => $payment_method->title, "isSelected" => $is_selected);
        }

        return json_encode($payment_methods_dropdown);
    }
}
