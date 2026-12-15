<?php

namespace App\Controllers;

use App\Libraries\AI_chatbox;

//ai chat of the public visitors (no login), shown on the public pages when public chat agents are selected
//a visitor owns the chat whose encrypted id is in their cookie
class AI_public_chat extends App_Controller {

    const MAX_MESSAGE_LENGTH = 2000;
    const MAX_MESSAGES_PER_CHAT = 100; //visitor + agent messages
    const MAX_MESSAGES_PER_IP = 20; //in 10 minutes

    private $AI_chatbox;
    private $AI_agents_model;

    function __construct() {
        parent::__construct();

        $this->AI_chatbox = new AI_chatbox();
        $this->AI_agents_model = model("App\Models\AI_agents_model");
    }

    private function _check_availability() {
        //logged in users use their own chatbox
        if ($this->Users_model->login_user_id() || !$this->AI_chatbox->get_usable_agents("public")) {
            if ($this->request->isAJAX()) {
                echo "access_denied";
                exit;
            }
            show_404();
        }
    }

    //the chat panel: the visitor's chat, a new chat of the only agent, or the list of agents
    function index() {
        $this->_check_availability();

        $chat_info = $this->_get_visitor_chat_info();
        if ($chat_info) {
            return $this->_chat_view($chat_info, $chat_info->ai_agent_id);
        }

        $agents = $this->AI_chatbox->get_usable_agents("public");
        if (count($agents) === 1) {
            return $this->_chat_view(null, $agents[0]->id);
        }

        return $this->template->view("ai_client/chat/public_agents", array("agents" => $agents));
    }

    function new_chat() {
        $this->_check_availability();
        $this->validate_submitted_data(array("ai_agent_id" => "numeric"));

        $agent_id = $this->request->getPost("ai_agent_id");
        if (!$agent_id) {
            //forget the current chat, show the agents
            AI_chatbox::set_visitor_chat_cookie("");
            $agents = $this->AI_chatbox->get_usable_agents("public");
            if (count($agents) === 1) {
                return $this->_chat_view(null, $agents[0]->id);
            }

            return $this->template->view("ai_client/chat/public_agents", array("agents" => $agents));
        }

        if (!$this->AI_chatbox->can_use_agent("public", $agent_id)) {
            echo "access_denied";
            return;
        }

        return $this->_chat_view(null, $agent_id);
    }

    private function _chat_view($chat_info, $agent_id) {
        $view_data["type"] = $chat_info ? "" : "new";
        $view_data["chat_info"] = $chat_info;
        $view_data["ai_agent_info"] = $this->AI_agents_model->get_one($agent_id);
        $view_data["chat_type"] = "public";
        $view_data["chat_status"] = $chat_info ? $chat_info->status : "active";
        //with only one agent the back button would just reopen the same agent
        $view_data["hide_back_button"] = count($this->AI_chatbox->get_usable_agents("public")) === 1;
        $view_data["fallback_options"] = $this->AI_chatbox->get_fallback_options($chat_info ? $chat_info : (object) array("chat_type" => "public", "created_by" => 0, "status" => "active", "visitor_info" => ""));
        $view_data["chat_urls"] = array(
            "send_message" => get_uri("ai_public_chat/send_message"),
            "view_chat" => get_uri("ai_public_chat/view_chat"),
            "transfer" => get_uri("ai_public_chat/transfer_to_team_member"),
            "create_ticket" => get_uri("ai_public_chat/create_ticket"),
            "new_chat" => get_uri("ai_public_chat/new_chat")
        );

        return $this->template->view("ai_client/chat/ai_chat", $view_data);
    }

