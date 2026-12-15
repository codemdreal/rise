<?php

namespace App\Controllers;

use App\Libraries\Client;

class Account extends Security_Controller {

    private $user_id;

    function __construct() {
        parent::__construct();
        $this->user_id = $this->login_user->id;

        //this is only for client account for now
        if ($this->login_user->user_type != "client") {
            app_redirect("forbidden");
        }
    }


    public function index() {
        app_redirect("account/my_profile");
    }

    private function _account_tab_view($tab) {
        $client = new Client($this);
        $view_data = $client->get_client_profile_view_data($this->user_id, $tab);
        if ($view_data) {
            return $this->template->render("clients/contacts/view", $view_data);
        }
    }

    function my_profile() {
        return $this->_account_tab_view("general");
    }

    function account_settings() {
        return $this->_account_tab_view("account");
    }

    function my_preferences() {
        return $this->_account_tab_view("my_preferences");
    }

    function left_menu() {
        if (get_setting("disable_editing_left_menu_by_clients") == "1") {
            app_redirect("forbidden");
        }
        return $this->_account_tab_view("left_menu");
    }
}

/* End of file Account.php */
/* Location: ./app/Controllers/Account.php */