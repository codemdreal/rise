<?php
$files = unserialize($reply_info->files);
$total_files = count($files);

$content = custom_nl2br(link_it(process_images_from_content($reply_info->message)));
if ($total_files) {
    $download_lang = app_lang('download');
    if ($total_files > 1) {
        $download_lang = sprintf(app_lang('download_files'), $total_files);
    }

    $content .= view("includes/timeline_preview", array("files" => $files, "is_message_row" => true));
    $content .= anchor(get_uri("messages/download_message_files/" . $reply_info->id), "<i data-feather='paperclip' class='icon-16 me-1'></i>" . $download_lang, array("title" => $download_lang));
}

$is_me = $reply_info->from_user_id === $login_user->id;

$avatar = "";
if (!$is_me) {
    $avatar_image = " <img alt='...' src='" . get_avatar($reply_info->user_image) . "' /> ";
    if ($reply_info->user_type == "client") {
        $avatar = get_client_contact_profile_link($reply_info->from_user_id, $avatar_image, array("class" => "dark strong avatar-link"));
    } else {
        $avatar = get_team_member_profile_link($reply_info->from_user_id, $avatar_image, array("class" => "dark strong avatar-link"));
    }
}

$prev = $prev_info ?? null;
$next = $next_info ?? null;

echo view("includes/chat_message", array(
    "message_id" => $reply_info->id,
    "is_me" => $is_me,
    "content" => $content,
    "avatar" => $avatar,
    "sender_name" => $is_me ? "" : esc($reply_info->user_name),
    "created_at" => $reply_info->created_at,
    "sender_key" => $reply_info->from_user_id,
    "prev_sender_key" => $prev ? $prev->from_user_id : null,
    "next_sender_key" => $next ? $next->from_user_id : null
));
