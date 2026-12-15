<?php

namespace App\Libraries;

/*
 * The AI chat flow shared by the team members' chatbox, the client portal chat and the public (visitor) chat,
 * and the customer chat workflow: what to offer when the AI can't answer (knowledge base articles, a ticket, a person),
 * transferring a chat to a team member, tickets from chats, and the team's feedback as agent training data.
 *
 * Chat types: staff (created_by = a team member), client (created_by = a client contact), public (created_by = 0).
 * Messages: customer = ai_agent_id 0 and user_id = chat creator; agent/bot = ai_agent_id > 0; team member reply = any other user_id.
 */

class AI_chatbox {

    const NOTIFICATION_EVENTS = array("ai_chat_transferred", "ai_chat_customer_replied");
    const MESSAGE_HISTORY_LIMIT = 10;
    const VISITOR_CHAT_COOKIE = "ai_public_chat";

    private $AI_chats_model;
    private $AI_chat_messages_model;
    private $AI_agents_model;
    private $Users_model;
    private static $customer_chat_enabled = array(); //chat type => true/false, see is_customer_chat_enabled()

    function __construct() {
        $this->AI_chats_model = model("App\Models\AI_chats_model");
        $this->AI_chat_messages_model = model("App\Models\AI_chat_messages_model");
        $this->AI_agents_model = model("App\Models\AI_agents_model");
        $this->Users_model = model("App\Models\Users_model");
    }

    //ci_save() takes the data by reference
    private function _save($model, $data, $id = 0) {
        return $model->ci_save($data, $id);
    }

    /* settings and access */

    static function get_agent_ids($chat_type) {
        $settings = array("staff" => "ai_chatbox_agents", "client" => "ai_client_chat_agents", "public" => "ai_public_chat_agents");
        $setting_name = get_array_value($settings, $chat_type);
        if (!$setting_name) {
            return array();
        }

        return array_values(array_filter(array_map("intval", explode(",", (string) get_setting($setting_name)))));
    }

    //same rule as Permission_manager::can_access_ai_chatbox(), for the layout (topbar button, panel script)
    static function can_access_chatbox($login_user) {
        if (!isset($login_user->id)) {
            return false;
        }

        if ($login_user->user_type === "client") {
            return self::is_customer_chat_enabled("client");
        }

        return get_setting("ai_chatbox_agents") && ($login_user->is_admin || get_array_value($login_user->permissions, "can_access_ai_chatbox"));
    }

    static function is_customer_chat_type($chat_type) {
        return $chat_type === "client" || $chat_type === "public";
    }

    //client/public chat is on when at least one of its agents is usable (active, ai service enabled); no type = either of them
    //checked once per type in a request (the layout, the permissions and the messages page all ask)
    static function is_customer_chat_enabled($chat_type = "") {
        if (!$chat_type) {
            return self::is_customer_chat_enabled("client") || self::is_customer_chat_enabled("public");
        }

        if (!isset(self::$customer_chat_enabled[$chat_type])) {
            self::$customer_chat_enabled[$chat_type] = false;
            $AI_agents_model = model("App\Models\AI_agents_model");
            foreach (self::get_agent_ids($chat_type) as $agent_id) {
                if ($AI_agents_model->get_usable_agent($agent_id)) {
                    self::$customer_chat_enabled[$chat_type] = true;
                    break;
                }
            }
        }

        return self::$customer_chat_enabled[$chat_type];
    }

    //the client/public chats in the Messages page: reviewers see all, others the chats transferred to them
    static function can_access_chat_review($login_user) {
        if (!(isset($login_user->id) && $login_user->user_type === "staff" && self::is_customer_chat_enabled())) {
            return false;
        }

        return self::can_review_all_chats($login_user) || model("App\Models\AI_chats_model")->get_one_where(array("assigned_to" => $login_user->id, "deleted" => 0))->id ? true : false;
    }

