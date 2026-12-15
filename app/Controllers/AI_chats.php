<?php

namespace App\Controllers;

use App\Libraries\AI_chatbox;

//the team's review of the client and public AI chats: reply, transfer, close, ticket, feedback for the agent
//admins and the selected reviewers see every chat, other team members see the chats transferred to them
class AI_chats extends Security_Controller {

    private $AI_chatbox;
    private $AI_chats_model;

    function __construct() {
        parent::__construct();
        $this->access_only_team_members();

        $this->AI_chatbox = new AI_chatbox();
        $this->AI_chats_model = model("App\Models\AI_chats_model");
    }

    private function _can_review_all() {
        return AI_chatbox::can_review_all_chats($this->login_user);
    }

    private function _validate_list_access() {
        if (!AI_chatbox::can_access_chat_review($this->login_user)) {
            app_redirect("forbidden");
        }
    }

    //customer chat (client/public) the login user can see
    private function _get_chat_info($chat_id) {
        $chat_info = $this->AI_chatbox->get_chat_info($chat_id);
        if (!($chat_info && AI_chatbox::is_customer_chat_type($chat_info->chat_type) && AI_chatbox::can_view_customer_chat($this->login_user, $chat_info))) {
            show_404();
        }

        return $chat_info;
    }

    //the list is in the messages page
    function index() {
        app_redirect("messages/ai_chats");
    }

