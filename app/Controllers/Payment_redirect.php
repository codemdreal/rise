<?php

namespace App\Controllers;

use App\Libraries\Payment_processor;

//the return url of the online payments (Payment_processor::create_online_payment)
//gateways added by plugins send the buyer here: payment_redirect/index/<payment verification code> (GET or POST)
//don't extend this controller from Security_Controller, the gateway calls it and the payment is verified with the gateway

class Payment_redirect extends App_Controller {

    function index($payment_verification_code = "") {
        $Payment_processor = new Payment_processor($this);
        if (!$Payment_processor->is_online_payment($payment_verification_code)) {
            show_404();
        }

        $request_data = array_merge((array) $this->request->getGet(), (array) $this->request->getPost());
        return $Payment_processor->complete_online_payment($payment_verification_code, $request_data);
    }
}

/* End of file Payment_redirect.php */
/* Location: ./app/Controllers/Payment_redirect.php */