    //appTable filterDropdown of the review list
    function get_review_list_filters($login_user) {
        $agents = array(array("id" => "", "text" => "- " . app_lang("ai_agent") . " -"));
        foreach (array_merge($this->get_usable_agents("client"), $this->get_usable_agents("public")) as $agent) {
            $agents[$agent->id] = array("id" => $agent->id, "text" => $agent->title);
        }

        $filters = array(
            array("name" => "status", "class" => "w150", "options" => array(
                    array("id" => "", "text" => "- " . app_lang("status") . " -"),
                    array("id" => "transferred", "text" => app_lang("ai_chat_status_transferred")),
                    array("id" => "active", "text" => app_lang("ai_chat_status_active")),
                    array("id" => "closed", "text" => app_lang("ai_chat_status_closed"))
                )),
            array("name" => "chat_type", "class" => "w150", "options" => array(
                    array("id" => "", "text" => "- " . app_lang("type") . " -"),
                    array("id" => "client", "text" => app_lang("clients")),
                    array("id" => "public", "text" => app_lang("ai_chat_visitors"))
                )),
            array("name" => "ai_agent_id", "class" => "w200", "options" => array_values($agents))
        );

        //others see only their own chats
        if (self::can_review_all_chats($login_user)) {
            $members = array(array("id" => "", "text" => "- " . app_lang("assigned_to") . " -"));
            $team_members = $this->Users_model->get_dropdown_list(array("first_name", "last_name"), "id", array("deleted" => 0, "status" => "active", "user_type" => "staff"));
            foreach ($team_members as $id => $name) {
                $members[] = array("id" => $id, "text" => $name);
            }

            $filters[] = array("name" => "assigned_to", "class" => "w200", "options" => $members);
        }

        return $filters;
    }

    //admins and the selected reviewers see every client/public chat, others only the chats transferred to them
    static function can_review_all_chats($login_user) {
        if (!(isset($login_user->id) && $login_user->user_type === "staff")) {
            return false;
        }

        return $login_user->is_admin || in_array($login_user->id, explode(",", (string) get_setting("ai_customer_chat_reviewers")));
    }

    static function can_view_customer_chat($login_user, $chat_info) {
        if (!($chat_info && isset($chat_info->id) && isset($login_user->id) && $login_user->user_type === "staff")) {
            return false;
        }

        return self::can_review_all_chats($login_user) || $chat_info->assigned_to == $login_user->id;
    }

    //active agents (ai service enabled) of a chat type
    function get_usable_agents($chat_type) {
        $agents = array();
        foreach (self::get_agent_ids($chat_type) as $agent_id) {
            $agent = $this->AI_agents_model->get_usable_agent($agent_id);
            if ($agent) {
                $agents[] = $agent;
            }
        }

        return $agents;
    }

    function can_use_agent($chat_type, $agent_id) {
        return in_array((int) $agent_id, self::get_agent_ids($chat_type)) && $this->AI_agents_model->get_usable_agent($agent_id);
    }

    //chat row + chat_type, null if not found/deleted
    function get_chat_info($chat_id) {
        if (!($chat_id && is_numeric($chat_id))) {
            return null;
        }

        $chat_info = $this->AI_chats_model->get_one($chat_id);
        if (!($chat_info && $chat_info->id && !$chat_info->deleted)) {
            return null;
        }

        $chat_info->chat_type = "public";
        if ($chat_info->created_by) {
            $user_info = $this->Users_model->get_one($chat_info->created_by);
            $chat_info->chat_type = $user_info->user_type === "client" ? "client" : "staff";
        }

        return $chat_info;
    }

    static function get_visitor_info($chat_info) {
        $visitor_info = @json_decode((string) $chat_info->visitor_info, true);
        return is_array($visitor_info) ? $visitor_info : array();
    }

    function save_visitor_info($chat_info, $name, $email) {
        $visitor_info = array("name" => trim((string) $name), "email" => trim((string) $email));
        $this->_save($this->AI_chats_model, array("visitor_info" => json_encode(clean_data($visitor_info))), $chat_info->id);
        $chat_info->visitor_info = json_encode($visitor_info);
    }

    /* the public visitor's chat (cookie) */

