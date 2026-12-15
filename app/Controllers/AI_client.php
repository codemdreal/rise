<?php

namespace App\Controllers;

use App\Controllers\Security_Controller;
use App\Libraries\AI_assistant;
use App\Libraries\AI_chatbox;

class AI_client extends Security_Controller {

    public $AI_assistant;
    public $AI_agents_model;
    public $AI_chats_model;
    public $AI_chat_messages_model;
    public $AI_chatbox;

    function __construct() {
        parent::__construct();
        $this->AI_assistant = new AI_assistant();
        $this->AI_agents_model = model("App\Models\AI_agents_model");
        $this->AI_chats_model = model("App\Models\AI_chats_model");
        $this->AI_chat_messages_model = model("App\Models\AI_chat_messages_model");
        $this->AI_chatbox = new AI_chatbox();
    }

    function process_quick_action() {

        // Check if user has permission to access quick assistant
        if (!$this->permission_manager->can_access_quick_assistant()) {
            app_redirect("forbidden");
        }
        $agent_id = $this->request->getPost("agent_id");
        $action = $this->request->getPost("action");
        $messages = $this->request->getPost("messages");
        $messages = @json_decode($messages, true);

        if (is_array($messages)) {
            foreach ($messages as $key => $message) {

                if (is_array($message) && ($action == "summarize" || $action == "improve" ||  $action == "improve_selection" || $action == "describe" || $action == "key_points")) {
                    $settings_name = $action;
                    if ($action == "improve_selection") {
                        $settings_name = "improve";
                    }

                    $message["content"] = get_setting("ai_system_prompt_for_" . $settings_name) . ". Do not ask any questions or make any initial remarks. Do not return markdown format. Return plain text format. Here's the text:\n\n " . get_array_value($message, "content");
                    $messages[$key] = $message;
                }
            }
        }


        $get_direct_response = false;

        if (!$agent_id) {
            // if no agent id provided, assume that it's a quick assistant action
            $agent_id = get_setting("quick_assistant_ai_agent");

            // there has several actions like: improve, improve_selection, write_with_agent, custom_prompt, summarize, describe, key_points
            // there will be agent id only for the write_with_agent action
            // for the rest of the actions, for only the custom_prompt action, get the conditional response
            // for others, get direct response
            if ($action !== "custom_prompt") {
                $get_direct_response = true;
            }
        }

        if (!$agent_id) {
            echo "error: " . app_lang("ai_service_unavailable_message");
            exit;
        }

        if (!$this->permission_manager->can_access_this_ai_agent($agent_id)) {
            echo "error: " . app_lang("ai_agent_permission_error_message");
            exit;
        }

        // Close session to prevent cookie conflicts during streaming
        session_write_close();

        // Set headers for Server-Sent Events
        // This will handle the streaming response
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache, no-transform');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        ini_set('output_buffering', '0');
        ini_set('zlib.output_compression', '0');
        ini_set('implicit_flush', '1');

        // Disable time limit and output buffering
        set_time_limit(0);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $result = $this->AI_assistant->get_ai_agent_response($messages, $agent_id, $get_direct_response);

        // Check if there was an error
        if (is_array($result) && isset($result['error'])) {
            //log error message
            log_message('error', "AI Agent Response Error: " . $result['error']);
            send_stream_message_to_the_browser("error: " . app_lang("ai_service_unavailable_message"));
        }

        exit; // Prevent CodeIgniter from sending its own response with cookies
    }

    function ai_chat_list() {
        $this->_access_only_ai_chatbox_users();

        $options = array(
            "login_user_id" => $this->login_user->id,
            "accessible_ai_agents" => $this->permission_manager->get_accessible_ai_agents()
        );

        $view_data["chats"] = $this->AI_chats_model->get_ai_chat_list($options)->getResult();

        return $this->template->view("ai_client/chat/tabs", $view_data);
    }

    function get_chatbox_agents() {
        if (!$this->permission_manager->can_access_ai_chatbox()) {
            app_redirect("forbidden");
        }

        $chatbox_agent_ids = AI_chatbox::get_agent_ids($this->login_user->user_type);
        if (!$chatbox_agent_ids) {
            show_404();
        }

        $options = array(
            "agent_ids" => implode(",", $chatbox_agent_ids),
            "accessible_ai_agents" => $this->permission_manager->get_accessible_ai_agents()
        );

        $view_data["agents"] = $this->AI_agents_model->get_agents_for_chatbox($options)->getResult();

        return $this->template->view("ai_client/chat/ai_agents", $view_data);
    }

    function ai_chat() {
        $this->_access_only_ai_chatbox_users();

        $type = $this->request->getPost("type");

        if ($type === "new") {
            $this->validate_submitted_data(array(
                "ai_agent_id" => "required|numeric"
            ));
        } else {
            $this->validate_submitted_data(array(
                "ai_chat_id" => "required|numeric"
            ));
        }

        $ai_agent_id = $this->request->getPost("ai_agent_id");
        $ai_chat_id = $this->request->getPost("ai_chat_id");

        $chat_info = null;
        if ($type !== "new" && $ai_chat_id) {
            $chat_info = $this->_get_own_chat_info($ai_chat_id);
            if (!$chat_info) {
                echo "access_denied";
                return;
            }

            $ai_chat_id = $chat_info->id;
            $ai_agent_id = $chat_info->ai_agent_id;
        }

        if (!$ai_agent_id) {
            echo "access_denied";
            return;
        }

        if (!$this->permission_manager->can_access_this_ai_agent($ai_agent_id)) {
            echo "access_denied";
            return;
        }

        $view_data = array();
        $view_data["type"] = $type;
        $view_data["chat_info"] = $chat_info;
        $view_data["ai_agent_id"] = $ai_agent_id;
        $view_data["ai_chat_id"] = $ai_chat_id;
        $view_data["ai_agent_info"] = $this->AI_agents_model->get_one($ai_agent_id);
        $view_data = array_merge($view_data, $this->_get_chat_view_data($chat_info));

        return $this->template->view("ai_client/chat/ai_chat", $view_data);
    }

