<?php
$prev = $prev_info ?? null;
$next = $next_info ?? null;

//sender of a message: the agent or a user (0 = public visitor)
$get_sender_key = function ($message) {
    if (!$message) {
        return null;
    }
    $message = (object) $message;
    return $message->ai_agent_id ? "agent" : "user_" . $message->user_id;
};

//customer = the chat creator (0 = public visitor); the customer's own messages are on the right in the chat panel,
//the agent's and team members' messages are on the right on the team's review page
$viewer = $viewer ?? "customer";
$is_customer_message = !$reply_info->ai_agent_id && $reply_info->user_id == $chat_info->created_by;
$is_me = $viewer === "team" ? !$is_customer_message : $is_customer_message;

//the name shows on hover of the avatar; the customer's own messages have no avatar in the chat panel
$sender_name = "";
if ($reply_info->ai_agent_id) {
    $sender_name = esc($reply_info->ai_agent_name);
} else if ($reply_info->user_id) {
    $sender_name = esc($reply_info->user_name);
} else if ($viewer === "team") {
    $sender_name = esc(get_array_value(\App\Libraries\AI_chatbox::get_visitor_info($chat_info), "name") ?: app_lang("visitor"));
}

$avatar = "";
if (!$is_me || $viewer === "team") {
    if (!$reply_info->ai_agent_id) {
        $agent_avatar = get_avatar($reply_info->user_id ? $reply_info->user_image : "");
    } else {
        $agent_avatar = get_ai_agent_avatar($reply_info->ai_agent_image ?? "", $reply_info->ai_agent_service);
    }
    $avatar = "<img alt='...' src='" . $agent_avatar . "' />";
}

$actions = array();
if ($viewer === "team") {
    //an answer of the agent to a customer's question
    $prev_message = $prev ? (object) $prev : null;
    $is_answer = $prev_message && !$prev_message->ai_agent_id && $prev_message->user_id == $chat_info->created_by;
    if ($reply_info->ai_agent_id && $is_answer && !empty($can_give_feedback)) {
        $actions[] = modal_anchor(get_uri("ai_chats/feedback_modal_form"), "<i data-feather='edit-3' class='icon-14'></i> " . app_lang("ai_chat_improve_answer"), array("title" => app_lang("ai_chat_improve_answer"), "data-post-chat_id" => $chat_info->id, "data-post-message_id" => $reply_info->id));
    }
}

echo view("includes/chat_message", array(
    "message_id" => $reply_info->id,
    "is_me" => $is_me,
    "content" => custom_nl2br(link_it(process_images_from_content($reply_info->message))),
    "avatar" => $avatar,
    "sender_name" => $sender_name,
    "actions" => $actions,
    "created_at" => $reply_info->created_at,
    "sender_key" => $get_sender_key($reply_info),
    "prev_sender_key" => $get_sender_key($prev),
    "next_sender_key" => $get_sender_key($next)
));
