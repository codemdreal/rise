<?php

namespace App\Libraries\Payment_gateways;

/**
 * A checkout error the buyer can fix (ex: a wrong quantity). Its message is shown to the buyer.
 * Other exceptions of a gateway (setup, provider errors) are only logged and the buyer sees a generic error.
 */
class Payment_buyer_exception extends \Exception {

}
