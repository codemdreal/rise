<?php
use App\Libraries\Store_feedback;

$is_team_member = $message->created_by_user_type === "staff";
$is_own_comment = $login_user_id && $message->created_by == $login_user_id;
$show_hidden_mark = $message->hidden && $can_manage; //only the managers know it's hidden, the writer sees it as usual
?>
<div class="store-feedback-message d-flex<?php echo $show_hidden_mark ? " store-feedback-hidden" : ""; ?>" id="comment-message-<?php echo $message->id; ?>">
    <span class="avatar avatar-xs mr10 flex-shrink-0"><img src="<?php echo get_avatar($message->created_by_avatar); ?>" alt="..." /></span>
    <div class="flex-grow-1 store-feedback-body">
        <div class="store-feedback-meta">
            <span class="strong"><?php echo esc($message->created_by_user); ?></span>
            <?php if ($is_team_member) { ?>
                <span class="badge store-feedback-team-badge ml5"><?php echo app_lang("store_team_badge"); ?></span>
            <?php } ?>
            <?php if ($show_hidden_mark) { ?>
                <span class="badge store-feedback-hidden-badge ml5"><i data-feather="flag" class="icon-12"></i> <?php echo app_lang("store_comment_hidden"); ?></span>
            <?php } ?>
            <span class="text-off font-12 ml5"><?php echo format_to_relative_time($message->created_at); ?></span>
            <?php
            if ($can_manage) {
                echo js_anchor("<i data-feather='x' class='icon-14'></i>", array("title" => app_lang("delete"), "class" => "store-feedback-action float-end text-off ml10", "data-id" => $message->id, "data-action-url" => get_uri("store_comments/delete"), "data-action" => "delete-confirmation", "data-success-callback" => "storeCommentDeleted"));
                echo js_anchor("<i data-feather='" . ($message->hidden ? "eye" : "eye-off") . "' class='icon-14'></i>", array("title" => app_lang($message->hidden ? "store_show_comment" : "store_hide_comment"), "class" => "store-feedback-action float-end text-off ml10 js-store-comment-toggle-hidden", "data-id" => $message->id));
            }

            if ($is_own_comment) {
                echo js_anchor("<i data-feather='edit-2' class='icon-14'></i>", array("title" => app_lang("edit"), "class" => "store-feedback-action float-end text-off ml10 js-store-comment-edit-toggle"));
            }
            ?>
        </div>
        <div class="mt5 store-feedback-text"><?php echo Store_feedback::get_text_html($message->description); ?></div>

        <?php if ($is_own_comment) { ?>
            <form class="store-comment-edit-form general-form mt5 hide">
                <input type="hidden" name="id" value="<?php echo $message->id; ?>" />
                <input type="hidden" name="item_id" value="<?php echo $message->item_id; ?>" />
                <div class="store-feedback-form">
                    <textarea name="description" class="form-control" rows="3" maxlength="<?php echo Store_feedback::MAX_TEXT_LENGTH; ?>"><?php echo esc(html_entity_decode($message->description, ENT_QUOTES)); ?></textarea>
                    <footer class="card-footer b-a clearfix">
                        <button class="btn btn-primary float-end" type="submit"><i data-feather="check-circle" class="icon-16"></i> <?php echo app_lang("save"); ?></button>
                        <button class="btn btn-default float-end mr10 js-store-comment-edit-toggle" type="button"><?php echo app_lang("cancel"); ?></button>
                    </footer>
                </div>
            </form>
        <?php } ?>
    </div>
</div>