    function send_message_to_agent() {

        if (!$this->permission_manager->can_access_ai_chatbox()) {
            app_redirect("forbidden");
        }

        $this->validate_submitted_data([
            "ai_agent_id" => "required|numeric",
            "chat_id" => "numeric",
            "message" => "required"
        ]);

        $chat_id = $this->request->getPost("chat_id");
        $ai_agent_id = $this->request->getPost("ai_agent_id");
        $message = $this->request->getPost("message");

        if (!$ai_agent_id || !$this->permission_manager->can_access_this_ai_agent($ai_agent_id)) {
            return app_lang("access_denied");
        }

        //an existing chat must be own chat of the same agent
        $chat_info = null;
        if ($chat_id) {
            $chat_info = $this->_get_own_chat_info($chat_id);
            if (!$chat_info || $chat_info->ai_agent_id != $ai_agent_id) {
                return app_lang("access_denied");
            }
        }

        $this->AI_chatbox->send_message($chat_info, $ai_agent_id, $this->login_user->id, $this->login_user->user_type, $message, $this->request->getPost("last_message_id"));
        exit;
    }

    //the chat panel loads these by ajax: answer access_denied instead of rendering the forbidden page inside it
    private function _access_only_ai_chatbox_users() {
        if ($this->permission_manager->can_access_ai_chatbox()) {
            return true;
        }

        if ($this->request->isAJAX()) {
            echo "access_denied";
            exit;
        }

        app_redirect("forbidden");
    }

    //load messages in chat view
    function view_ai_chat() {
        if (!$this->permission_manager->can_access_ai_chatbox()) {
            app_redirect("forbidden");
        }

        $this->validate_submitted_data(array(
            "chat_id" => "required|numeric",
            "last_message_id" => "numeric",
            "top_message_id" => "numeric",
            "is_first_load" => "numeric"
        ));

        $chat_id = $this->request->getPost("chat_id");
        $last_message_id = $this->request->getPost("last_message_id");
        $top_message_id = $this->request->getPost("top_message_id");

        $chat_info = $this->_get_own_chat_info($chat_id);
        if (!$chat_info) {
            show_404();
        }

        echo json_encode(array(
            "html" => $this->AI_chatbox->render_messages($chat_info, "customer", $last_message_id, $top_message_id),
            "status" => $chat_info->status
        ));
    }

    //client contact asks for a person
    function transfer_to_team_member() {
        $chat_info = $this->_get_own_customer_chat_info();
        $options = $this->AI_chatbox->get_fallback_options($chat_info);
        if (!$options["transfer"]) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $last_message_id = $this->request->getPost("last_message_id");
        $this->AI_chatbox->transfer_chat($chat_info, $this->AI_chatbox->get_transfer_user_id($chat_info));
        echo json_encode(array("success" => true, "status" => "transferred", "html" => $this->AI_chatbox->render_messages($chat_info, "customer", $last_message_id)));
    }

    //client contact creates a ticket with the chat transcript
    function create_ticket() {
        $chat_info = $this->_get_own_customer_chat_info();
        $options = $this->AI_chatbox->get_fallback_options($chat_info);
        if (!$options["ticket"]) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $last_message_id = $this->request->getPost("last_message_id");
        if (!$this->AI_chatbox->create_ticket($chat_info)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        echo json_encode(array("success" => true, "html" => $this->AI_chatbox->render_messages($chat_info, "customer", $last_message_id)));
    }

    private function _get_own_customer_chat_info() {
        $this->access_only_clients();
        $this->validate_submitted_data(array(
            "chat_id" => "required|numeric",
            "last_message_id" => "numeric"
        ));

        $chat_info = $this->_get_own_chat_info($this->request->getPost("chat_id"));
        if (!$chat_info) {
            show_404();
        }

        return $chat_info;
    }

    //customer workflow parts of the chat view
    private function _get_chat_view_data($chat_info) {
        $chat_type = $this->login_user->user_type === "client" ? "client" : "staff";
        $fallback_options = array();
        if ($chat_type === "client") {
            //a new chat isn't saved yet: the options of a client chat
            $fallback_options = $this->AI_chatbox->get_fallback_options($chat_info ? $chat_info : (object) array("chat_type" => "client", "created_by" => $this->login_user->id, "status" => "active"));
        }

        return array(
            "chat_type" => $chat_type,
            "chat_status" => $chat_info ? $chat_info->status : "active",
            "fallback_options" => $fallback_options,
            "chat_urls" => array(
                "send_message" => get_uri("ai_client/send_message_to_agent"),
                "view_chat" => get_uri("ai_client/view_ai_chat"),
                "transfer" => get_uri("ai_client/transfer_to_team_member"),
                "create_ticket" => get_uri("ai_client/create_ticket")
            )
        );
    }

    //users can access only their own chats (not deleted) with an accessible agent
    private function _get_own_chat_info($chat_id) {
        if (!($chat_id && is_numeric($chat_id))) {
            return null;
        }

        $chat_info = $this->AI_chatbox->get_chat_info($chat_id);
        if (!($chat_info && $chat_info->created_by == $this->login_user->id)) {
            return null;
        }

        if (!$this->permission_manager->can_access_this_ai_agent($chat_info->ai_agent_id)) {
            return null;
        }

        return $chat_info;
    }
}