    //encrypted chat id, set with php setcookie() since the streaming responses exit before the CI response is sent
    static function set_visitor_chat_cookie($value) {
        self::_set_cookie(self::VISITOR_CHAT_COOKIE, $value);
    }

    static function get_visitor_chat_id() {
        helper("cookie");
        return decode_id((string) get_cookie(self::VISITOR_CHAT_COOKIE), self::VISITOR_CHAT_COOKIE);
    }

    //$for_js: a cookie of the panel scripts, same path/domain as the js setCookie()
    private static function _set_cookie($name, $value, $for_js = false) {
        $cookie_config = config("Cookie");
        setcookie($cookie_config->prefix . $name, (string) $value, array(
            "expires" => $value ? time() + 30 * DAY : time() - 3600,
            "path" => $for_js || !$cookie_config->path ? "/" : $cookie_config->path,
            "domain" => $for_js ? "" : $cookie_config->domain,
            "secure" => service("request")->isSecure(),
            "httponly" => !$for_js,
            "samesite" => "Lax"
        ));
    }

    //a visitor who signs in as a client contact keeps their chat in the client chatbox,
    //when the agent is still available to visitors and the client's permissions allow it (same checks as the client chatbox)
    function claim_visitor_chat($login_user, $permission_manager) {
        $chat_id = self::get_visitor_chat_id();
        if (!(isset($login_user->id) && $chat_id)) {
            return false;
        }

        self::set_visitor_chat_cookie(""); //the visitor's chat is done here, claimed or not

        $chat_info = $this->get_chat_info($chat_id);
        if (!($login_user->user_type === "client" && $chat_info && $chat_info->chat_type === "public" && $this->can_use_agent("public", $chat_info->ai_agent_id))) {
            return false;
        }

        if (!($permission_manager->can_access_ai_chatbox() && $permission_manager->can_access_this_ai_agent($chat_info->ai_agent_id))) {
            return false;
        }

        $user_id = $login_user->id;
        $this->_save($this->AI_chats_model, array("created_by" => $user_id), $chat_info->id);
        $this->AI_chat_messages_model->update_where(array("user_id" => $user_id), array("chat_id" => $chat_info->id, "ai_agent_id" => 0, "user_id" => 0));

        //the client chatbox opens on this chat if the visitor's chat panel was open (cookies of the panel script)
        helper("cookie");
        if (get_cookie("ai_public_chat_open")) {
            self::_set_cookie("ai_public_chat_open", "", true);
            self::_set_cookie("ai_assistant_open", "1", true);
            self::_set_cookie("active_ai_chat_id", $chat_info->id, true);
        }

        return true;
    }

    //what a customer can do when the ai can't answer
    function get_fallback_options($chat_info) {
        $options = array("kb" => false, "ticket" => false, "transfer" => false, "need_contact" => false);
        if (!self::is_customer_chat_type($chat_info->chat_type)) {
            return $options;
        }

        $client_permissions = "";
        if ($chat_info->chat_type === "client") {
            $client_permissions = $this->Users_model->get_one($chat_info->created_by)->client_permissions;
        }

        if (get_setting("ai_customer_chat_fallback_kb") && get_setting("module_knowledge_base")) {
            $options["kb"] = $chat_info->chat_type === "public" ? !get_setting("client_can_access_knowledge_base_only_after_login") : can_client_access($client_permissions, "knowledge_base");
        }

        if (get_setting("ai_customer_chat_fallback_ticket") && get_setting("module_ticket")) {
            $options["ticket"] = $chat_info->chat_type === "public" ? true : can_client_access($client_permissions, "ticket");
        }

        if (get_setting("ai_customer_chat_fallback_transfer") && $chat_info->status !== "transferred") {
            $options["transfer"] = $this->get_transfer_user_id($chat_info) ? true : false;
        }

        //public visitors leave their name and email first
        if ($chat_info->chat_type === "public" && ($options["ticket"] || $options["transfer"])) {
            $options["need_contact"] = get_array_value($this->get_visitor_info($chat_info), "email") ? false : true;
        }

        return $options;
    }

