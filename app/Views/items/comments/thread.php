<?php
$message_view_data = array("can_manage" => $can_manage, "login_user_id" => $login_user_id);
?>
<div class="store-comment-thread" id="comment-<?php echo $thread->id; ?>" data-thread_id="<?php echo $thread->id; ?>">
    <?php echo view("items/comments/message", array_merge($message_view_data, array("message" => $thread))); ?>

    <div class="store-comment-replies">
        <?php
        $thread_messages = isset($messages[$thread->id]) ? $messages[$thread->id] : array();
        foreach ($thread_messages as $message) {
            echo view("items/comments/message", array_merge($message_view_data, array("message" => $message)));
        }
        ?>

        <?php if ($can_comment && \App\Libraries\Store_feedback::can_reply_to_comment($thread, $login_user)) { ?>
            <?php echo js_anchor("<i data-feather='corner-up-left' class='icon-14'></i> " . app_lang("reply"), array("class" => "text-off js-store-comment-reply-toggle")); ?>
            <form class="store-comment-reply-form general-form hide" data-thread_id="<?php echo $thread->id; ?>">
                <input type="hidden" name="item_id" value="<?php echo $item_info->id; ?>" />
                <input type="hidden" name="thread_id" value="<?php echo $thread->id; ?>" />
                <div class="d-flex store-feedback-form">
                    <div class="flex-shrink-0">
                        <span class="avatar avatar-xs mr10"><img src="<?php echo get_avatar($login_user->image); ?>" alt="..." /></span>
                    </div>
                    <div class="w-100">
                        <textarea name="description" class="form-control" rows="3" maxlength="<?php echo \App\Libraries\Store_feedback::MAX_TEXT_LENGTH; ?>" placeholder="<?php echo app_lang("write_a_reply"); ?>"></textarea>
                        <footer class="card-footer b-a clearfix">
                            <button class="btn btn-primary float-end" type="submit"><i data-feather="corner-up-left" class="icon-16"></i> <?php echo app_lang("post_reply"); ?></button>
                        </footer>
                    </div>
                </div>
            </form>
        <?php } ?>
    </div>
</div>
