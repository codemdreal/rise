<?php

namespace App\Controllers;

use App\Libraries\ReCAPTCHA;
use App\Libraries\Request_limiter;
use App\Libraries\Store_manager;

class Signin extends App_Controller {

    private $signin_validation_errors;

    function __construct() {
        parent::__construct();
        $this->signin_validation_errors = array();
        helper('email');
    }

    function index() {
        if ($this->Users_model->login_user_id()) {
            app_redirect('dashboard/view');
        } else {

            $view_data["redirect"] = "";
            if (isset($_REQUEST["redirect"])) {
                $view_data["redirect"] = get_escaped_value($_REQUEST["redirect"]);
            }

            $this->validate_submitted_data(array(
                "redirect" => "valid_url_strict"
            ), false, false);

            return $this->template->view('signin/index', $view_data);
        }
    }

    // check authentication
    function authenticate() {
        $validation = $this->validate_submitted_data(array(
            "email" => "required|valid_email",
            "password" => "required"
        ), true);

        $email = $this->request->getPost("email");
        $password = $this->request->getPost("password");
        if (!$email) {
            //loaded the page directly
            app_redirect('signin');
        }

        if (is_array($validation)) {
            //has validation errors
            $this->signin_validation_errors = $validation;
        }

        $ReCAPTCHA = new ReCAPTCHA();
        $response = $ReCAPTCHA->validate_recaptcha(false);

        if ($response !== true) {
            array_push($this->signin_validation_errors, $response);
        }

        //don't check password if there is any error
        if ($this->signin_validation_errors) {
            $this->session->setFlashdata("signin_validation_errors", $this->signin_validation_errors);
            app_redirect('signin');
        }

        //brute force protection: too many failed attempts block the email/IP for a while (the password isn't checked then)
        $ip_address = Request_limiter::get_ip_address();
        if (Request_limiter::is_blocked("signin", "email", $email, 10) || Request_limiter::is_blocked("signin", "ip", $ip_address, 30)) {
            array_push($this->signin_validation_errors, Request_limiter::get_blocked_message());
            $this->session->setFlashdata("signin_validation_errors", $this->signin_validation_errors);
            app_redirect('signin');
        }

        if (!$this->Users_model->authenticate($email, $password)) {
            //authentication failed
            Request_limiter::hit("signin", "email", $email);
            Request_limiter::hit("signin", "ip", $ip_address);

            array_push($this->signin_validation_errors, app_lang("authentication_failed"));
            $this->session->setFlashdata("signin_validation_errors", $this->signin_validation_errors);
            app_redirect('signin');
        }

        Request_limiter::reset("signin", "email", $email);

        //authentication success
        //items added to the store cart as a visitor stay in the cart of this account
        $login_user_id = $this->Users_model->login_user_id();
        $has_guest_cart_items = Store_manager::claim_guest_cart_items($login_user_id, Store_manager::get_cart_cookie_hash());

        $redirect = $this->request->getPost("redirect");
        if ($redirect && $this->_is_safe_redirect_url($redirect)) {
            return redirect()->to($redirect);
        } else if ($has_guest_cart_items && $this->_can_continue_shopping($login_user_id)) {
            app_redirect('store'); //continue shopping
        } else {
            app_redirect('dashboard/view');
        }
    }

    //clients who can open the store go back to it after signing in with items in the cart
    private function _can_continue_shopping($user_id) {
        if (!(get_setting("module_order") && get_setting("client_can_access_store"))) {
            return false;
        }

        $user_info = $this->Users_model->get_one($user_id);
        return $user_info && $user_info->user_type === "client" && can_client_access($user_info->client_permissions, "store", false);
    }

    //allow redirecting only to an absolute http(s) url of this site
    private function _is_safe_redirect_url($redirect) {
        if (!is_string($redirect) || preg_match('/[\\\\\s\x00-\x1f\x7f]/', $redirect)) {
            return false; //backslashes, whitespaces and control characters are interpreted differently by browsers
        }

        $parsed_redirect = parse_url($redirect);
        if (!is_array($parsed_redirect)) {
            return false;
        }

        $scheme = strtolower(get_array_value($parsed_redirect, "scheme") ?? "");
        if (!in_array($scheme, array("http", "https")) || isset($parsed_redirect["user"]) || isset($parsed_redirect["pass"])) {
            return false;
        }

        $redirect_host = get_array_value($parsed_redirect, "host");
        if (!$redirect_host) {
            return false;
        }

        $allowed_host = parse_url(base_url(), PHP_URL_HOST);
        return $allowed_host && strtolower($allowed_host) === strtolower($redirect_host);
    }

    function sign_out() {
        $this->Users_model->sign_out();
    }

