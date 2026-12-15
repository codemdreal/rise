<?php

namespace App\Controllers;

use App\Libraries\Social_links;
use App\Libraries\Imap;
use App\Libraries\Stripe;
use App\Libraries\Dropdown_list;
use App\Libraries\Store_manager;

class Settings extends Security_Controller {

    function __construct() {
        parent::__construct();
        $this->access_only_admin_or_settings_admin();
    }

    function index() {
        app_redirect('settings/general');
    }

    function general() {
        return $this->template->rander("settings/general");
    }

    function save_general_settings() {
        $settings = array("site_logo", "favicon", "show_background_image_in_signin_page", "show_logo_in_signin_page", "show_topmenu_in_signin_page", "app_title", "accepted_file_formats", "landing_page", "item_purchase_code", "default_theme_color");
        $has_php_file_format = false;

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if ($setting == "landing_page" || $setting == "show_logo_in_signin_page" || $setting == "show_background_image_in_signin_page" || $setting == "show_topmenu_in_signin_page") {
                $value = $this->_clean_setting_value($setting, $value);
                $this->Settings_model->save_setting($setting, $value); //can be saved as blank also
            } else if ($value || $value === "0") {
                if ($setting === "site_logo") {
                    $value = get_valid_image_data_uri(str_replace("~", ":", $value));
                    if (!$value) {
                        continue;
                    }

                    $value = serialize(move_temp_file("site-logo.png", get_setting("system_file_path"), "", $value));

                    //delete old file
                    delete_app_files(get_setting("system_file_path"), get_system_files_setting_value("site_logo"));
                } else if ($setting === "favicon") {
                    $value = get_valid_image_data_uri(str_replace("~", ":", $value));
                    if (!$value) {
                        continue;
                    }

                    $value = serialize(move_temp_file("favicon.png", get_setting("system_file_path"), "", $value));

                    //delete old file
                    if (get_setting("favicon")) {
                        delete_app_files(get_setting("system_file_path"), get_system_files_setting_value("favicon"));
                    }
                } else if ($setting === "accepted_file_formats") {
                    //php file format should not be saved
                    $file_formats = explode(',', $value);
                    if (($key = array_search("php", $file_formats)) !== false) {
                        $has_php_file_format = true;
                        unset($file_formats[$key]);
                        $value = implode(",", $file_formats);
                    }
                }


                $value = $this->_clean_setting_value($setting, $value);
                $this->Settings_model->save_setting($setting, $value);
            }
        }

        $reload_page = false;

        //save signin page background
        $files_data = move_files_from_temp_dir_to_permanent_dir(get_setting("system_file_path"), "system");
        $unserialize_files_data = unserialize($files_data);
        $sigin_page_background = get_array_value($unserialize_files_data, 0);
        if ($sigin_page_background) {
            delete_app_files(get_setting("system_file_path"), get_system_files_setting_value("signin_page_background"));
            $this->Settings_model->save_setting("signin_page_background", serialize($sigin_page_background));
            $reload_page = true;
        }

        if ($_FILES) {
            $files = array("site_logo_file", "favicon_file");

            foreach ($files as $file) {
                $file_data = get_array_value($_FILES, $file);

                if (!($file_data && is_array($file_data) && count($file_data))) {
                    continue;
                }

                $temp_name = get_array_value($file_data, "tmp_name");
                $file_name = get_array_value($file_data, "name");
                $file_size = get_array_value($file_data, "size");
                if (!$file_name) {
                    continue;
                }

                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                $new_file_name = "site-logo." . $file_ext;

                $setting_name = "site_logo";
                if ($file === "favicon_file") {
                    $new_file_name = "favicon." . $file_ext;
                    $setting_name = "favicon";
                }

                $new_file_data = serialize(move_temp_file($new_file_name, get_setting("system_file_path"), "", $temp_name, "", "", false, $file_size));
                //delete old file
                delete_app_files(get_setting("system_file_path"), get_system_files_setting_value($setting_name));
                $this->Settings_model->save_setting($setting_name, $new_file_data);
            }

            $reload_page = true;
        }

        try {
            app_hooks()->do_action("app_hook_general_settings_save_data");
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        if ($has_php_file_format) {
            echo json_encode(array("success" => false, 'message' => app_lang('php_file_format_is_not_allowed')));
        } else {
            echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'), 'reload_page' => $reload_page));
        }
    }

    function ui_options() {
        return $this->template->view("settings/ui_options");
    }

