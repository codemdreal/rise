<?php

namespace RiseRestApi\Libraries;

/** API error carrying an HTTP status code. */
class ApiException extends \Exception {

    public $status;

    public function __construct($status, $message) {
        parent::__construct($message);
        $this->status = (int) $status;
    }
}