    //send an email to users mail with reset password link
    function send_reset_password_mail() {
        $this->validate_submitted_data(array(
            "email" => "required|valid_email|max_length[100]"
        ));

        //if reCaptcha is enabled, check the validation
        $ReCAPTCHA = new ReCAPTCHA();
        $ReCAPTCHA->validate_recaptcha();

        $email = $this->request->getPost("email");

        //limit the reset emails (mail flooding of an account, mail server abuse)
        if (!Request_limiter::hit_and_check("reset_password_mail", "ip", Request_limiter::get_ip_address(), 10) || !Request_limiter::hit_and_check("reset_password_mail", "email", $email, 3)) {
            echo json_encode(array("success" => false, 'message' => Request_limiter::get_blocked_message()));
            return false;
        }

        $email_exists = $this->Users_model->is_email_exists($email);

        //send reset password email if found account with this email
        if ($email_exists) {
            $user = $this->Users_model->get_one_where_bound(array("email" => $email, "deleted" => 0, "status" => "active"));

            if ($user && (($user->user_type == "staff") || ($user->user_type == "client" && get_setting("disable_client_login") != "1"))) {
                $email_template = $this->Email_templates_model->get_final_template("reset_password", true);

                $user_language = $user->language;
                $parser_data["ACCOUNT_HOLDER_NAME"] =  clean_data($user->first_name . " " . $user->last_name);

                $parser_data["SIGNATURE"] = get_array_value($email_template, "signature_$user_language") ? get_array_value($email_template, "signature_$user_language") : get_array_value($email_template, "signature_default");
                $parser_data["LOGO_URL"] = get_logo_url();
                $parser_data["SITE_URL"] = get_uri();
                $parser_data["RECIPIENTS_EMAIL_ADDRESS"] = $user->email;
                $code = make_random_string(40, true);

                $verification_data = array(
                    "type" => "reset_password",
                    "code" => $code,
                    "params" => json_encode(array(
                        "email" => $user->email,
                        "expire_time" => time() + (30 * 60) //Expire after 30 minutes
                    ))
                );

                $this->Verification_model->ci_save($verification_data);
                $parser_data['RESET_PASSWORD_URL'] = get_uri("signin/new_password/" . $code);

                $message = get_array_value($email_template, "message_$user_language") ? get_array_value($email_template, "message_$user_language") : get_array_value($email_template, "message_default");
                $subject = get_array_value($email_template, "subject_$user_language") ? get_array_value($email_template, "subject_$user_language") : get_array_value($email_template, "subject_default");

                $message = $this->parser->setData($parser_data)->renderString($message);
                $subject = $this->parser->setData($parser_data)->renderString($subject);

                if (send_app_mail($email, $subject, $message, array("email_log" => array("context" => "reset_password", "template_name" => "reset_password", "hide_message" => true)))) {
                    echo json_encode(array('success' => true, 'message' => app_lang("reset_info_send")));
                } else {
                    echo json_encode(array('success' => false, 'message' => app_lang('error_occurred')));
                }
            } else {
                echo json_encode(array("success" => true, 'message' => app_lang("reset_info_send")));
            }
        } else {
            echo json_encode(array("success" => true, 'message' => app_lang("reset_info_send")));
            return false;
        }
    }

    //show forgot password recovery form
    function request_reset_password() {
        $view_data["form_type"] = "request_reset_password";
        return $this->template->view('signin/index', $view_data);
    }

    //when user clicks to reset password link from his/her email, redirect to this url
    function new_password($key) {

        if (!is_string($key) || strlen($key) !== 40) {
            show_404();
        }

        $valid_key = $this->is_valid_reset_password_key($key);

        if ($valid_key) {
            $email = get_array_value($valid_key, "email");

            if ($this->Users_model->is_email_exists($email)) {
                $view_data["key"] = clean_data($key);
                $view_data["form_type"] = "new_password";
                return $this->template->view('signin/index', $view_data);
            }
        }

        //else show error
        $view_data["heading"] = "Invalid Request";
        $view_data["message"] = "The key has expaired or something went wrong!";
        return $this->template->view("errors/html/error_general", $view_data);
    }

    //finally reset the old password and save the new password
    function do_reset_password() {
        $this->validate_submitted_data(array(
            "key" => "required",
            "password" => "required|min_length[6]"
        ));

        $key = $this->request->getPost("key");
        if (strlen($key) !== 40) {
            show_404();
        }

        $ReCAPTCHA = new ReCAPTCHA();
        $ReCAPTCHA->validate_recaptcha();

        $password = $this->request->getPost("password");
        $valid_key = $this->is_valid_reset_password_key($key);

        if ($valid_key) {
            $email = get_array_value($valid_key, "email");
            $this->Users_model->update_password($email, password_hash($password, PASSWORD_DEFAULT));

            //user can't reset password two times with the same code
            $verification_id = get_array_value($valid_key, "verification_id");
            $this->Verification_model->delete_permanently($verification_id);

            //the other reset links sent to this email are no longer valid
            $this->Verification_model->delete_reset_password_codes_of_email($email);

            echo json_encode(array("success" => true, 'message' => app_lang("password_reset_successfully") . " " . anchor("signin", app_lang("signin"), array("class" => "text-white strong"))));
            return true;
        }

        echo json_encode(array("success" => false, 'message' => app_lang("error_occurred")));
    }

    //check valid key
    private function is_valid_reset_password_key($verification_code = "") {

        if ($verification_code && preg_match('/^[A-Za-z0-9]+$/', $verification_code)) {
            $options = array("code" => $verification_code, "type" => "reset_password");
            $verification_info = $this->Verification_model->get_details($options)->getRow();

            if ($verification_info && $verification_info->id) {
                $reset_password_info = json_decode($verification_info->params, true);
                if (!is_array($reset_password_info)) {
                    return false;
                }

                $email = get_array_value($reset_password_info, "email");
                $expire_time = get_array_value($reset_password_info, "expire_time");

                if ($email && filter_var($email, FILTER_VALIDATE_EMAIL) && $expire_time && $expire_time > time()) {
                    return array("email" => $email, "verification_id" => $verification_info->id);
                }
            }
        }
    }
}