    //the team member who gets a transferred chat: the client's manager or owner (when selected), else the default member
    function get_transfer_user_id($chat_info) {
        $candidates = array();

        if ($chat_info->chat_type === "client" && get_setting("ai_customer_chat_transfer_client_chats_to_manager")) {
            $user_info = $this->Users_model->get_one($chat_info->created_by);
            $client_info = model("App\Models\Clients_model")->get_one($user_info->client_id);
            if ($client_info->id) {
                $candidates = explode(",", (string) $client_info->managers);
                $candidates[] = $client_info->owner_id;
            }
        }

        $candidates[] = get_setting("ai_customer_chat_transfer_to");

        foreach ($candidates as $user_id) {
            $user_id = (int) $user_id;
            if (!$user_id) {
                continue;
            }

            $user_info = $this->Users_model->get_one($user_id);
            if ($user_info->id && !$user_info->deleted && $user_info->status === "active" && $user_info->user_type === "staff") {
                return $user_id;
            }
        }

        return 0;
    }

    /* streaming chat flow */

    function start_stream() {
        //close session to prevent cookie conflicts during streaming
        session_write_close();

        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache, no-transform');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');

        ini_set('output_buffering', '0');
        ini_set('zlib.output_compression', '0');
        ini_set('implicit_flush', '1');