    function list_data() {
        $this->_validate_list_access();

        $options = array(
            "status" => $this->request->getPost("status"),
            "chat_type" => $this->request->getPost("chat_type"),
            "ai_agent_id" => $this->request->getPost("ai_agent_id")
        );

        //only admins and reviewers can filter by another assignee
        $options["assigned_to"] = $this->_can_review_all() ? $this->request->getPost("assigned_to") : $this->login_user->id;

        $result = array();
        foreach ($this->AI_chats_model->get_customer_chats($options)->getResult() as $data) {
            $result[] = $this->_make_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    //same row as the messages list
    private function _make_row($data) {
        $avatar = "<span class='avatar avatar-xs'><img src='" . get_avatar($data->created_by ? $data->customer_image : "") . "' alt='...' /></span>";
        $customer_info = $data->created_by ? esc($data->company_name) : app_lang("visitor");

        //transferred chat waiting for the team's reply
        $waiting = ($data->status === "transferred" && $data->customer_wrote_last) ? "unread" : "";

        $row = "<div class='message-row ai-chat-row $waiting' data-ai_chat_id='$data->id' data-index='$data->id'><div class='d-flex'><div class='flex-shrink-0'>$avatar</div>
                    <div class='w-100 ps-3'>
                        <div class='mb5 d-flex'>
                            <span class='flex-grow-1 text-truncate'><strong>" . $this->_get_customer_name($data) . "</strong> <span class='text-off'>$customer_info</span></span>
                            <span class='text-off time text-nowrap ms-2'>" . format_to_time_ago($data->last_activity_at) . "</span>
                        </div>
                        <div class='d-flex align-items-center'>
                            <span class='flex-grow-1 text-truncate'>" . esc($data->title) . "</span>
                            " . $this->_get_status_badge($data->status) . "
                        </div>
                        <div class='text-off'><i data-feather='cpu' class='icon-14'></i> " . esc($data->ai_agent_name) . ($data->assigned_to ? " · <i data-feather='user' class='icon-14'></i> " . esc($data->assigned_to_user) : "") . "</div>
                    </div></div></div>";

        return array(
            $row,
            $data->last_activity_at,
            $waiting
        );
    }

    private function _get_customer_name($data) {
        if ($data->created_by) {
            return esc($data->customer_name);
        }

        $visitor_name = get_array_value($this->AI_chatbox->get_visitor_info($data), "name");
        return $visitor_name ? esc($visitor_name) : app_lang("visitor") . " #" . $data->id;
    }

    private function _get_status_badge($status) {
        $classes = array("active" => "bg-info", "transferred" => "bg-warning", "closed" => "bg-secondary");
        return "<span class='badge " . get_array_value($classes, $status) . "'>" . app_lang("ai_chat_status_" . $status) . "</span>";
    }

    //chat details in the messages page
    function view($chat_id = 0) {
        validate_numeric_value($chat_id);
        if (!$this->request->isAJAX()) {
            app_redirect("messages/ai_chats/" . $chat_id);
        }

        $chat_info = $this->_get_chat_info($chat_id);
        $chat_row = $this->AI_chats_model->get_customer_chats(array("id" => $chat_info->id))->getRow();

        $view_data["chat_info"] = $chat_info;
        $view_data["chat_row"] = $chat_row;
        $view_data["customer_name"] = $this->_get_customer_name($chat_row);
        $view_data["visitor_info"] = $this->AI_chatbox->get_visitor_info($chat_info);
        $view_data["status_badge"] = $this->_get_status_badge($chat_info->status);
        $view_data["can_give_feedback"] = $this->_can_review_all();
        $view_data["can_create_ticket"] = get_setting("module_ticket") && ($chat_info->chat_type === "client" || get_array_value($view_data["visitor_info"], "email"));
        $view_data["messages_html"] = $this->AI_chatbox->render_messages($chat_info, "team", 0, 0, $view_data["can_give_feedback"]);
        $view_data["can_delete"] = $this->login_user->is_admin;

        $this->_set_viewing($chat_info, true, true);

        echo json_encode(array("success" => true, "data" => $this->template->view("ai_chats/details", $view_data), "row" => $this->_make_row($chat_row)));
    }

    function transfer_modal_form() {
        $this->validate_submitted_data(array("chat_id" => "required|numeric"));

        $view_data["chat_info"] = $this->_get_chat_info($this->request->getPost("chat_id"));
        $view_data["members_dropdown"] = json_encode($this->Users_model->get_id_and_text_dropdown(array("first_name", "last_name"), array("deleted" => 0, "status" => "active", "user_type" => "staff")));

        return $this->template->view("ai_chats/transfer_modal_form", $view_data);
    }

    //review page auto refresh (polling, or on a pusher event): new messages of the open chat + whether the list changed
    function updates() {
        $this->_validate_list_access();
        $this->validate_submitted_data(array(
            "chat_id" => "numeric",
            "last_message_id" => "numeric"
        ));

        $assigned_to = $this->_can_review_all() ? 0 : $this->login_user->id;
        $result = array("list_signature" => $this->AI_chats_model->get_customer_chats_signature($assigned_to));

        $chat_id = $this->request->getPost("chat_id");
        if ($chat_id) {
            $chat_info = $this->AI_chatbox->get_chat_info($chat_id);
            if ($chat_info && AI_chatbox::is_customer_chat_type($chat_info->chat_type) && AI_chatbox::can_view_customer_chat($this->login_user, $chat_info)) {
                $result["html"] = $this->AI_chatbox->render_messages($chat_info, "team", $this->request->getPost("last_message_id"), 0, $this->_can_review_all());
                $result["status"] = $chat_info->status;
                $result["assigned_to"] = $chat_info->assigned_to;

                //the open chat while the page is visible (heartbeat), 0 = not visible now
                $viewing = $this->request->getPost("viewing");
                if ($viewing !== null && $viewing !== "") {
                    $this->_set_viewing($chat_info, $viewing === "1", $this->request->getPost("mark_read") === "1");
                }
            } else {
                $result["chat_removed"] = true; //deleted or not accessible any more
            }
        }

        echo json_encode($result);
    }

    //the open chat is closed/hidden on the review page (also sent with sendBeacon on page leave)
    function leave() {
        $this->validate_submitted_data(array("chat_id" => "required|numeric"));
        AI_chatbox::set_chat_viewer($this->request->getPost("chat_id"), $this->login_user->id, false);
        echo json_encode(array("success" => true));
    }

    //who has the chat open gets no notification/push for it (AI_chatbox::skip_notification_for_user); its notifications are read
    private function _set_viewing($chat_info, $viewing, $mark_read = false) {
        AI_chatbox::set_chat_viewer($chat_info->id, $this->login_user->id, $viewing);
        if ($viewing && $mark_read) {
            $this->Notifications_model->set_notification_status_as_read(0, $this->login_user->id, array("context" => "ai_chat", "context_id" => $chat_info->id));
        }
    }

    //a team member's reply takes the chat over from the ai
    function save_reply() {
        $this->validate_submitted_data(array(
            "chat_id" => "required|numeric",
            "message" => "required",
            "last_message_id" => "numeric"
        ));

        $chat_info = $this->_get_chat_info($this->request->getPost("chat_id"));
        if ($chat_info->status !== "transferred") {
            $chat_data = array("status" => "transferred", "assigned_to" => $chat_info->assigned_to ? $chat_info->assigned_to : $this->login_user->id);
            $this->AI_chats_model->ci_save($chat_data, $chat_info->id);
        }

        $this->AI_chatbox->add_team_member_message($chat_info, $this->login_user->id, $this->request->getPost("message"));
        $this->_set_viewing($chat_info, true);
        echo json_encode(array(
            "success" => true,
            "html" => $this->AI_chatbox->render_messages($chat_info, "team", $this->request->getPost("last_message_id"), 0, $this->_can_review_all())
        ));
    }

    function assign() {
        $this->validate_submitted_data(array(
            "chat_id" => "required|numeric",
            "assigned_to" => "required|numeric"
        ));

        $chat_info = $this->_get_chat_info($this->request->getPost("chat_id"));

        //the assignee can pass the chat on, reviewers can assign any chat
        if (!$this->AI_chatbox->transfer_chat($chat_info, $this->request->getPost("assigned_to"), $this->login_user->id)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
    }

    //active = back to the ai, closed = done
    //admins only: the whole chat
    function delete() {
        $this->validate_submitted_data(array("id" => "required|numeric"));
        if (!$this->login_user->is_admin) {
            app_redirect("forbidden");
        }

        $chat_info = $this->_get_chat_info($this->request->getPost("id"));
        if ($this->AI_chats_model->delete($chat_info->id)) {
            echo json_encode(array("success" => true, "id" => $chat_info->id));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
        }
    }

    function set_status() {
        $this->validate_submitted_data(array(
            "chat_id" => "required|numeric",
            "status" => "required"
        ));

        $status = $this->request->getPost("status");
        if (!in_array($status, array("active", "closed"))) {
            show_404();
        }

        $chat_info = $this->_get_chat_info($this->request->getPost("chat_id"));
        $this->AI_chatbox->set_status($chat_info, $status, $this->login_user->id);
        echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
    }

    function create_ticket() {
        $this->validate_submitted_data(array("chat_id" => "required|numeric"));

        $chat_info = $this->_get_chat_info($this->request->getPost("chat_id"));
        $ticket_id = get_setting("module_ticket") ? $this->AI_chatbox->create_ticket($chat_info) : false;
        if (!$ticket_id) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        echo json_encode(array("success" => true, "message" => app_lang("record_saved"), "ticket_url" => get_uri("tickets/view/" . $ticket_id)));
    }

    //a better answer of an agent's reply, saved as the agent's training data
    function feedback_modal_form() {
        $this->validate_submitted_data(array(
            "chat_id" => "required|numeric",
            "message_id" => "required|numeric"
        ));

        if (!$this->_can_review_all()) {
            app_redirect("forbidden");
        }

        $chat_info = $this->_get_chat_info($this->request->getPost("chat_id"));
        $message_id = $this->request->getPost("message_id");

        //the question = the customer's last message before the answer,
        //the answer = a team member's reply to that question if there is one, else the agent's answer
        $question = "";
        $answer = "";
        $answer_found = false;
        $messages = model("App\Models\AI_chat_messages_model")->get_details(array("chat_id" => $chat_info->id, "limit" => 500))->result;
        foreach ($messages as $message) {
            $is_customer_message = $this->AI_chatbox->is_customer_message($chat_info, $message);

            if ($answer_found) {
                if ($is_customer_message) {
                    break;
                }

                if (!$message->ai_agent_id) {
                    $answer = $message->message; //team member's reply
                    break;
                }
            } else if ($message->id == $message_id) {
                $answer = $message->message;
                $answer_found = true;
            } else if ($is_customer_message) {
                $question = $message->message;
            }
        }

        $view_data["chat_info"] = $chat_info;
        $view_data["question"] = $question;
        $view_data["answer"] = $answer;
        $view_data["agent_info"] = model("App\Models\AI_agents_model")->get_one($chat_info->ai_agent_id);

        return $this->template->view("ai_chats/feedback_modal_form", $view_data);
    }

    function save_feedback() {
        $this->validate_submitted_data(array(
            "chat_id" => "required|numeric",
            "prompt" => "required",
            "response" => "required"
        ));

        if (!$this->_can_review_all()) {
            app_redirect("forbidden");
        }

        $chat_info = $this->_get_chat_info($this->request->getPost("chat_id"));
        $result = $this->AI_chatbox->save_feedback_as_training_data($chat_info->ai_agent_id, $this->request->getPost("prompt"), $this->request->getPost("response"), $this->login_user->id);
        if (!$result) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        echo json_encode(array("success" => true, "message" => $result["trained"] ? app_lang("ai_chat_feedback_trained") : app_lang("ai_chat_feedback_saved_not_trained")));
    }
}
