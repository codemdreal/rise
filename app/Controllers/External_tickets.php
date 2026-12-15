<?php

namespace App\Controllers;

use App\Libraries\ReCAPTCHA;

class External_tickets extends App_Controller {

    function __construct() {
        parent::__construct();
    }

    function index() { //embedded
        if (!get_setting("enable_embedded_form_to_get_tickets")) {
            show_404();
        }

        $view_data['topbar'] = false;
        $view_data['left_menu'] = false;

        $view_data["form_data"] = get_ticket_embedded_form_view_data(array(
            "show_title" => $this->request->getGet("hide_title") == "1" ? false : true,
            "ticket_type_id" => (int) $this->request->getGet("ticket_type_id"),
            "autofocus" => true
        ));

        return $this->template->rander("external_tickets/index", $view_data);
    }

    //save external ticket
    function save() {
        if (!get_setting("enable_embedded_form_to_get_tickets")) {
            show_404();
        }

        //honeypot: the field is hidden from people, only bots fill it. Don't tell them it failed
        if ($this->request->getPost("contact_website")) {
            echo json_encode(array("success" => true, 'message' => $this->_get_success_message()));
            return true;
        }

        $hidden_fields = get_ticket_embedded_form_hidden_fields();

        $validation_rules = array(
            "description" => "required|max_length[100000]",
            "email" => "required|valid_email|max_length[255]",
            "name" => "max_length[100]",
            "ticket_type_id" => "numeric"
        );
        if (!in_array("title", $hidden_fields)) {
            $validation_rules["title"] = "required|max_length[255]";
        }
        $this->validate_submitted_data($validation_rules);

        $description = $this->request->getPost('description');
        $title = in_array("title", $hidden_fields) ? $this->_get_title_from_description($description) : $this->request->getPost('title');
        if (!$title) {
            echo json_encode(array("success" => false, 'message' => app_lang('field_required')));
            exit();
        }

        //check if there reCaptcha is enabled
        //if reCaptcha is enabled, check the validation
        $ReCAPTCHA = new ReCAPTCHA();
        $ReCAPTCHA->validate_recaptcha();

        $now = get_current_utc_time();

        $ticket_data = array(
            "title" => $title,
            "created_at" => $now,
            "last_activity_at" => $now,
            "ticket_type_id" => get_ticket_embedded_form_ticket_type_id($this->request->getPost('ticket_type_id'))
        );

        //match with the existing client
        $email = $this->request->getPost('email');
        $contact_info = $this->Users_model->get_one_where_bound(array("email" => $email, "user_type" => "client", "deleted" => 0));

        // anyone can type a client contact's email: automations can save the ticket without linking it to the client
        $contact_email_actions = array();
        if ($contact_info->id) {
            $Ticket = new \App\Libraries\Ticket();
            $check = $Ticket->check_client_contact_email_automations(array(
                "email_address" => $email,
                "title" => $title,
                "description" => $this->request->getPost('description'),
                "ticket_source" => "ticket_form",
                "email_authentication" => "unknown"
            ));

            $contact_email_actions = $check["actions"];
            if (!$check["link_to_client"]) {
                $contact_info = $this->Users_model->get_one(0);
            }
        }

        if ($contact_info->id) {
            //created by existing client
            $ticket_data["client_id"] = $contact_info->client_id;
            $ticket_data["created_by"] = $contact_info->id;
            $ticket_data["requested_by"] = $contact_info->id;
        } else {
            //unknown client
            $ticket_data["creator_email"] = $email;
            $ticket_data["client_id"] = 0;
            $ticket_data["created_by"] = 0;
            $ticket_data["requested_by"] = 0;
            $ticket_data["creator_name"] = in_array("name", $hidden_fields) ? "" : (string) $this->request->getPost('name');
        }

        $ticket_data["client_last_activity_at"] = $now; //the sender's message (order of the compact list)
        $ticket_data = array_merge($ticket_data, get_next_display_id("ticket"));

        $ticket_data = clean_data($ticket_data);

        $ticket_id = $this->Tickets_model->ci_save($ticket_data);

        if ($ticket_id) {

            save_custom_fields("tickets", $ticket_id, 0, "client");

            //save ticket's comment
            $comment_data = array(
                "description" => $this->request->getPost('description'),
                "ticket_id" => $ticket_id,
                "created_by" => $contact_info->id ? $contact_info->id : 0,
                "created_at" => $now
            );

            $comment_data = clean_data($comment_data);

            $target_path = get_setting("timeline_file_path");
            $comment_data["files"] = in_array("attachments", $hidden_fields) ? serialize(array()) : move_files_from_temp_dir_to_permanent_dir($target_path, "ticket");

            $ticket_comment_id = $this->Ticket_comments_model->ci_save($comment_data);

            if ($ticket_id && $ticket_comment_id) {
                $Ticket = new \App\Libraries\Ticket();
                $Ticket->trigger_new_ticket_source_event("new_ticket_created_by_ticket_form", $ticket_id, $ticket_comment_id, $email);

                add_auto_reply_to_ticket($ticket_id);

                log_notification("ticket_created", array("ticket_id" => $ticket_id, "ticket_comment_id" => $ticket_comment_id, "exclude_ticket_creator" => true), $contact_info->id ? $contact_info->id : "0");

                if ($contact_email_actions) {
                    $Ticket->run_ticket_automation_actions("ticket_from_client_contact_email", $contact_email_actions, $ticket_id);
                }

                echo json_encode(array("success" => true, 'message' => $this->_get_success_message()));

                return true;
            }
        }

        echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
    }

    //the success message is plain text (shown as html by appAlert)
    private function _get_success_message() {
        $success_message = trim((string) get_setting("success_message_of_ticket_embedded_form"));
        return $success_message ? nl2br(esc($success_message)) : app_lang('ticket_submission_message');
    }

    //title of a ticket when the title field is hidden: the first words of the description
    private function _get_title_from_description($description = "") {
        $text = trim(preg_replace('/\s+/', " ", html_entity_decode(strip_tags(str_replace(array("<br", "</p>", "</div>"), array(" <br", " </p>", " </div>"), (string) $description)), ENT_QUOTES)));
        if (mb_strlen($text) > 80) {
            $text = rtrim(mb_substr($text, 0, 77)) . "...";
        }

        return $text;
    }

    function embedded_code_modal_form() {
        $embedded_code = "<iframe width='768' height='840' src='" . get_ticket_embedded_form_url() . "' frameborder='0'></iframe>";

        if (get_setting("enable_embedded_form_to_get_tickets")) {
            $view_data['embedded'] = $embedded_code;
        } else {
            $view_data['embedded'] = "Please save the settings first to see the code.";
        }


        return $this->template->view('external_tickets/embedded_code_modal_form', $view_data);
    }
}

/* End of file External_tickets.php */
/* Location: ./app/controllers/External_tickets.php */