    function save_ui_options_settings() {
        $settings = array("rows_per_page", "scrollbar", "enable_rich_text_editor", "show_theme_color_changer", "enable_audio_recording", "filter_bar", "hide_chat_icon", "phone_input_default_country");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting == "enable_audio_recording") {
                $file_formates = explode(',', get_setting("accepted_file_formats"));
                if ($value == 1 && !in_array("webm", $file_formates)) {
                    echo json_encode(array("success" => false, 'message' => app_lang('add_webm_file_format_to_enable_audio_recording')));
                    exit();
                }
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function email() {
        return $this->template->rander("settings/email");
    }

    function save_email_settings() {
        $this->_save_email_settings_of_context("default", "");
    }

    //save the email sending settings of a context (default/tickets), plugins save their protocol fields by the hook
    private function _save_email_settings_of_context($context = "default", $setting_prefix = "") {
        $settings = array("email_sent_from_address", "email_sent_from_name", "email_protocol", "email_smtp_host", "email_smtp_port", "email_smtp_user", "email_smtp_pass", "email_smtp_security_type", "outlook_smtp_client_id", "outlook_smtp_client_secret", "gmail_smtp_client_id", "gmail_smtp_client_secret");

        foreach ($settings as $setting) {
            $setting = $setting_prefix . $setting;
            $value = $this->request->getPost($setting);
            if (!$value) {
                $value = "";
            }

            if (preg_match('/(_pass|_secret)$/', $setting)) {
                if ($value === "******") {
                    $value = get_setting($setting);
                } else if ($value) {
                    $value = encode_id($value, $setting);
                }
            } else {
                $value = remove_quotations($value);
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);

            //reload the configs
            config('Rise')->app_settings_array[$setting] = $value;
        }

        app_hooks()->do_action("app_hook_email_settings_save_data", array("context" => $context, "setting_prefix" => $setting_prefix));

        //if user change credentials, flag smtp as unauthorized
        $this->Settings_model->save_setting($setting_prefix . "smtp_authorized", "0");

        $test_email_to = $this->request->getPost("send_test_mail_to");
        $email_protocol = $this->request->getPost($setting_prefix . "email_protocol");

        if ($test_email_to && ($email_protocol === "microsoft_outlook" || $email_protocol === "gmail_smtp")) {
            // for microsoft and gmail we've to send the test email after authorization
            $this->Settings_model->save_setting($setting_prefix . "send_test_mail_to", clean_data($test_email_to));
            echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
            return true;
        }

        $email_options = $context === "tickets" ? array("email_settings" => "tickets") : array();
        $this->_send_test_email($test_email_to, $email_options);
    }

    private function _send_test_email($test_email_to, $email_options = array()) {
        if (!$test_email_to) {
            echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
            return true;
        }

        if (send_app_mail($test_email_to, "Test message", "This is a test message to check mail configuration.", array_merge($email_options, array("email_log" => array("context" => "test_email"))))) {
            echo json_encode(array("success" => true, 'message' => app_lang('test_mail_sent')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('test_mail_send_failed')));
        }
    }

    /* show the outgoing email settings tab of tickets */

    function ticket_email_settings() {
        return $this->template->view("settings/tickets/email_settings");
    }

    /* save the outgoing email settings of tickets */

    function save_ticket_email_settings() {
        $this->_save_email_settings_of_context("tickets", "ticket_");
    }

    function ip_restriction() {
        return $this->template->rander("settings/ip_restriction");
    }

    function save_ip_settings() {
        $this->Settings_model->save_setting("allowed_ip_addresses", clean_data($this->request->getPost("allowed_ip_addresses")));

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function client_permissions() {
        $team_members = $this->Users_model->get_all_where(array("deleted" => 0, "user_type" => "staff"))->getResult();
        $members_dropdown = array();

        foreach ($team_members as $team_member) {
            $members_dropdown[] = array("id" => $team_member->id, "text" => $team_member->first_name . " " . $team_member->last_name);
        }

        $hidden_menus = array(
            "announcements",
            "contracts",
            "events",
            "proposals",
            "estimates",
            "invoices",
            "subscriptions",
            "knowledge_base",
            "projects",
            "payments",
            "store",
            "tickets",
            "todo",
            "users"
        );

        $hidden_menu_dropdown = array();
        foreach ($hidden_menus as $hidden_menu) {
            $hidden_menu_dropdown[] = array("id" => $hidden_menu, "text" => app_lang($hidden_menu));
        }

        $view_data['hidden_menu_dropdown'] = json_encode($hidden_menu_dropdown);
        $view_data['members_dropdown'] = json_encode($members_dropdown);
        $view_data["available_menus_for_clients_dropdown"] = get_available_menus_for_clients_dropdown();

        $view_data['project_tabs_dropdown'] = $this->_get_client_project_tabs_dropdown();

        return $this->template->rander("settings/client_permissions", $view_data);
    }

    function save_client_settings() {
        $settings = array(
            "disable_client_login",
            "disable_client_signup",
            "client_message_users",
            "hidden_client_menus",
            "client_can_create_projects",
            "client_can_create_tasks",
            "client_can_edit_tasks",
            "client_can_assign_tasks",
            "client_can_view_tasks",
            "client_can_comment_on_tasks",
            "client_can_view_project_files",
            "client_can_add_project_files",
            "client_can_comment_on_files",
            "client_can_delete_own_files_in_project",
            "client_can_view_milestones",
            "client_can_view_overview",
            "client_can_view_gantt",
            "client_can_view_files",
            "client_can_add_files",
            "client_can_edit_projects",
            "client_can_view_activity",
            "client_message_own_contacts",
            "disable_user_invitation_option_by_clients",
            "client_can_access_store",
            "disable_access_favorite_project_option_for_clients",
            "disable_editing_left_menu_by_clients",
            "disable_topbar_menu_customization",
            "disable_dashboard_customization_by_clients",
            "disable_gender_input_in_clients",
            "verify_email_before_client_signup",
            "client_can_create_reminders",
            "client_can_access_notes",
            "default_permissions_for_non_primary_contact",
            "project_tab_order_of_clients",
            "client_can_access_knowledge_base_only_after_login"
        );

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        try {
            app_hooks()->do_action("app_hook_client_permissions_save_data");
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function invoices() {
        $view_data["last_id"] = $this->Invoices_model->get_last_invoice_sequence();

        //companies with their last invoice sequence, for the per company initial number
        $companies = model("App\Models\Company_model")->get_details()->getResult();
        foreach ($companies as $company) {
            $company->last_invoice_sequence = $this->Invoices_model->get_last_invoice_sequence(0, $company->id);
            $company->initial_number_of_the_invoice = get_initial_number_of_the_invoice($company->id);
        }
        $view_data["companies"] = $companies;

        return $this->template->rander("settings/invoices/index", $view_data);
    }

    function invoice_general() {
        return $this->template->view("settings/invoices/invoice_general");
    }

    function invoice_reminders() {
        return $this->template->view("settings/invoices/invoice_reminders");
    }

    function save_invoice_settings() {
        $settings = array("invoice_prefix", "invoice_color", "invoice_item_list_background", "enable_background_image_for_invoice_pdf", "set_invoice_pdf_background_only_on_first_page", "invoice_footer",  "invoice_style", "initial_number_of_the_invoice", "invoice_number_format", "year_based_on", "reset_invoice_number_every_year", "enable_invoice_id_editing", "invoice_number_sequence_per_company", "enable_item_taxes", "item_tax_code_label");
        $reload_page = false;

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if ($setting == "invoice_footer") {
                $value = decode_ajax_post_data($value);
            }

            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);

            if ($setting === "initial_number_of_the_invoice") {
                $this->Invoices_model->save_initial_number_of_invoice($value);
            }
        }

        //initial number of the invoice for each company, used when each company has its own sequence
        $initial_numbers = $this->request->getPost("initial_number_of_the_invoice_by_company");
        if (is_array($initial_numbers)) {
            $initial_numbers_by_company = array();
            foreach ($initial_numbers as $company_id => $initial_number) {
                $company_id = (int) $company_id;
                $initial_number = (int) $initial_number;
                if ($company_id && $initial_number > 0) {
                    $initial_numbers_by_company[$company_id] = $initial_number;
                }
            }

            $this->Settings_model->save_setting("initial_number_of_the_invoice_by_company", json_encode($initial_numbers_by_company));
        }

        //save invoice pdf background image
        $files_data = move_files_from_temp_dir_to_permanent_dir(get_setting("timeline_file_path"), "invoice");
        $unserialize_files_data = unserialize($files_data);
        $invoice_pdf_background_image = get_array_value($unserialize_files_data, 0);
        if ($invoice_pdf_background_image) {
            delete_app_files(get_setting("timeline_file_path"), get_system_files_setting_value("invoice_pdf_background_image"));
            $this->Settings_model->save_setting("invoice_pdf_background_image", serialize($invoice_pdf_background_image));
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'), "reload_page" => $reload_page));
    }


    function save_invoice_general_settings() {
        $settings = array("default_due_date_after_billing_date", "send_bcc_to", "allow_partial_invoice_payment_from_clients", "client_can_pay_invoice_without_login", "enable_invoice_lock_state", "generate_reports_based_on");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }


    function e_invoice() {
        $E_invoice_templates_model = model("App\Models\E_invoice_templates_model");
        $view_data['e_invoice_templates_dropdown'] = array("" => "-") + $E_invoice_templates_model->get_dropdown_list(array("title"), "id");
        $view_data['e_invoice_templates_dropdown_for_credit_note'] = $view_data['e_invoice_templates_dropdown'];

        return $this->template->view("settings/invoices/e_invoice", $view_data);
    }

    function save_e_invoice_settings() {
        $settings = array("enable_e_invoice", "default_e_invoice_template", "default_e_invoice_template_for_credit_note", "send_e_invoice_attachment_with_email");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function save_invoice_reminders_settings() {
        $settings = array("send_invoice_due_pre_reminder", "send_invoice_due_pre_second_reminder", "send_invoice_due_after_reminder", "send_invoice_due_after_second_reminder", "send_recurring_invoice_reminder_before_creation");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function events() {
        $view_data["reminder_info"] = $this->Reminder_settings_model->get_details(array("context" => "event", "reminder_event" => "early_reminder"))->getRow();
        return $this->template->rander("settings/events/index", $view_data);
    }

    function save_event_settings() {
        $reminder_1 = $this->request->getPost("send_early_reminder_of_events_before");

        $data = array(
            "context" => "event",
            "reminder_event" => "early_reminder",
            "reminder1" => $reminder_1
        );

        $reminder_info = $this->Reminder_settings_model->get_details(array("context" => "event", "reminder_event" => "early_reminder"))->getRow();

        if ($reminder_info) {
            $data = clean_data($data);
            $this->Reminder_settings_model->ci_save($data, $reminder_info->id);
        } else if ($reminder_1) {
            $data = clean_data($data);
            $this->Reminder_settings_model->ci_save($data);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function google_calendar() {
        return $this->template->view("settings/events/google_calendar");
    }

    function save_google_calendar_settings() {
        $settings = array("enable_google_calendar_api", "google_calendar_client_id", "google_calendar_client_secret");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting == "google_calendar_client_secret") {
                if ($value === "******") {
                    $value = get_setting($setting);
                } else {
                    $value = encode_id($value, $setting);
                }
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        //if user change credentials, flag google calendar as unauthorized
        $this->Settings_model->save_setting('google_calendar_authorized', "0");

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function notifications() {
        $category_suggestions = array(
            array("id" => "", "text" => "- " . app_lang('category') . " -"),
            array("id" => "announcement", "text" => app_lang("announcement")),
            array("id" => "client", "text" => app_lang("client")),
            array("id" => "contract", "text" => app_lang("contract")),
            array("id" => "event", "text" => app_lang("event")),
            array("id" => "estimate", "text" => app_lang("estimate")),
            array("id" => "invoice", "text" => app_lang("invoice")),
            array("id" => "leave", "text" => app_lang("leave")),
            array("id" => "lead", "text" => app_lang("lead")),
            array("id" => "message", "text" => app_lang("message")),
            array("id" => "order", "text" => app_lang("order")),
            array("id" => "project", "text" => app_lang("project")),
            array("id" => "proposal", "text" => app_lang("proposal")),
            array("id" => "reminder", "text" => app_lang("reminder")),
            array("id" => "subscription", "text" => app_lang("subscription")),
            array("id" => "ticket", "text" => app_lang("ticket")),
            array("id" => "timeline", "text" => app_lang("timeline")),
            array("id" => "general_task", "text" => app_lang("general_task")),
            array("id" => "ai_chat", "text" => app_lang("ai_chat"))
        );

        //categories of the events registered by plugins
        $existing_categories = array_column($category_suggestions, "id");
        foreach (\App\Libraries\Notification_registry::get_events() as $plugin_event) {
            if (!in_array($plugin_event["category"], $existing_categories)) {
                $category_suggestions[] = array("id" => $plugin_event["category"], "text" => app_lang($plugin_event["category"]));
                $existing_categories[] = $plugin_event["category"];
            }
        }

        //create the missing settings of the plugin events
        \App\Libraries\Notification_registry::sync_notification_settings();

        //get data from hook to show in filter
        try {
            $category_suggestions = app_hooks()->apply_filters('app_filter_notification_category_suggestion', $category_suggestions);
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }

        $view_data['categories_dropdown'] = json_encode($category_suggestions);
        $search = $this->request->getGet("search"); //like from the email log
        $view_data['search'] = is_string($search) ? mb_substr(trim($search), 0, 200) : "";
        return $this->template->rander("settings/notifications/index", $view_data);
    }

    function notification_modal_form() {
        $id = $this->request->getPost("id");
        if ($id) {

            helper('notifications');

            $model_info = $this->Notification_settings_model->get_details(array("id" => $id))->getRow();
            $notify_to = get_notification_config($model_info->event, "notify_to");

            if (!$notify_to) {
                $notify_to = array();
            }

            $members_dropdown = array();
            $team_dropdown = array();

            //prepare team dropdown list
            if (in_array("team_members", $notify_to)) {
                $team_members = $this->Users_model->get_all_where(array("deleted" => 0, "user_type" => "staff"))->getResult();

                foreach ($team_members as $team_member) {
                    $members_dropdown[] = array("id" => $team_member->id, "text" => $team_member->first_name . " " . $team_member->last_name);
                }
            }


            //prepare team member dropdown list
            if (in_array("team", $notify_to)) {
                $teams = $this->Team_model->get_all_where(array("deleted" => 0))->getResult();
                foreach ($teams as $team) {
                    $team_dropdown[] = array("id" => $team->id, "text" => $team->title);
                }
            }

            //prepare notify to terms
            if ($model_info->notify_to_terms) {
                $model_info->notify_to_terms = explode(",", $model_info->notify_to_terms);
            } else {
                $model_info->notify_to_terms = array();
            }

            $view_data['members_dropdown'] = json_encode($members_dropdown);
            $view_data['team_dropdown'] = json_encode($team_dropdown);

            $view_data["notify_to"] = $notify_to;
            $view_data["model_info"] = $model_info;

            return $this->template->view("settings/notifications/modal_form", $view_data);
        }
    }

    function notification_settings_list_data() {

        $options = array("category" => $this->request->getPost("category"));
        $list_data = $this->Notification_settings_model->get_details($options)->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_notification_settings_row($data);
        }
        echo json_encode(array("data" => $result));
    }

    private function _notification_list_data($id) {
        $options = array("id" => $id);
        $data = $this->Notification_settings_model->get_details($options)->getRow();
        return $this->_make_notification_settings_row($data);
    }

    private function _make_notification_settings_row($data) {

        $yes = "<i data-feather='check-circle' class='icon-16'></i>";
        $no = "<i data-feather='check-circle' class='icon-16' style='opacity:0.2'></i>";

        $notify_to = "";

        if ($data->notify_to_terms) {
            $terms = explode(",", $data->notify_to_terms);
            foreach ($terms as $term) {
                if ($term) {
                    $notify_to .= "<li>" . app_lang($term) . "</li>";
                }
            }
        }

        if ($data->notify_to_team_members) {
            $notify_to .= "<li>" . app_lang("team_members") . ": " . $data->team_members_list . "</li>";
        }

        if ($data->notify_to_team) {
            $notify_to .= "<li>" . app_lang("team") . ": " . $data->team_list . "</li>";
        }

        if ($notify_to) {
            $notify_to = "<ul class='pl15'>" . $notify_to . "</ul>";
        }

        return array(
            $data->sort,
            app_lang($data->event),
            $notify_to,
            app_lang($data->category),
            $data->enable_email ? $yes : $no,
            $data->enable_web ? $yes : $no,
            $data->enable_slack ? $yes : $no,
            modal_anchor(get_uri("settings/notification_modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('notification'), "data-post-id" => $data->id))
        );
    }

    function save_notification_settings() {
        $id = $this->request->getPost("id");

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $setting_info = $this->Notification_settings_model->get_one($id);
        if (!$setting_info->id) {
            show_404();
        }

        //only the terms of this event can be saved
        helper('notifications');
        $allowed_terms = get_notification_config($setting_info->event, "notify_to");
        $allowed_terms = is_array($allowed_terms) ? $allowed_terms : array();

        $data = array(
            "enable_web" => $this->request->getPost("enable_web"),
            "enable_email" => $this->request->getPost("enable_email"),
            "enable_slack" => $this->request->getPost("enable_slack"),
            "notify_to_team" => "",
            "notify_to_team_members" => "",
            "notify_to_terms" => "",
        );

        //get post data and prepare notificaton terms
        $notify_to_terms_list = $this->Notification_settings_model->notify_to_terms();
        $notify_to_terms = "";

        foreach ($notify_to_terms_list as $key => $term) {
            if (!in_array($term, $allowed_terms)) {
                continue;
            }

            if ($term == "team") {
                $data["notify_to_team"] = $this->_get_clean_id_list($this->request->getPost("team")); //set team
            } else if ($term == "team_members") {
                $data["notify_to_team_members"] = $this->_get_clean_id_list($this->request->getPost("team_members")); //set team members
            } else {
                //prepare comma separated terms
                $other_term = $this->request->getPost($term);

                if ($other_term) {
                    if ($notify_to_terms) {
                        $notify_to_terms .= ",";
                    }

                    $notify_to_terms .= $term;
                }
            }
        }


        $data["notify_to_terms"] = $notify_to_terms;

        $data = clean_data($data);
        $save_id = $this->Notification_settings_model->ci_save($data, $id);

        if ($save_id) {
            echo json_encode(array("success" => true, "data" => $this->_notification_list_data($save_id), 'id' => $save_id, 'message' => app_lang('settings_updated')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    //comma separated ids, these are used inside queries
    private function _get_clean_id_list($value) {
        if (!$value || !is_string($value)) {
            return "";
        }

        $ids = array_filter(explode(",", $value), function ($id) {
            return ctype_digit(trim($id));
        });

        return implode(",", array_map("trim", $ids));
    }

    function modules() {
        return $this->template->rander("settings/modules");
    }

    function save_module_settings() {
        $settings = array("module_project", "module_task", "module_timeline", "module_event", "module_todo", "module_note", "module_message", "module_chat", "module_invoice", "module_expense", "module_attendance", "module_leave", "module_estimate", "module_estimate_request", "module_lead", "module_ticket", "module_announcement", "module_project_timesheet", "module_help", "module_knowledge_base", "module_gantt", "module_order", "module_proposal", "module_contract", "module_file_manager", "module_reminder", "module_subscription", "module_general_task_timesheet", "module_ticket_timesheet", "module_email_log");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    /* show the cron job tab */

    function cron_job() {
        return $this->template->rander("settings/cron_job");
    }

    /* show the integration tab */

    function integration($tab = "") {
        $view_data["tab"] = clean_data($tab);
        return $this->template->rander("settings/integration/index", $view_data);
    }

    /* load content in reCAPTCHA tab */

    function re_captcha() {
        return $this->template->view("settings/integration/re_captcha");
    }

    /* save reCAPTCHA settings */

    function save_re_captcha_settings() {

        $settings = array("re_captcha_protocol", "re_captcha_site_key", "re_captcha_secret_key");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if (!is_null($value)) {
                $value = remove_quotations($value);
            } else {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    /* load content in bitbucket tab */

    function bitbucket() {
        return $this->template->view("settings/integration/bitbucket");
    }

    /* save bitbucket settings */

    function save_bitbucket_settings() {

        $settings = array("enable_bitbucket_commit_logs_in_tasks");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    /* show the ticket settings tab */

    function tickets() {
        $field_labels = array("title" => "title", "ticket_type" => "ticket_type", "name" => "name", "attachments" => "files");
        $hidden_fields_dropdown = array();
        foreach (get_ticket_embedded_form_hideable_fields() as $field) {
            $hidden_fields_dropdown[] = array("id" => $field, "text" => app_lang(get_array_value($field_labels, $field)));
        }

        $view_data["ticket_embedded_form_hidden_fields_dropdown"] = json_encode($hidden_fields_dropdown);
        $view_data["ticket_types_dropdown"] = array("" => "-") + $this->Ticket_types_model->get_dropdown_list(array("title"), "id");
        return $this->template->view("settings/tickets/index", $view_data);
    }

    /* save ticket settings */

    function save_ticket_settings() {

        $settings = array("show_recent_ticket_comments_at_the_top", "ticket_prefix", "project_reference_in_tickets", "auto_close_ticket_after", "auto_reply_to_tickets", "auto_reply_to_tickets_message", "enable_embedded_form_to_get_tickets", "hidden_fields_on_ticket_embedded_form", "ticket_type_of_ticket_embedded_form", "success_message_of_ticket_embedded_form", "ask_for_confirmation_before_ticket_reply", "allow_code_files_in_tickets", "enable_ticket_live_updates_via_pusher", "ticket_comments_default_view");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting === "hidden_fields_on_ticket_embedded_form") {
                $value = implode(",", array_intersect(explode(",", (string) $value), get_ticket_embedded_form_hideable_fields()));
            } else if ($setting === "ticket_type_of_ticket_embedded_form") {
                $value = (int) $value ? (int) $value : "";
            } else if ($setting === "ticket_comments_default_view") {
                $value = in_array($value, array("last_message", "last_received_messages"), true) ? $value : "";
            } else if ($setting === "success_message_of_ticket_embedded_form") {
                $value = mb_substr(strip_tags((string) $value), 0, 1000); //plain text, escaped on output
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    //show task settings
    function tasks() {
        $values = array(
            "id",
            "project_name",
            "client_name",
            "parent_task"
        );

        $show_in_kanban_dropdown = array();
        foreach ($values as $value) {
            $show_in_kanban_dropdown[] = array("id" => $value, "text" => app_lang($value));
        }

        $view_data['show_in_kanban_dropdown'] = json_encode($show_in_kanban_dropdown);

        return $this->template->rander("settings/tasks", $view_data);
    }

    /* show imap settings tab */

    function imap_settings() {
        return $this->template->view("settings/tickets/imap_settings");
    }

    /* push notification integration settings tab */

    function push_notification() {
        return $this->template->view("settings/integration/push_notification/index");
    }

    //save task settings
    function save_task_settings() {

        $settings = array("project_task_reminder_on_the_day_of_deadline", "project_task_deadline_pre_reminder", "project_task_deadline_overdue_reminder", "enable_recurring_option_for_tasks", "task_point_range", "create_recurring_tasks_before", "show_in_kanban", "show_time_with_task_start_date_and_deadline", "show_the_status_checkbox_in_tasks_list", "support_only_project_related_tasks_globally");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    /* save imap settings */

    function save_imap_settings() {
        $settings = array("enable_email_piping", "create_tickets_only_by_registered_emails", "imap_encryption", "imap_host", "imap_port", "imap_email", "imap_password", "imap_type", "outlook_imap_client_id", "outlook_imap_client_secret", "gmail_imap_client_id", "gmail_imap_client_secret");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting == "imap_password" || $setting == "outlook_imap_client_secret" || $setting == "gmail_imap_client_secret") {
                if ($value === "******") {
                    $value = get_setting($setting);
                } else {
                    $value = encode_id($value, $setting);
                }
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        //plugins save the fields of their imap types
        app_hooks()->do_action("app_hook_imap_settings_save_data", array("imap_type" => clean_data((string) $this->request->getPost("imap_type"))));

        //if user change credentials, flag imap as unauthorized
        $this->Settings_model->save_setting("imap_authorized", "0");

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    /* save push notification settings */

    function save_push_notification_settings() {
        //enable_push_notification = "Enable Pusher" (the built-in Web Push is used when it's off)
        $settings = array("enable_push_notification", "pusher_app_id", "pusher_key", "pusher_secret", "pusher_cluster", "enable_chat_via_pusher", "pusher_beams_instance_id", "pusher_beams_primary_key");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if (!is_null($value)) {
                $value = remove_quotations($value);
            } else {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    /* show the google drive settings tab */

    function google_drive() {
        return $this->template->view("settings/integration/google_drive");
    }

    /* save google drive settings */

    function save_google_drive_settings() {
        $settings = array("enable_google_drive_api_to_upload_file", "google_drive_client_id", "google_drive_client_secret");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if (!is_null($value)) {
                $value = remove_quotations($value);
            } else {
                $value = "";
            }

            if ($setting == "google_drive_client_secret") {
                if ($value === "******") {
                    $value = get_setting($setting);
                } else {
                    $value = encode_id($value, $setting);
                }
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        //if user change credentials, flag google drive as unauthorized
        $this->Settings_model->save_setting("google_drive_authorized", "0");

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    //authorize imap
    function authorize_imap() {
        if (get_setting("enable_email_piping")) {
            $imap = new Imap();

            if (!$imap->authorize_imap_and_get_inbox()) {
                $this->session->setFlashdata("error_message", app_lang("imap_error_credentials_message"));
            }
            app_redirect("ticket_types/index/imap");
        }
    }

    function estimates() {
        $estimate_info = $this->Estimates_model->get_estimate_last_id();
        $view_data["last_id"] = $estimate_info;

        return $this->template->rander("settings/estimates", $view_data);
    }

    function save_estimate_settings() {
        $settings = array("estimate_prefix", "estimate_color", "estimate_footer", "send_estimate_bcc_to", "initial_number_of_the_estimate", "create_new_projects_automatically_when_estimates_gets_accepted", "enable_comments_on_estimates", "show_most_recent_estimate_comments_at_the_top", "add_signature_option_on_accepting_estimate", "enable_estimate_lock_state");
        $reload_page = false;

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if ($setting === "estimate_footer") {
                $value = decode_ajax_post_data($value);
            }

            if (is_null($value)) {
                $value = "";
            }


            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);

            if ($setting === "initial_number_of_the_estimate") {
                $this->Estimates_model->save_initial_number_of_estimate($value);
            }
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'), "reload_page" => $reload_page));
    }

    //show a demo push notification
    function test_push_notification() {
        helper('notifications');
        if (send_push_notifications("test_push_notification", $this->login_user->id, $this->login_user->id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('push_notification_error_message')));
        }
    }

    /* show timesheet settings tab */

    function timesheets() {
        return $this->template->rander("settings/timesheets");
    }

    /* save timesheet settings */

    function save_timesheets_settings() {
        $settings = array(
            "users_can_start_multiple_timers_at_a_time",
            "users_can_input_only_total_hours_instead_of_period"
        );

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function gdpr() {
        return $this->template->rander("settings/gdpr");
    }

    function save_gdpr_settings() {
        $settings = array("enable_gdpr", "allow_clients_to_export_their_data", "clients_can_request_account_removal", "show_terms_and_conditions_in_client_signup_page", "gdpr_terms_and_conditions_link");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function social_links() {
        $social_links = new Social_links();
        $view_data["platforms"] = $social_links->get_platforms(false);
        $view_data["social_links"] = $social_links;
        return $this->template->rander("settings/social_links/index", $view_data);
    }

    //posted in the shown order: platforms[] = key, enabled[key], custom_title[key], custom_icon[key]
    function save_social_links_settings() {
        $social_links = new Social_links();
        $defaults = $social_links->get_default_platforms();
        $keys = $this->request->getPost("platforms");
        $enabled = $this->request->getPost("enabled");
        $custom_titles = $this->request->getPost("custom_title");
        $custom_icons = $this->request->getPost("custom_icon");

        $enabled = is_array($enabled) ? $enabled : array();
        $custom_titles = is_array($custom_titles) ? $custom_titles : array();
        $custom_icons = is_array($custom_icons) ? $custom_icons : array();

        $platforms = array();
        foreach (is_array($keys) ? $keys : array() as $key) {
            if (!is_string($key) || isset($platforms[$key])) {
                continue;
            }

            $platform = array("key" => $key, "enabled" => get_array_value($enabled, $key) ? 1 : 0);

            if (!isset($defaults[$key])) {
                $title = trim((string) clean_data(get_array_value($custom_titles, $key)));
                $icon_name = get_array_value($custom_icons, $key);
                if (!$social_links->is_custom_key($key) || !$title || !$social_links->is_valid_icon_name($icon_name)) {
                    continue;
                }

                $platform["title"] = $title;
                $platform["icon_name"] = $icon_name;
            }

            $platforms[$key] = $platform;
        }

        $this->Settings_model->save_setting("social_link_platforms", json_encode(array_values($platforms)));
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function social_link_platform_modal_form() {
        $model_info = new \stdClass();
        $model_info->key = $this->request->getPost("key");
        $model_info->title = $this->request->getPost("title");
        $model_info->icon_name = $this->request->getPost("icon_name");

        $social_links = new Social_links();
        if (!$social_links->is_custom_key($model_info->key)) {
            $model_info->key = "";
        }
        if (!$social_links->is_valid_icon_name($model_info->icon_name)) {
            $model_info->icon_name = "";
        }

        $view_data["model_info"] = $model_info;
        $view_data["social_links"] = $social_links;
        return $this->template->view("settings/social_links/modal_form", $view_data);
    }

    //add/edit a custom platform, it's saved with the list on the settings page
    function save_social_link_platform() {
        $this->validate_submitted_data(array(
            "title" => "required"
        ));

        $social_links = new Social_links();
        $key = $this->request->getPost("key");
        if (!$social_links->is_custom_key($key)) {
            $key = "custom_" . bin2hex(random_bytes(5));
        }

        $title = trim((string) clean_data($this->request->getPost("title")));
        $icon_name = $this->_upload_social_icon();
        if (!$icon_name) {
            $icon_name = $this->request->getPost("icon_name");
        }

        if (!$title || !$social_links->is_valid_icon_name($icon_name)) {
            echo json_encode(array("success" => false, 'message' => app_lang('social_link_icon_required')));
            return;
        }

        $platform = array("key" => $key, "title" => $title, "icon_type" => "file", "icon" => $icon_name, "is_custom" => 1, "enabled" => 1);
        $data = view("settings/social_links/platform_row", array("platform" => $platform, "social_links" => $social_links));
        echo json_encode(array("success" => true, "data" => $data, "key" => $key, 'message' => app_lang('record_saved')));
    }

    function footer() {
        $view_data["footer_menus"] = $this->_get_unserialized_setting_array("footer_menus");

        $view_data["footer_social_links"] = $this->_get_unserialized_setting_array("footer_social_links");

        //platforms for the social link dropdown: the enabled ones + the disabled ones that are still used
        $used_types = array_map(function ($item) {
            return isset($item->social_link_type) ? $item->social_link_type : "";
        }, $view_data["footer_social_links"]);

        $social_links = new Social_links();
        $platforms = array();
        foreach ($social_links->get_platforms(false) as $key => $platform) {
            if ($platform["enabled"] || in_array($key, $used_types)) {
                $platforms[$key] = array(
                    "title" => $platform["title"],
                    "icon" => $social_links->get_icon_html($platform),
                    "placeholder" => get_array_value($platform, "placeholder"),
                    "inactive" => !$platform["enabled"]
                );
            }
        }
        $view_data["social_link_platforms"] = $platforms;

        $view_data["footer_quick_links"] = $this->_get_unserialized_setting_array("footer_quick_links");

        return $this->template->view("settings/footer/index", $view_data);
    }

    function save_footer_settings() {
        //social links are checked first: a wrong link shows an error instead of being dropped
        $social_links_error = "";
        $footer_social_links = $this->_get_clean_footer_social_links($this->request->getPost("footer_social_links"), $social_links_error);
        if ($social_links_error) {
            echo json_encode(array("success" => false, 'message' => $social_links_error));
            return;
        }

        //read first: a wrong file shows an error before anything is saved
        $footer_logo = $this->get_posted_image_file("footer_logo", get_setting("system_file_path"), "footer-logo.png", 0, 0);

        $settings = array("enable_footer", "footer_copyright_text", "footer_menus", "footer_brand_profile", "footer_about", "footer_social_links", "footer_quick_links_enabled", "footer_quick_links", "footer_custom_column", "footer_custom_column_title", "footer_custom_column_content", "footer_contact_info", "footer_address_1", "footer_address_2", "footer_email_1", "footer_email_2", "footer_phone_1", "footer_phone_2", "footer_contact_info_link", "footer_contact_info_link_title");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting == "footer_menus") {
                $value = $this->_get_clean_json_setting_value($value);
            }

            if ($setting == "footer_quick_links") {
                $value = $this->_get_clean_json_setting_value($value);
            }

            if ($setting == "footer_social_links") {
                $value = $footer_social_links;
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        //brand profile logo, the site logo is shown when it's not uploaded
        if ($footer_logo || $this->request->getPost("footer_logo") === "remove") {
            delete_app_files(get_setting("system_file_path"), get_system_files_setting_value("footer_logo"));
            $this->Settings_model->save_setting("footer_logo", $footer_logo);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    private function _upload_social_icon() {
        $posted_file_name = $this->request->getPost("icon_file_name");
        $posted_file_content = $this->request->getPost("icon_file_content");
        if ($posted_file_name && $posted_file_content) {
            return $this->_save_social_icon($posted_file_name, $posted_file_content);
        }

        $file_data = get_array_value($_FILES, "icon_file");
        if (!($file_data && is_array($file_data) && count($file_data))) {
            return "";
        }

        $temp_name = get_array_value($file_data, "tmp_name");
        $file_name = get_array_value($file_data, "name");
        if (!$temp_name || !$file_name) {
            return "";
        }

        return $this->_save_social_icon($file_name, "", $temp_name);
    }

    private function _save_social_icon($file_name, $file_content = "", $source_path = "") {
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_icon_extensions = array("svg", "png", "jpg", "jpeg", "gif", "webp");
        if (!in_array($file_ext, $allowed_icon_extensions)) {
            return "";
        }

        $new_file_name = "social-icon-" . uniqid() . "." . $file_ext;
        $target_path = get_local_file_path(get_setting("system_file_path") . "social/");

        $target_file = $target_path . $new_file_name;
        if ($file_content) {
            if (strpos($file_content, "base64,") !== false) {
                $file_content = explode("base64,", $file_content, 2)[1];
                $file_content = base64_decode($file_content);
            }

            if ($file_ext === "svg") {
                $file_content = clean_svg_content($file_content);
                if (!$file_content) {
                    return "";
                }
            }

            file_put_contents($target_file, $file_content);
            return $new_file_name;
        }

        if (is_uploaded_file($source_path)) {
            if ($file_ext === "svg") {
                $file_content = clean_svg_content(file_get_contents($source_path));
                return ($file_content && file_put_contents($target_file, $file_content)) ? $new_file_name : "";
            }

            return move_uploaded_file($source_path, $target_file) ? $new_file_name : "";
        }

        return "";
    }

    //keep only the footer social links with a valid https url of the platform
    private function _get_clean_footer_social_links($value, &$error_message = "") {
        $items = ($value && is_string($value)) ? json_decode($value, true) : array();
        $social_links = new Social_links();
        $clean_items = array();

        foreach (is_array($items) ? $items : array() as $item) {
            $type = is_array($item) ? get_array_value($item, "social_link_type") : "";
            if (!$type || !is_string($type)) {
                continue;
            }

            $icon_name = get_array_value($item, "icon_name");
            if ($type === "custom") {
                //custom links added in the footer settings before the social link platforms existed
                if (!$social_links->is_valid_icon_name($icon_name)) {
                    continue;
                }
                $platform = array("title" => "");
            } else {
                $platform = $social_links->get_platform($type);
                $icon_name = "";
            }

            $url = $platform ? $social_links->get_url(get_array_value($item, "social_link_url"), $platform) : "";
            if (!$url) {
                if ($platform && $type !== "custom" && !$error_message) {
                    $error_message = $social_links->get_invalid_link_message($platform);
                }
                continue;
            }

            $clean_items[] = array(
                "social_link_type" => $type,
                "social_link_url" => $url,
                "title" => trim((string) clean_data(get_array_value($item, "title"))),
                "icon_name" => $icon_name
            );
        }

        return serialize(json_decode(json_encode($clean_items)));
    }

    //clean the posted setting value before saving
    private function _clean_setting_value($setting, $value) {
        if (is_null($value)) {
            return "";
        }

        //these are already processed (serialized file info / cleaned json data)
        $processed_settings = array("site_logo", "favicon", "footer_menus", "footer_quick_links", "footer_social_links", "top_menus");
        if (in_array($setting, $processed_settings) || !(is_string($value) || is_array($value))) {
            return $value;
        }

        //don't modify the credentials, those are never rendered as html
        if (preg_match('/(pass|secret)/i', $setting)) {
            return $value;
        }

        //formatted html contents
        $html_settings = array("invoice_footer", "estimate_footer", "order_footer", "footer_custom_column_content", "store_item_details_info");
        return clean_data($value, in_array($setting, $html_settings));
    }

    //clean the posted json data (menus, links) and prepare it to save as serialized data
    private function _get_clean_json_setting_value($value) {
        $value = $value ? json_decode($value, true) : array();
        if (!$value || !is_array($value)) {
            return serialize(array());
        }

        //convert to objects like before
        $value = json_decode(json_encode(clean_data($value)));
        return serialize($value);
    }

    //serialized menu/link list setting (top_menus, footer_menus, footer_quick_links) as an array for the link list editor
    private function _get_unserialized_setting_array($setting) {
        $value = @unserialize((string) get_setting($setting), array("allowed_classes" => array("stdClass")));
        return is_array($value) ? $value : array();
    }

    function top_menu() {
        $view_data["top_menus"] = $this->_get_unserialized_setting_array("top_menus");
        return $this->template->view("settings/top_menu/index", $view_data);
    }

    function save_top_menu_settings() {
        $settings = array("enable_top_menu", "transparent_top_menu", "top_menus");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting == "top_menus") {
                $value = $this->_get_clean_json_setting_value($value);
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    private function get_client_hidden_fields_dropdown() {
        $hidden_fields = array(
            "company_name",
            "first_name",
            "last_name",
            "email",
            "address",
            "city",
            "state",
            "zip",
            "country",
            "phone"
        );

        $hidden_fields_dropdown = array();
        foreach ($hidden_fields as $hidden_field) {
            $hidden_fields_dropdown[] = array("id" => $hidden_field, "text" => app_lang($hidden_field));
        }

        return json_encode($hidden_fields_dropdown);
    }

    function estimate_request_settings() {
        $view_data['hidden_fields_dropdown'] = $this->get_client_hidden_fields_dropdown();
        return $this->template->view("settings/estimate_requests", $view_data);
    }

    function save_estimate_request_settings() {
        $settings = array("estimate_request_prefix", "hidden_client_fields_on_public_estimate_requests");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            //email can't be shown without first name or last name
            $value_array = explode(',', $value);
            if (in_array("first_name", $value_array) && in_array("last_name", $value_array) && !in_array("email", $value_array)) {
                echo json_encode(array("success" => false, 'message' => app_lang("estimate_request_name_email_error_message")));
                return false;
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function orders() {
        $order_info = $this->Orders_model->get_order_last_id();
        $view_data["last_id"] = $order_info;
        $view_data['taxes_dropdown'] = $this->Taxes_model->get_dropdown_list_with_blank_option(array("title"));

        return $this->template->rander("settings/orders", $view_data);
    }

    function save_order_settings() {
        $settings = array("order_prefix", "order_color", "order_footer", "initial_number_of_the_order", "order_tax_id", "order_tax_id2");
        $reload_page = false;

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if ($setting === "order_footer") {
                $value = decode_ajax_post_data($value);
            }

            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);

            if ($setting === "initial_number_of_the_order") {
                $this->Orders_model->save_initial_number_of_order($value);
            }
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'), "reload_page" => $reload_page));
    }

    function projects() {
        $project_tabs = array(
            "overview",
            "tasks_list",
            "tasks_kanban",
            "milestones",
            "gantt",
            "notes",
            "files",
            "comments",
            "customer_feedback",
            "timesheets",
            "invoices",
            "payments",
            "expenses",
            "contracts",
            "tickets"
        );

        $project_tabs_of_hook_of_staff = array();
        $project_tabs_of_hook_of_staff = app_hooks()->apply_filters('app_filter_team_members_project_details_tab', $project_tabs_of_hook_of_staff, 0); //0 means no specific project here
        if ($project_tabs_of_hook_of_staff && is_array($project_tabs_of_hook_of_staff)) {
            foreach ($project_tabs_of_hook_of_staff as $key => $value) {
                if (!in_array($key, $project_tabs)) {
                    array_push($project_tabs, $key);
                }
            }
        }

        $project_tabs_dropdown = array();
        foreach ($project_tabs as $project_tab) {
            $project_tabs_dropdown[] = array("id" => $project_tab, "text" => app_lang($project_tab));
        }

        $view_data['project_tabs_dropdown'] = json_encode($project_tabs_dropdown);
        return $this->template->rander("settings/projects", $view_data);
    }

    function save_projects_settings() {
        $settings = array(
            "project_tab_order",
        );

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function slack() {
        return $this->template->view("settings/integration/slack");
    }

    function save_slack_settings() {
        $settings = array("enable_slack", "slack_webhook_url", "slack_dont_send_any_projects");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if (!is_null($value)) {
                $value = remove_quotations($value);
            } else {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    private function _get_client_project_tabs_dropdown() {
        $project_tabs = array(
            "overview",
            "tasks_list",
            "tasks_kanban",
            "files",
            "comments",
            "milestones",
            "gantt",
            "timesheets",
            "invoices"
        );

        $project_tabs_of_hook_of_client = array();
        $project_tabs_of_hook_of_client = app_hooks()->apply_filters('app_filter_clients_project_details_tab', $project_tabs_of_hook_of_client, 0); //0 means no specific project here

        if ($project_tabs_of_hook_of_client && is_array($project_tabs_of_hook_of_client)) {
            foreach ($project_tabs_of_hook_of_client as $key => $value) {
                if (!in_array($key, $project_tabs)) {
                    array_push($project_tabs, $key);
                }
            }
        }

        $project_tabs_dropdown = array();
        foreach ($project_tabs as $project_tab) {
            $project_tabs_dropdown[] = array("id" => $project_tab, "text" => app_lang($project_tab));
        }

        return json_encode($project_tabs_dropdown);
    }


    /* load content in github tab */

    function github() {
        return $this->template->view("settings/integration/github");
    }

    /* save github settings */

    function save_github_settings() {

        $settings = array("enable_github_commit_logs_in_tasks");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function test_slack_notification() {
        helper('notifications');
        if (send_slack_notification("test_slack_notification", $this->login_user->id, 0, get_setting("slack_webhook_url"))) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('slack_notification_error_message')));
        }
    }

    function contracts() {
        $contract_info = $this->Contracts_model->get_contract_last_id();
        $view_data["last_id"] = $contract_info;
        $Contract_templates_model = model("App\Models\Contract_templates_model");
        $view_data['contract_templates_dropdown'] = array("" => "-") + $Contract_templates_model->get_dropdown_list(array("title"), "id");

        return $this->template->rander("settings/contracts", $view_data);
    }

    function save_contract_settings() {
        $settings = array("contract_prefix", "contract_color", "send_contract_bcc_to", "initial_number_of_the_contract", "add_signature_option_on_accepting_contract", "default_contract_template", "add_signature_option_for_team_members", "enable_contract_lock_state", "disable_contract_pdf_for_clients", "show_item_image_in_contract_item_list");

        $reload_page = false;

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);

            if ($setting === "initial_number_of_the_contract") {
                $this->Contracts_model->save_initial_number_of_contract($value);
            }
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'), "reload_page" => $reload_page));
    }

    /* load content in leads tab */

    function leads() {
        $view_data['hidden_fields_dropdown'] = $this->get_client_hidden_fields_dropdown();
        return $this->template->view("settings/leads", $view_data);
    }

    /* save lead settings */

    function save_lead_settings() {

        $settings = array("can_create_lead_from_public_form", "enable_embedded_form_to_get_leads", "after_submit_action_of_public_lead_form", "after_submit_action_of_public_lead_form_redirect_url", "hidden_fields_on_lead_embedded_form");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function proposals() {
        $proposal_info = $this->Proposals_model->get_proposal_last_id();
        $view_data["last_id"] = $proposal_info;
        $Proposal_templates_model = model("App\Models\Proposal_templates_model");
        $view_data['proposal_templates_dropdown'] = array("" => "-") + $Proposal_templates_model->get_dropdown_list(array("title"), "id");

        return $this->template->rander("settings/proposals", $view_data);
    }

    function save_proposal_settings() {
        $settings = array("proposal_prefix", "proposal_color", "send_proposal_bcc_to", "initial_number_of_the_proposal", "add_signature_option_on_accepting_proposal", "default_proposal_template", "enable_proposal_lock_state", "enable_comments_on_proposals", "show_most_recent_proposal_comments_at_the_top", "disable_proposal_pdf_for_clients", "show_item_image_in_proposal_item_list");
        $reload_page = false;

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);

            if ($setting === "initial_number_of_the_proposal") {
                $this->Proposals_model->save_initial_number_of_proposal($value);
            }
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'), "reload_page" => $reload_page));
    }

    function localization() {
        $tzlist = \DateTimeZone::listIdentifiers();
        $view_data['timezone_dropdown'] = array();
        foreach ($tzlist as $zone) {
            $view_data['timezone_dropdown'][$zone] = $zone;
        }

        $view_data['language_dropdown'] = get_language_list();

        $view_data["currency_dropdown"] = get_international_currency_code_dropdown();
        return $this->template->rander("settings/localization", $view_data);
    }

    /* save localization settings */

    function save_localization_settings() {

        $settings = array("language", "timezone", "date_format", "time_format", "first_day_of_week", "weekends", "default_currency", "currency_symbol", "currency_position", "decimal_separator", "no_of_decimals", "conversion_rate_currency");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting === "conversion_rate_currency") {
                $conversion_rates = $this->request->getPost("conversion_rate");
                $value = $this->prepare_conversion_rates($value, $conversion_rates);
                $setting = "conversion_rate";
            }

            if ($setting === "currency_symbol") {
                $value = remove_quotations($value);
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'))); // show localization settings success response
    }

    private function prepare_conversion_rates($conversion_rate_currencies, $conversion_rates) {
        $conversion_rate = array();

        if ($conversion_rate_currencies) {
            foreach ($conversion_rate_currencies as $key => $conversion_rate_currency) {
                if (get_array_value($conversion_rates, $key)) {
                    $conversion_rate[$conversion_rate_currency] = unformat_currency(get_array_value($conversion_rates, $key));
                }
            }
        }

        return serialize($conversion_rate);
    }

    function store() {
        $order_statuses_dropdown = array("" => "-");
        $store_statuses = $this->Order_status_model->get_details()->getResult();
        foreach ($store_statuses as $store_status) {
            $order_statuses_dropdown[$store_status->id] = $store_status->title;
        }

        $view_data['order_statuses_dropdown'] = $order_statuses_dropdown;

        //featured items can be picked from the store items (available in the client portal)
        $store_items_dropdown = array();
        $store_items = array();
        foreach ($this->Items_model->get_details(array("show_in_client_portal" => 1))->getResult() as $item) {
            $store_items_dropdown[] = array("id" => $item->id, "text" => $item->title);
            $store_items[$item->id] = $item;
        }

        $featured_items = array();
        foreach (Store_manager::get_featured_item_ids() as $item_id) {
            if (isset($store_items[$item_id])) {
                $featured_items[] = $store_items[$item_id];
            }
        }

        $view_data['store_items_dropdown'] = $store_items_dropdown;
        $view_data['featured_items'] = $featured_items;

        return $this->template->rander("settings/store", $view_data);
    }

    function save_store_settings() {
        $settings = array("visitors_can_see_store_before_login", "payment_flow", "accept_order_before_login", "order_status_after_payment", "store_item_view", "enable_store_item_comments", "enable_store_item_reviews", "store_image_ratio", "store_page_button", "store_item_details_info", "store_banner_type", "store_banner_html", "store_banner_width", "show_store_item_sales_count", "store_grid_columns", "show_store_items_by_category", "enable_store_wishlist");

        $visitors_can_see_store_before_login = $this->request->getPost("visitors_can_see_store_before_login");
        $payment_flow = $this->request->getPost("payment_flow");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            if ($setting === "accept_order_before_login" && !($visitors_can_see_store_before_login && !$payment_flow)) {
                $value = "";
            }

            if ($setting === "store_item_view" && $value !== "page") {
                $value = ""; //modal
            }

            if ($setting === "store_image_ratio" && ($value === "16:9" || !array_key_exists($value, \App\Libraries\Store_manager::get_image_ratios()))) {
                $value = ""; //16:9
            }

            if ($setting === "store_page_button" && $value !== "buy_now") {
                $value = ""; //add to cart
            }

            if ($setting === "store_banner_type" && !in_array($value, array("html", "none"))) {
                $value = ""; //image
            }

            if ($setting === "store_grid_columns" && $value !== "3") {
                $value = ""; //4 columns
            }

            if ($setting === "store_banner_width" && $value !== "full") {
                $value = ""; //same width as the items
            }

            //comments and reviews are shown on the item details page only
            if (($setting === "enable_store_item_comments" || $setting === "enable_store_item_reviews") && $this->request->getPost("store_item_view") !== "page") {
                $value = "";
            }

            if ($setting === "store_banner_html") {
                $value = Store_manager::clean_banner_html($value); //keeps the <style> tags
            } else {
                $value = $this->_clean_setting_value($setting, $value);
            }
            $this->Settings_model->save_setting($setting, $value);
        }

        //the checkbox shows "enabled", the setting keeps "disabled" so the note stays on when it's not saved yet
        $this->Settings_model->save_setting("disable_order_note", $this->request->getPost("enable_order_note") ? "" : "1");

        $this->_save_store_checkout_pause_settings();

        $this->Settings_model->save_setting("enable_store_featured_items", $this->request->getPost("enable_store_featured_items") ? "1" : "");
        $featured_item_ids = $this->request->getPost("store_featured_items");
        $featured_item_ids = is_array($featured_item_ids) ? array_unique(array_filter(array_map("intval", $featured_item_ids))) : array();
        $this->Settings_model->save_setting("store_featured_items", implode(",", $featured_item_ids));

        //save banner image
        $files_data = move_files_from_temp_dir_to_permanent_dir(get_setting("timeline_file_path"), "store");
        $unserialize_files_data = unserialize($files_data);
        $banner_image_on_public_store = get_array_value($unserialize_files_data, 0);
        if ($banner_image_on_public_store) {
            delete_app_files(get_setting("timeline_file_path"), get_system_files_setting_value("banner_image_on_public_store"));
            $this->Settings_model->save_setting("banner_image_on_public_store", serialize($banner_image_on_public_store));
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    //pause the store checkout for clients and visitors (maintenance), optionally until a time (saved as UTC)
    private function _save_store_checkout_pause_settings() {
        $this->Settings_model->save_setting("store_checkout_paused", $this->request->getPost("store_checkout_paused") ? "1" : "");

        $paused_until = "";
        $date = (string) $this->request->getPost("store_checkout_paused_until_date");
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $time = trim((string) $this->request->getPost("store_checkout_paused_until_time"));
            if ($time && get_setting("time_format") != "24_hours") {
                $time = convert_time_to_24hours_format($time);
            }

            $time = preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $time) ? $time : "00:00";
            $local_date_time = $date . " " . $time;
            if (strtotime($local_date_time)) {
                $paused_until = convert_date_local_to_utc(date("Y-m-d H:i:s", strtotime($local_date_time)));
            }
        }
        $this->Settings_model->save_setting("store_checkout_paused_until", $paused_until);

        $message = mb_substr(trim((string) $this->request->getPost("store_checkout_paused_message")), 0, 1000);
        $this->Settings_model->save_setting("store_checkout_paused_message", $this->_clean_setting_value("store_checkout_paused_message", $message));
    }

    function subscriptions() {
        $last_subscription_id = $this->Subscriptions_model->get_last_subscription_id();

        $view_data["last_id"] = $last_subscription_id;

        $stripe_payment_method = $this->Payment_methods_model->get_oneline_payment_method("stripe");
        $view_data["stripe_payment_method_enabled"] = $stripe_payment_method->available_on_invoice ? true : false;

        return $this->template->rander("settings/subscriptions/index", $view_data);
    }

    function save_subscription_settings() {
        $settings = array("subscription_prefix", "initial_number_of_the_subscription", "enable_stripe_subscription", "webhook_listener_link_of_stripe_subscription");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (is_null($value)) {
                $value = "";
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);

            if ($setting === "initial_number_of_the_subscription") {
                $this->Subscriptions_model->save_initial_number_of_subscription($value);
            }
        }

        if ($this->request->getPost("enable_stripe_subscription")) {
            $webhook_listener_link_of_stripe_subscription = $this->request->getPost("webhook_listener_link_of_stripe_subscription");
            $this->save_stripe_webhook($webhook_listener_link_of_stripe_subscription);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    private function save_stripe_webhook($webhook_listener_link_of_stripe_subscription) {
        //create webhook in stripe
        if (!$webhook_listener_link_of_stripe_subscription) {
            return false;
        }

        $Stripe = new Stripe();
        $stripe_webhook_id = get_setting("stripe_webhook_id");
        $create_new_webhook = true;

        if ($stripe_webhook_id) {
            try {
                $Stripe->update_webhook($stripe_webhook_id, $webhook_listener_link_of_stripe_subscription);
                $create_new_webhook = false; //if webhook id not found or any error raised, try creating new webhook
            } catch (\Exception $ex) {
            }
        }

        if ($create_new_webhook) {
            try {
                $stripe_webhook_id = $Stripe->create_webhook($webhook_listener_link_of_stripe_subscription)->id;
                $this->Settings_model->save_setting("stripe_webhook_id", $stripe_webhook_id);
            } catch (\Exception $ex) {
                echo json_encode(array("success" => false, 'message' => $ex->getMessage()));
                return false;
            }
        }
    }

    function pwa() {
        return $this->template->view("settings/pwa/index");
    }

    function save_pwa_settings() {
        $pwa_theme_color = $this->request->getPost("pwa_theme_color") ? $this->request->getPost("pwa_theme_color") : "";
        $this->Settings_model->save_setting("pwa_theme_color", clean_data($pwa_theme_color));

        $pwa_icon = $this->request->getPost("pwa_icon") ? $this->request->getPost("pwa_icon") : "";
        $pwa_icon = get_valid_image_data_uri(str_replace("~", ":", $pwa_icon));
        if ($pwa_icon) {
            $pwa_icon = serialize(move_temp_file("pwa_icon.png", get_setting("system_file_path") . "pwa/", "", $pwa_icon, "", "", false, 0, true));

            //delete old file
            delete_app_files(get_setting("system_file_path") . "pwa/", get_system_files_setting_value("pwa_icon"));

            $this->Settings_model->save_setting("pwa_icon", $pwa_icon);
        }

        $reload_page = false;

        if ($_FILES) {
            $files = array("pwa_icon_file");

            foreach ($files as $file) {
                $file_data = get_array_value($_FILES, $file);

                if (!($file_data && is_array($file_data) && count($file_data))) {
                    continue;
                }

                $file_name = get_array_value($file_data, "tmp_name");
                $file_size = get_array_value($file_data, "size");
                if (!$file_name) {
                    continue;
                }

                $new_file_name = "pwa_icon.png";
                $setting_name = "pwa_icon";

                $pwa_icon = serialize(move_temp_file($new_file_name, get_setting("system_file_path") . "pwa/", "", $file_name, "", "", false, $file_size, true));
                //delete old file
                delete_app_files(get_setting("system_file_path") . "pwa/", get_system_files_setting_value($setting_name));
                $this->Settings_model->save_setting($setting_name, $pwa_icon);
            }

            $reload_page = true;
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated'), 'reload_page' => $reload_page));
    }

    /* load content in tinymce tab */

    function tinymce() {
        return $this->template->view("settings/integration/tinymce");
    }

    /* save tinymce settings */

    function save_tinymce_settings() {

        $settings = array("enable_tinymce", "tinymce_api_key");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if (!is_null($value)) {
                $value = remove_quotations($value);
            } else {
                $value = "";
            }

            if ($setting == "enable_tinymce") {
                if ($value) {
                    $this->Settings_model->save_setting("rich_text_editor_name", "tinymce");
                } else {
                    $this->Settings_model->save_setting("rich_text_editor_name", "");
                }
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function chatgpt() {
        return $this->template->rander("settings/ai_assistant/chatgpt");
    }

    function save_chatgpt_settings() {
        $settings = array("enable_chatgpt", "chatgpt_api_key");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);
            if (!is_null($value)) {
                $value = remove_quotations($value);
            } else {
                $value = "";
            }

            if ($setting == "chatgpt_api_key") {
                $chatgpt_api_key = get_setting("chatgpt_api_key");

                if ($value === "******") {
                    $value = $chatgpt_api_key;
                } else {
                    $value = encode_id($value, "chatgpt_api_key");
                }

                //if user change the api key, flag chatgpt as unauthorized
                if (get_setting("chatgpt_authorized") && $chatgpt_api_key != $value) {
                    $this->Settings_model->save_setting("chatgpt_authorized", "0");
                }
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function authorize_chatgpt() {
        $ChatGPT = new \App\Libraries\ChatGPT();

        if ($ChatGPT->validate_api_key()) {
            $this->Settings_model->save_setting("chatgpt_authorized", "1");
        } else {
            $this->Settings_model->save_setting("chatgpt_authorized", "0");
            $this->session->setFlashdata("error_message", app_lang("chatgpt_error_credentials_message"));
        }

        app_redirect("settings/chatgpt");
    }

    function save_details_page_layout_settings() {
        $setting_name = "details_page_layout";
        $context = $this->request->getPost("context");
        $value = $this->request->getPost("value");

        $context = clean_data($context);
        $value = clean_data($value);

        $existing_value = $this->Settings_model->get_setting($setting_name);

        $settings_array = [];
        if ($existing_value) {
            $settings_array = unserialize($existing_value);
            if (!is_array($settings_array)) {
                $settings_array = [];
            }
        }

        $settings_array[$context] = $value;

        $this->Settings_model->save_setting($setting_name, serialize($settings_array));

        echo json_encode(["success" => true, "message" => app_lang("settings_updated")]);
    }


    function save_item_purchase_code() {

        $item_purchase_code = $this->request->getPost("item_purchase_code");
        if ($item_purchase_code !== "******") {
            $this->Settings_model->save_setting("item_purchase_code", clean_data($item_purchase_code));
            $this->Settings_model->save_setting("disable_installation", "");
        }

        echo json_encode(["success" => true, "message" => app_lang("settings_updated")]);
    }

    function reminders() {
        $view_data["reminder_info"] = $this->Reminder_settings_model->get_details(array("context" => "reminder", "reminder_event" => "early_reminder"))->getRow();
        return $this->template->rander("settings/reminders", $view_data);
    }

    function save_reminders_settings() {
        $reminder_1 = $this->request->getPost("send_early_reminder_of_reminders_before");

        $data = array(
            "context" => "reminder",
            "reminder_event" => "early_reminder",
            "reminder1" => $reminder_1
        );

        $reminder_info = $this->Reminder_settings_model->get_details(array("context" => "reminder", "reminder_event" => "early_reminder"))->getRow();

        if ($reminder_info) {
            $data = clean_data($data);
            $this->Reminder_settings_model->ci_save($data, $reminder_info->id);
        } else if ($reminder_1) {
            $data = clean_data($data);
            $this->Reminder_settings_model->ci_save($data);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function ai_assistant_general() {
        return $this->template->rander("settings/ai_assistant/general");
    }

    function save_ai_assistant_general_settings() {
        $settings = array_merge(array(
            "quick_assistant" => "quick_assistant_ai_agent",
            "ticket_assistant" => "ticket_assistant_ai_agents",
            "ai_chatbox" => "ai_chatbox_agents"
        ), $this->_get_ai_feature_settings());

        foreach ($settings as $key => $setting) {
            $value = $this->request->getPost($key);
            if (!$value) {
                // remove the corresponding setting
                $this->Settings_model->save_setting($setting, "");
            }
        }

        //client and public chat: one switch for both agent lists
        if (!$this->request->getPost("ai_customer_chat")) {
            $this->Settings_model->save_setting("ai_client_chat_agents", "");
            $this->Settings_model->save_setting("ai_public_chat_agents", "");
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function ai_customer_chat_settings_modal_form() {
        $AI_agents_model = model("App\Models\AI_agents_model");
        $view_data["agents_dropdown"] = json_encode($AI_agents_model->get_id_and_text_dropdown(array("title"), array("status" => "active", "deleted" => 0)));
        $view_data["members_dropdown"] = json_encode($this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), array("deleted" => 0, "status" => "active", "user_type" => "staff")));
        $view_data["ticket_types_dropdown"] = array("" => "-") + model("App\Models\Ticket_types_model")->get_dropdown_list(array("title"), "id", array("deleted" => 0));

        return $this->template->view("settings/ai_assistant/ai_customer_chat_settings_modal_form", $view_data);
    }

    function save_ai_customer_chat_settings() {
        $id_list_settings = array("ai_client_chat_agents", "ai_public_chat_agents", "ai_customer_chat_reviewers");
        $id_settings = array("ai_customer_chat_ticket_type_id", "ai_customer_chat_transfer_to");
        $switch_settings = array("ai_customer_chat_fallback_kb", "ai_customer_chat_fallback_ticket", "ai_customer_chat_fallback_transfer", "ai_customer_chat_transfer_client_chats_to_manager");

        //a chat type switched off keeps no agents; switched on needs agents
        $chat_type_switches = array("ai_client_chat" => "ai_client_chat_agents", "ai_public_chat" => "ai_public_chat_agents");
        $agents_of_type = array();
        foreach ($chat_type_switches as $switch => $setting) {
            $agents_of_type[$setting] = $this->request->getPost($switch) ? (string) $this->request->getPost($setting) : "";
            if ($this->request->getPost($switch) && !$agents_of_type[$setting]) {
                echo json_encode(array("success" => false, "message" => app_lang("ai_customer_chat_select_agents_for_type")));
                return;
            }
        }

        if (!$agents_of_type["ai_client_chat_agents"] && !$agents_of_type["ai_public_chat_agents"]) {
            echo json_encode(array("success" => false, "message" => app_lang("ai_customer_chat_select_agents")));
            return;
        }

        if ($this->request->getPost("ai_customer_chat_fallback_transfer") && !$this->request->getPost("ai_customer_chat_transfer_to")) {
            echo json_encode(array("success" => false, "message" => app_lang("ai_customer_chat_select_transfer_to")));
            return;
        }

        foreach ($id_list_settings as $setting) {
            $value = array_key_exists($setting, $agents_of_type) ? $agents_of_type[$setting] : (string) $this->request->getPost($setting);
            $ids = array_filter(array_map("intval", explode(",", $value)));
            $this->Settings_model->save_setting($setting, implode(",", array_unique($ids)));
        }

        foreach ($id_settings as $setting) {
            $this->Settings_model->save_setting($setting, (int) $this->request->getPost($setting) ?: "");
        }

        foreach ($switch_settings as $setting) {
            $this->Settings_model->save_setting($setting, $this->request->getPost($setting) ? "1" : "");
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function quick_assistant_settings_modal_form() {
        $AI_agents_model = model("App\Models\AI_agents_model");
        $agents_dropdown = $AI_agents_model->get_id_and_text_dropdown(array("title"), array("status" => "active"));

        $view_data["agents_dropdown"] = json_encode($agents_dropdown);

        return $this->template->view("settings/ai_assistant/quick_assistant_settings_modal_form", $view_data);
    }

    function save_quick_assistant_settings() {

        $settings = array(
            "quick_assistant_ai_agent" => "quick_assistant_ai_agent",
            "ai_system_prompt_for_summarize" => "ai_system_prompt_for_summarize",
            "ai_system_prompt_for_improve" => "ai_system_prompt_for_improve",
            "ai_system_prompt_for_describe" => "ai_system_prompt_for_describe",
            "ai_system_prompt_for_key_points" => "ai_system_prompt_for_key_points"
        );

        foreach ($settings as $key => $setting) {
            $value = $this->request->getPost($key);
            if (!$value) {
                $value = "";
            }
            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function ticket_assistant_settings_modal_form() {
        $AI_agents_model = model("App\Models\AI_agents_model");
        $agents_dropdown = $AI_agents_model->get_id_and_text_dropdown(array("title"), array("status" => "active"));

        $view_data["agents_dropdown"] = json_encode($agents_dropdown);
        return $this->template->view("settings/ai_assistant/ticket_assistant_settings_modal_form", $view_data);
    }

    function save_ticket_assistant_settings() {
        $ticket_assistant_ai_agents = $this->request->getPost("ticket_assistant_ai_agents");
        $this->Settings_model->save_setting("ticket_assistant_ai_agents", clean_data($ticket_assistant_ai_agents));

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    // the ai features which use one agent: feature => setting of the agent id
    private function _get_ai_feature_settings() {
        return array(
            "ticket_triage" => "ai_ticket_triage_agent",
            "receipt_scan" => "ai_receipt_scan_agent"
        );
    }

    function ai_feature_settings_modal_form($feature = "") {
        $setting_name = get_array_value($this->_get_ai_feature_settings(), $feature);
        if (!$setting_name) {
            show_404();
        }

        $view_data["agents_dropdown"] = json_encode(array_values($this->_get_ai_feature_agents_dropdown($feature)));
        $view_data["feature"] = $feature;
        $view_data["setting_name"] = $setting_name;
        return $this->template->view("settings/ai_assistant/ai_feature_settings_modal_form", $view_data);
    }

    function save_ai_feature_settings() {
        $this->validate_submitted_data(array(
            "feature" => "required",
            "agent_id" => "required|numeric"
        ));

        $setting_name = get_array_value($this->_get_ai_feature_settings(), $this->request->getPost("feature"));
        if (!$setting_name) {
            show_404();
        }

        $agent_id = $this->request->getPost("agent_id");
        if (!get_array_value($this->_get_ai_feature_agents_dropdown($this->request->getPost("feature")), $agent_id)) {
            echo json_encode(array("success" => false, 'message' => app_lang('ai_feature_agent_not_suitable')));
            return false;
        }

        $this->Settings_model->save_setting($setting_name, $agent_id);
        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    // the active agents which can do the feature: the receipt scan needs a model which reads images and pdf
    private function _get_ai_feature_agents_dropdown($feature) {
        $AI_agents_model = model("App\Models\AI_agents_model");
        $agents = $AI_agents_model->get_all_where(array("status" => "active", "deleted" => 0), 0, 0, "title")->getResult();
        $AI_assistant = $feature === "receipt_scan" ? new \App\Libraries\AI_assistant() : null;

        $dropdown = array();
        foreach ($agents as $agent) {
            if (!$AI_assistant || $AI_assistant->can_agent_read_file($agent)) {
                $dropdown[$agent->id] = array("id" => $agent->id, "text" => $agent->title);
            }
        }

        return $dropdown;
    }

    function ai_chatbox_settings_modal_form() {
        $AI_agents_model = model("App\Models\AI_agents_model");
        $agents_dropdown = $AI_agents_model->get_id_and_text_dropdown(array("title"), array("status" => "active"));

        $view_data["agents_dropdown"] = json_encode($agents_dropdown);
        return $this->template->view("settings/ai_assistant/ai_chatbox_settings_modal_form", $view_data);
    }

    function save_ai_chatbox_settings() {
        $ai_chatbox_agents = $this->request->getPost("ai_chatbox_agents");
        $this->Settings_model->save_setting("ai_chatbox_agents", clean_data($ai_chatbox_agents));

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function gemini() {
        return $this->template->rander("settings/ai_assistant/gemini");
    }

    function save_gemini_settings() {
        $settings = array("enable_gemini", "gemini_api_key");
        $gemini_api_key = get_setting("gemini_api_key");

        foreach ($settings as $setting) {
            $value = $this->request->getPost($setting);

            if (is_null($value)) {
                $value = "";
            }

            if ($setting == "gemini_api_key") {
                if ($value === "******") {
                    $value = $gemini_api_key;
                } else {
                    $value = encode_id($value, "gemini_api_key");
                }

                // If user changes the API key, flag Gemini as unauthorized
                if (get_setting("gemini_authorized") && $gemini_api_key != $value) {
                    $this->Settings_model->save_setting("gemini_authorized", "0");
                }
            }

            $value = $this->_clean_setting_value($setting, $value);
            $this->Settings_model->save_setting($setting, $value);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('settings_updated')));
    }

    function authorize_gemini() {

        // Send a test request to verify the API key
        $gemini = new \App\Libraries\Gemini();
        $response = $gemini->get_embedding("test");

        if ($response) {
            $this->Settings_model->save_setting("gemini_authorized", "1");
        } else {
            $this->Settings_model->save_setting("gemini_authorized", "0");
            $this->session->setFlashdata("error_message", app_lang("gemini_error_credentials_message"));
        }

        app_redirect("settings/gemini");
    }
}

/* End of file Settings.php */
/* Location: ./app/Controllers/Settings.php */