        set_time_limit(0);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
    }

    /*
     * Save a customer/team member message and stream the reply (SSE events used by ai_client/chat/ai_chat.php):
     * data: {chat_id, data: html} | init_agent_response | response: {content} | support_options: {...} | human_mode | error: text
     * $chat_info null = new chat of $agent_id created by $user_id (0 = public visitor).
     * Returns the chat info (the public chat remembers the chat id).
     */
    function send_message($chat_info, $agent_id, $user_id, $chat_type, $message, $last_message_id = 0) {
        $this->start_stream();

        if (!$chat_info) {
            $chat_info = $this->create_chat($agent_id, $user_id, $message);
            if (!$chat_info) {
                send_stream_message_to_the_browser("error: " . app_lang("error_occurred"));
                return null;
            }
        }

        $is_waiting_customer = $this->_is_last_message_of_customer($chat_info);

        $this->_save($this->AI_chat_messages_model, clean_data(array(
            "chat_id" => $chat_info->id,
            "message" => $message,
            "user_id" => $user_id,
            "ai_agent_id" => 0,
            "created_at" => get_current_utc_time()
        )));

        send_stream_message_to_the_browser("data: " . json_encode(array("chat_id" => $chat_info->id, "data" => $this->render_messages($chat_info, "customer", $last_message_id))));
        $this->send_pusher_update($chat_info, $user_id);

        //a closed chat is reopened by the customer and the ai answers again
        if ($chat_info->status === "closed") {
            $this->_save($this->AI_chats_model, array("status" => "active"), $chat_info->id);
            $chat_info->status = "active";
        }

        //a team member answers the transferred chats
        if ($chat_info->status === "transferred") {
            if (!$is_waiting_customer) {
                log_notification("ai_chat_customer_replied", array("context" => "ai_chat", "context_id" => $chat_info->id), $user_id ? $user_id : "0");
            }

            send_stream_message_to_the_browser("human_mode");
            return $chat_info;
        }

        send_stream_message_to_the_browser("init_agent_response");

        $reply = $this->_get_agent_reply($chat_info, $agent_id);
        if (is_array($reply) && isset($reply["error"])) {
            log_message('error', "AI Agent Response Error: " . $reply["error"]);
            send_stream_message_to_the_browser("error: " . app_lang("ai_service_unavailable_message"));
            return $chat_info;
        }

        $handoff = get_array_value($reply, "handoff");
        if ($handoff) {
            $this->_handle_handoff($chat_info, $agent_id, $handoff, $message);
            return $chat_info;
        }

        $agent_message_id = $this->add_agent_message($chat_info->id, $agent_id, get_array_value($reply, "response"), get_array_value($reply, "response_id"));
        send_stream_message_to_the_browser("data: " . json_encode(array("last_message_id" => $agent_message_id)));
        $this->send_pusher_update($chat_info, $user_id);

        return $chat_info;
    }

    //new chat titled with the first message
    function create_chat($agent_id, $user_id, $first_message) {
        $chat_data = array(
            "title" => mb_substr($first_message, 0, 250) . (mb_strlen($first_message) > 250 ? "..." : ""),
            "ai_agent_id" => $agent_id,
            "created_by" => $user_id,
            "created_at" => get_current_utc_time()
        );

        $chat_id = $this->_save($this->AI_chats_model, clean_data($chat_data));
        if (!$chat_id) {
            return null;
        }

        $this->add_agent_message($chat_id, $agent_id, app_lang("initial_ai_chat_message"));
        return $this->get_chat_info($chat_id);
    }

    private function _get_agent_reply($chat_info, $agent_id) {
        $messages = $this->AI_chat_messages_model->get_details(array("chat_id" => $chat_info->id, "limit" => self::MESSAGE_HISTORY_LIMIT))->result;

        $final_messages = array();
        foreach ($messages as $message) {
            if ($this->is_customer_message($chat_info, $message)) {
                $final_messages[] = array("role" => "user", "content" => $message->message);
            } else {
                $final_messages[] = array("role" => "assistant", "content" => $message->message, "response_id" => $message->response_id);
            }
        }

        $AI_assistant = new AI_assistant();
        return $AI_assistant->get_ai_agent_response($final_messages, $agent_id, false, array("customer_chat" => self::is_customer_chat_type($chat_info->chat_type)));
    }

    //the ai couldn't answer or the customer asked for a person
    private function _handle_handoff($chat_info, $agent_id, $handoff, $question) {
        $options = $this->get_fallback_options($chat_info);

        //transfer right away when the customer asks for a person
        if ($handoff === "human" && $options["transfer"] && !$options["need_contact"]) {
            $this->transfer_chat($chat_info, $this->get_transfer_user_id($chat_info));
            send_stream_message_to_the_browser("data: " . json_encode(array("remove_response" => true, "data" => $this->render_messages($chat_info, "customer", $this->_get_last_customer_message_id($chat_info)), "status" => "transferred")));
            send_stream_message_to_the_browser("human_mode");
            return;
        }

        $text = $handoff === "human" ? app_lang("ai_chat_human_request_message") : app_lang("ai_chat_no_answer_message");

        if ($options["kb"]) {
            $articles = model("App\Models\Help_articles_model")->get_articles_by_keywords("knowledge_base", $question, 3);
            if ($articles) {
                $text .= "\n\n" . app_lang("ai_chat_related_articles");
                foreach ($articles as $article) {
                    $text .= "\n- " . $article->title . ": " . get_help_article_url("knowledge_base", $article->id, $article->title);
                }
            }
        }

        if ($options["ticket"] || $options["transfer"]) {
            $text .= "\n\n" . app_lang("ai_chat_choose_an_option");
        }

        $this->add_agent_message($chat_info->id, $agent_id, trim($text));
        $this->send_pusher_update($chat_info, $chat_info->created_by);
        send_stream_message_to_the_browser("data: " . json_encode(array("remove_response" => true, "data" => $this->render_messages($chat_info, "customer", $this->_get_last_customer_message_id($chat_info)))));

        if ($options["ticket"] || $options["transfer"]) {
            send_stream_message_to_the_browser("support_options: " . json_encode($options));
        }
    }

    function add_agent_message($chat_id, $agent_id, $message, $response_id = null) {
        return $this->_save($this->AI_chat_messages_model, clean_data(array(
            "chat_id" => $chat_id,
            "message" => $message,
            "user_id" => 0,
            "ai_agent_id" => $agent_id,
            "created_at" => get_current_utc_time(),
            "response_id" => $response_id
        )));
    }

    function add_team_member_message($chat_info, $user_id, $message) {
        $message_id = $this->_save($this->AI_chat_messages_model, clean_data(array(
            "chat_id" => $chat_info->id,
            "message" => $message,
            "user_id" => $user_id,
            "ai_agent_id" => 0,
            "created_at" => get_current_utc_time()
        )));

        $this->send_pusher_update($chat_info, $user_id);
        return $message_id;
    }

    function is_customer_message($chat_info, $message) {
        return !$message->ai_agent_id && $message->user_id == $chat_info->created_by;
    }

    private function _is_last_message_of_customer($chat_info) {
        $last_message = $this->AI_chat_messages_model->get_details(array("chat_id" => $chat_info->id, "limit" => 1))->row;
        return $last_message && $this->is_customer_message($chat_info, $last_message);
    }

    private function _get_last_customer_message_id($chat_info) {
        $messages = $this->AI_chat_messages_model->get_details(array("chat_id" => $chat_info->id, "limit" => 5))->result;
        $message_id = 0;
        foreach ($messages as $message) {
            if ($this->is_customer_message($chat_info, $message)) {
                $message_id = $message->id;
            }
        }

        return $message_id;
    }

    //messages html, $viewer = customer (chat panel) or team (review page)
    function render_messages($chat_info, $viewer, $last_message_id = 0, $top_message_id = 0, $can_give_feedback = false) {
        $replies = $this->AI_chat_messages_model->get_details(array(
            "chat_id" => $chat_info->id,
            "last_message_id" => $last_message_id,
            "top_message_id" => $top_message_id,
            "limit" => $viewer === "team" ? 500 : 30
        ))->result;

        return view("ai_client/chat/ai_chat_message_items", array("replies" => $replies, "chat_info" => $chat_info, "viewer" => $viewer, "can_give_feedback" => $can_give_feedback));
    }

    /* workflow actions */

    function transfer_chat($chat_info, $assign_to, $by_user_id = 0) {
        $assignee = $this->Users_model->get_one($assign_to);
        if (!($assignee->id && $assignee->user_type === "staff")) {
            return false;
        }

        $this->_save($this->AI_chats_model, array("status" => "transferred", "assigned_to" => $assignee->id), $chat_info->id);
        $chat_info->status = "transferred";
        $chat_info->assigned_to = $assignee->id;

        $this->add_agent_message($chat_info->id, $chat_info->ai_agent_id, sprintf(app_lang("ai_chat_transferred_message"), $assignee->first_name . " " . $assignee->last_name));

        //the assignee doesn't need a notification of their own action
        if ($by_user_id != $assignee->id) {
            $notify_as = $by_user_id ? $by_user_id : ($chat_info->created_by ? $chat_info->created_by : "0");
            log_notification("ai_chat_transferred", array("context" => "ai_chat", "context_id" => $chat_info->id), $notify_as);
        }

        $this->send_pusher_update($chat_info, $by_user_id ? $by_user_id : $chat_info->created_by);
        return true;
    }

    function set_status($chat_info, $status, $by_user_id = 0) {
        $data = array("status" => $status);
        if ($status === "active") {
            $data["assigned_to"] = 0; //back to the ai
        }

        $save_id = $this->_save($this->AI_chats_model, $data, $chat_info->id);
        $this->send_pusher_update($chat_info, $by_user_id);
        return $save_id;
    }

    //ticket with the chat transcript, created for the customer (client contact or the public visitor's email)
    function create_ticket($chat_info) {
        $Tickets_model = model("App\Models\Tickets_model");
        $Ticket_comments_model = model("App\Models\Ticket_comments_model");

        $ticket_type_id = get_setting("ai_customer_chat_ticket_type_id");
        if (!$ticket_type_id) {
            $ticket_type = model("App\Models\Ticket_types_model")->get_one_where(array("deleted" => 0));
            $ticket_type_id = $ticket_type->id;
        }

        $now = get_current_utc_time();
        $ticket_data = array(
            "title" => mb_substr(trim(strip_tags((string) $chat_info->title)), 0, 200),
            "ticket_type_id" => $ticket_type_id ? $ticket_type_id : 0,
            "created_at" => $now,
            "last_activity_at" => $now,
            "client_last_activity_at" => $now
        );

        $creator_id = 0;
        if ($chat_info->chat_type === "client") {
            $user_info = $this->Users_model->get_one($chat_info->created_by);
            $creator_id = $user_info->id;
            $ticket_data["client_id"] = $user_info->client_id;
            $ticket_data["created_by"] = $user_info->id;
            $ticket_data["requested_by"] = $user_info->id;
        } else {
            $visitor_info = $this->get_visitor_info($chat_info);
            if (!get_array_value($visitor_info, "email")) {
                return false;
            }

            $ticket_data["client_id"] = 0;
            $ticket_data["created_by"] = 0;
            $ticket_data["requested_by"] = 0;
            $ticket_data["creator_email"] = get_array_value($visitor_info, "email");
            $ticket_data["creator_name"] = get_array_value($visitor_info, "name");
        }

        $ticket_data = clean_data(array_merge($ticket_data, get_next_display_id("ticket")));
        $ticket_id = $this->_save($Tickets_model, $ticket_data);
        if (!$ticket_id) {
            return false;
        }

        $comment_id = $this->_save($Ticket_comments_model, clean_data(array(
            "description" => $this->get_transcript_html($chat_info),
            "ticket_id" => $ticket_id,
            "created_by" => $creator_id,
            "created_at" => $now
        )));

        add_auto_reply_to_ticket($ticket_id);
        log_notification("ticket_created", array("ticket_id" => $ticket_id, "ticket_comment_id" => $comment_id, "exclude_ticket_creator" => true), $creator_id ? $creator_id : "0");

        $ticket_info = $Tickets_model->get_one($ticket_id);
        $message = sprintf(app_lang("ai_chat_ticket_created_message"), $ticket_info->display_id);
        if ($chat_info->chat_type === "client") {
            $message .= "\n" . get_uri("tickets/view/" . $ticket_id);
        }

        $this->add_agent_message($chat_info->id, $chat_info->ai_agent_id, $message);
        $this->send_pusher_update($chat_info);

        return $ticket_id;
    }

    function get_transcript_html($chat_info) {
        $messages = $this->AI_chat_messages_model->get_details(array("chat_id" => $chat_info->id, "limit" => 200))->result;
        $visitor_name = get_array_value($this->get_visitor_info($chat_info), "name");
        $agent_info = $this->AI_agents_model->get_one($chat_info->ai_agent_id);

        $html = "<p>" . app_lang("ai_chat_transcript") . "</p>";
        foreach ($messages as $message) {
            if ($this->is_customer_message($chat_info, $message)) {
                $name = $message->user_id ? $message->user_name : ($visitor_name ? $visitor_name : app_lang("visitor"));
            } else if ($message->ai_agent_id) {
                $name = $agent_info->title;
            } else {
                $name = $message->user_name;
            }

            $html .= "<p><b>" . esc($name) . ":</b><br>" . nl2br(esc(strip_tags((string) $message->message))) . "</p>";
        }

        return $html;
    }

    //a team member's better answer for a customer's question becomes training data of the agent (trained right away)
    function save_feedback_as_training_data($agent_id, $prompt, $response, $user_id) {
        $AI_training_data_sources_model = model("App\Models\AI_training_data_sources_model");
        $AI_vector_data_model = model("App\Models\AI_vector_data_model");

        $agent_info = $this->AI_agents_model->get_one($agent_id);
        if (!($agent_info->id && !$agent_info->deleted)) {
            return false;
        }

        $now = get_current_utc_time();
        $source_id = $this->_save($AI_training_data_sources_model, clean_data(array(
            "title" => mb_substr($prompt, 0, 250),
            "created_at" => $now,
            "created_by" => $user_id,
            "source_type" => "text_snippet"
        )));

        $vector_data_id = $this->_save($AI_vector_data_model, clean_data(array(
            "source_id" => $source_id,
            "prompt" => $prompt,
            "response" => $response,
            "created_at" => $now,
            "created_by" => $user_id
        )));

        $source_ids = $agent_info->source_ids ? explode(",", $agent_info->source_ids) : array();
        $source_ids[] = $source_id;
        $agent_data = array("source_ids" => implode(",", array_unique($source_ids)));

        $AI_assistant = new AI_assistant();
        $trained = false;
        try {
            $trained = $AI_assistant->store_embedding_data($AI_vector_data_model->get_one($vector_data_id), $agent_id) ? true : false;
        } catch (\Exception $e) {
            log_message('error', 'AI chat feedback training error: ' . $e->getMessage());
        }

        if (!$trained) {
            $agent_data["training_status"] = "training_pending"; //can be trained from the agent's training page
        }

        $this->_save($this->AI_agents_model, $agent_data, $agent_id);
        return array("trained" => $trained);
    }

    /* notifications (context ai_chat) */

    /* realtime updates (chat via pusher) */

    //who sees the customer chat: admins, reviewers, the assignee (+ the client contact of a client chat)
    function get_chat_viewer_ids($chat_info) {
        $user_ids = array_filter(array_map("intval", explode(",", (string) get_setting("ai_customer_chat_reviewers"))));

        $admins = $this->Users_model->get_all_where(array("is_admin" => 1, "user_type" => "staff", "status" => "active", "deleted" => 0))->getResult();
        foreach ($admins as $admin) {
            $user_ids[] = (int) $admin->id;
        }

        if ($chat_info->assigned_to) {
            $user_ids[] = (int) $chat_info->assigned_to;
        }

        if ($chat_info->chat_type === "client" && $chat_info->created_by) {
            $user_ids[] = (int) $chat_info->created_by;
        }

        return array_values(array_unique($user_ids));
    }

    //tell the open review pages / client chat panel to load the chat's new messages (live updates + pusher with chat via pusher; only the chat id is sent)
    //$exclude_user_id = the user who made the change (their page already shows it)
    function send_pusher_update($chat_info, $exclude_user_id = 0) {
        if (!self::is_customer_chat_type($chat_info->chat_type)) {
            return false;
        }

        return Live_events::send($this->get_chat_viewer_ids($chat_info), Live_events::AI_CHAT, array("ai_chat_id" => (int) $chat_info->id), $exclude_user_id);
    }

    /* who has the chat open now (review page): they see the new messages, so no notification/push for them */

    //the open chat renews it every 30 s while the page is visible, leaving clears it; a closed tab expires
    const CHAT_VIEWER_TTL = 75;

    private static function _chat_viewer_cache_key($chat_id, $user_id) {
        return "ai_chat_viewer_" . (int) $chat_id . "_" . (int) $user_id;
    }

    static function set_chat_viewer($chat_id, $user_id, $viewing = true) {
        if (!$chat_id || !$user_id) {
            return false;
        }

        $cache = \Config\Services::cache();
        $key = self::_chat_viewer_cache_key($chat_id, $user_id);
        return $viewing ? $cache->save($key, time(), self::CHAT_VIEWER_TTL) : $cache->delete($key);
    }

    static function is_viewing_chat($chat_id, $user_id) {
        if (!$chat_id || !$user_id) {
            return false;
        }

        $viewed_at = \Config\Services::cache()->get(self::_chat_viewer_cache_key($chat_id, $user_id));
        return $viewed_at && (time() - (int) $viewed_at) <= self::CHAT_VIEWER_TTL;
    }

    //notification of an ai chat event: skip the users who have that chat open
    static function skip_notification_for_user($event, $context, $context_id, $user_id) {
        return $context === "ai_chat" && self::is_notification_event($event) && self::is_viewing_chat($context_id, $user_id);
    }

    static function is_notification_event($event) {
        return in_array($event, self::NOTIFICATION_EVENTS);
    }

    static function get_notification_term_user_ids($notify_to_terms, $context, $context_id) {
        if ($context !== "ai_chat" || !is_array($notify_to_terms) || !in_array("ai_chat_assignee", $notify_to_terms)) {
            return array();
        }

        $chat_info = model("App\Models\AI_chats_model")->get_one((int) $context_id);
        return $chat_info && $chat_info->assigned_to ? array((int) $chat_info->assigned_to) : array();
    }

    static function get_notification_info($notification) {
        $chat_id = isset($notification->context_id) ? (int) $notification->context_id : 0;
        return array("url" => get_uri("ai_chats/view/" . $chat_id));
    }
}