    function send_message() {
        $this->_check_availability();
        $this->validate_submitted_data(array(
            "ai_agent_id" => "required|numeric",
            "message" => "required|max_length[" . self::MAX_MESSAGE_LENGTH . "]",
            "last_message_id" => "numeric"
        ));

        $agent_id = $this->request->getPost("ai_agent_id");
        $message = $this->request->getPost("message");

        $chat_info = $this->_get_visitor_chat_info();
        if ($chat_info && $chat_info->ai_agent_id != $agent_id) {
            $chat_info = null; //the visitor started a chat with another agent
        }

        if (!$chat_info && !$this->AI_chatbox->can_use_agent("public", $agent_id)) {
            echo "error: " . app_lang("access_denied");
            exit;
        }

        //limit the ai cost of a visitor
        $throttler = service("throttler");
        if (!$throttler->check(md5("ai_public_chat_" . $this->request->getIPAddress()), self::MAX_MESSAGES_PER_IP, 10 * MINUTE)) {
            echo "error: " . app_lang("ai_chat_too_many_messages");
            exit;
        }

        if ($chat_info && $this->_count_messages($chat_info) >= self::MAX_MESSAGES_PER_CHAT) {
            echo "error: " . app_lang("ai_chat_too_many_messages");
            exit;
        }

        if (!$chat_info) {
            $chat_info = $this->AI_chatbox->create_chat($agent_id, 0, $message);
            if (!$chat_info) {
                echo "error: " . app_lang("error_occurred");
                exit;
            }

            AI_chatbox::set_visitor_chat_cookie(encode_id($chat_info->id, AI_chatbox::VISITOR_CHAT_COOKIE));
        }

        $this->AI_chatbox->send_message($chat_info, $agent_id, 0, "public", $message, $this->request->getPost("last_message_id"));
        exit;
    }

    function view_chat() {
        $this->_check_availability();
        $this->validate_submitted_data(array(
            "last_message_id" => "numeric",
            "top_message_id" => "numeric"
        ));

        $chat_info = $this->_get_visitor_chat_info();
        if (!$chat_info) {
            echo json_encode(array("html" => "", "status" => ""));
            return;
        }

        echo json_encode(array(
            "html" => $this->AI_chatbox->render_messages($chat_info, "customer", $this->request->getPost("last_message_id"), $this->request->getPost("top_message_id")),
            "status" => $chat_info->status
        ));
    }

    function transfer_to_team_member() {
        $chat_info = $this->_get_chat_info_for_action();
        $options = $this->AI_chatbox->get_fallback_options($chat_info);
        if (!$options["transfer"]) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $this->AI_chatbox->transfer_chat($chat_info, $this->AI_chatbox->get_transfer_user_id($chat_info));
        echo json_encode(array("success" => true, "status" => "transferred", "html" => $this->AI_chatbox->render_messages($chat_info, "customer", $this->request->getPost("last_message_id"))));
    }

    function create_ticket() {
        $chat_info = $this->_get_chat_info_for_action();
        $options = $this->AI_chatbox->get_fallback_options($chat_info);
        if (!$options["ticket"] || !$this->AI_chatbox->create_ticket($chat_info)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        echo json_encode(array("success" => true, "html" => $this->AI_chatbox->render_messages($chat_info, "customer", $this->request->getPost("last_message_id"))));
    }

    //the visitor's chat; the name and email come with the first ticket/transfer request
    private function _get_chat_info_for_action() {
        $this->_check_availability();
        $this->validate_submitted_data(array(
            "last_message_id" => "numeric",
            "name" => "max_length[100]",
            "email" => "permit_empty|valid_email|max_length[100]"
        ));

        $chat_info = $this->_get_visitor_chat_info();
        if (!$chat_info) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            exit;
        }

        $email = trim((string) $this->request->getPost("email"));
        if ($email) {
            $this->AI_chatbox->save_visitor_info($chat_info, $this->request->getPost("name"), $email);
        }

        if (!get_array_value($this->AI_chatbox->get_visitor_info($chat_info), "email")) {
            echo json_encode(array("success" => false, "message" => app_lang("ai_chat_enter_your_email")));
            exit;
        }

        return $chat_info;
    }

    private function _get_visitor_chat_info() {
        $chat_id = AI_chatbox::get_visitor_chat_id();
        $chat_info = $chat_id ? $this->AI_chatbox->get_chat_info($chat_id) : null;
        if (!($chat_info && $chat_info->chat_type === "public" && $this->AI_chatbox->can_use_agent("public", $chat_info->ai_agent_id))) {
            return null;
        }

        return $chat_info;
    }

    private function _count_messages($chat_info) {
        return model("App\Models\AI_chat_messages_model")->get_details(array("chat_id" => $chat_info->id, "limit" => 1))->found_rows;
    }
}
