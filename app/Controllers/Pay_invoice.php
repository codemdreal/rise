<?php

namespace App\Controllers;

use App\Libraries\Paypal;
use App\Libraries\Paytm;
use App\Libraries\Payment_processor;

class Pay_invoice extends Security_Controller {

    function __construct() {
        parent::__construct(false);
    }

    function index($verification_code = "") {
        if (!get_setting("client_can_pay_invoice_without_login")) {
            app_redirect("forbidden");
        }

        if (!$verification_code) {
            show_404();
        }

        // verification code should be 10 characters
        if (strlen($verification_code) !== 10) {
            show_404();
        }

        $options = array("code" => $verification_code, "type" => "invoice_payment");
        $verification_info = $this->Verification_model->get_details($options)->getRow();
        if (!($verification_info && $verification_info->id)) {
            show_404();
        }

        $invoice_data = unserialize($verification_info->params);

        $invoice_id = get_array_value($invoice_data, "invoice_id");
        $client_id = get_array_value($invoice_data, "client_id");
        $contact_id = get_array_value($invoice_data, "contact_id");

        $this->_log("invoice_id:$invoice_id, client_id:$client_id, contact_id:$contact_id");

        if ($invoice_id && is_numeric($invoice_id) && $client_id && is_numeric($client_id) && $contact_id && is_numeric($contact_id)) {
            $view_data = get_invoice_making_data($invoice_id);
            $view_data['payment_methods'] = $this->Payment_methods_model->get_available_online_payment_methods(array("for_invoice" => true));

            //check access of this invoice
            $this->_check_access_of_invoice($view_data);

            $view_data['invoice_preview'] = prepare_invoice_pdf($view_data, "html");

            $view_data['invoice_id'] = $invoice_id;

            $paytm = new Paytm();
            $view_data['paytm_url'] = $paytm->get_paytm_url();

            $view_data['contact_id'] = $contact_id;
            $view_data['verification_code'] = clean_data($verification_code);

            return $this->template->view("invoices/public_invoice_preview", $view_data);
        } else {
            show_404();
        }
    }

    private function _check_access_of_invoice($view_data) {
        if (count($view_data) && !get_array_value($view_data, "client_info")->disable_online_payment) {
            return true;
        } else {
            app_redirect("forbidden");
        }
    }

    private function _log($text = "") {
        if ($text && get_setting("enable_public_pay_invoice_logging")) {
            error_log(date('[Y-m-d H:i e] ') . $text . PHP_EOL, 3, "public_pay_invoice_logs.txt");
        }
    }

    function init_online_payment() {

        $login_user_id = isset($this->login_user->id) ? $this->login_user->id : 0;

        if ($login_user_id && $this->login_user->user_type !== "client" && $this->request->getPost("invoice_id") && $this->request->getPost("verification_code")) {
            // a team member opened the public pay link (ex: from the Public Pay URL button), pay as the public link's contact
            $login_user_id = 0;
        }

        if ($login_user_id) {
            // logged in user, should be client
            $this->access_only_clients();
        }

        if (!$login_user_id && !get_setting("client_can_pay_invoice_without_login")) {
            // not logged in user, the setting should be enabled
            app_redirect("forbidden");
        }

        $Payment_processor = new Payment_processor($this);
        try {
            //returns checkout_url (redirect) or checkout_form (a form to post to the gateway, ex: paytm)
            $result = $Payment_processor->start_online_payment_from_request($login_user_id);
            if (get_array_value($result, "success")) {
                unset($result["payment_verification_code"]);
                echo json_encode($result);
            } else {
                echo json_encode(array('success' => false, 'message' => get_array_value($result, "message") ? get_array_value($result, "message") : app_lang('error_occurred')));
            }
        } catch (\Exception $ex) {
            log_message("error", "Online payment: " . $ex->getMessage());
            echo json_encode(array("success" => false, "message" => app_lang('error_occurred')));
        }
    }
}

/* End of file Pay_invoice.php */
/* Location: ./app/controllers/Pay_invoice.php */