<?php
//one chat bubble, shared by the messages (chat box, messages page) and the AI chats (chat panel, review)
//$message_id, $is_me (right side), $content (html), $avatar (img html, on the bubble's side), $sender_name (escaped; shows on hover of the avatar, or inside a left bubble without an avatar),
//$actions (links under the bubble), $created_at (utc, the time shows under the last bubble of a sender), $sender_key / $prev_sender_key / $next_sender_key (null = no message) to group the bubbles of one sender
$sender_key = $sender_key ?? "";
$prev_sender_key = $prev_sender_key ?? null;
$next_sender_key = $next_sender_key ?? null;

$is_first = $prev_sender_key === null || $prev_sender_key !== $sender_key;
$is_last = $next_sender_key === null || $next_sender_key !== $sender_key;

if ($is_first && $is_last) {
    $message_position_class = "single-message";
} elseif ($is_first) {
    $message_position_class = "first-message";
} elseif ($is_last) {
    $message_position_class = "last-message";
} else {
    $message_position_class = "middle-message";
}

$message_class = "m-row-" . $message_id;
$avatar = $avatar ?? "";
$sender_name = $sender_name ?? "";
$sender_name_html = ($sender_name && !$avatar && !$is_me) ? "<div class='chat-sender-name'>" . $sender_name . "</div>" : "";
$avatar_attrs = $sender_name ? " title='" . $sender_name . "' data-bs-toggle='tooltip' data-bs-placement='" . ($is_me ? "left" : "right") . "'" : "";
$avatar_html = $avatar ? "<div class='avatar-xs avatar chat-avatar'" . $avatar_attrs . ">" . $avatar . "</div>" : "";
$time_html = !empty($created_at) ? "<span class='chat-message-time'>" . format_to_time_ago($created_at) . "</span>" : "";
$actions = is_array($actions ?? "") ? implode("", $actions) : ($actions ?? "");
$actions_html = ($time_html || $actions) ? "<div class='chat-message-actions'>" . $time_html . $actions . "</div>" : "";
?>
<div class="<?php echo ($is_me ? "chat-me" : "chat-other") . " chat-row $message_class $message_position_class" . ($avatar ? " has-avatar" : ""); ?>">
    <div class="row">
        <div class="col-md-12">
            <?php echo $avatar_html; ?>
            <div class="chat-msg js-chat-msg" data-message_id="<?php echo $message_id; ?>"><?php echo $sender_name_html . $content; ?></div>
            <?php echo $actions_html; ?>
        </div>
    </div>
</div>

<script class="temp-script33">
    //don't show duplicate messages
    $("<?php echo '.' . $message_class; ?>").each(function() {
        $(this).nextAll("<?php echo '.' . $message_class; ?>").remove();
    });
    $("<?php echo '.' . $message_class; ?> .chat-avatar[data-bs-toggle='tooltip']").tooltip();
</script>
