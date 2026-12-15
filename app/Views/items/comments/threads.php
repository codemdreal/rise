<?php
foreach ($threads as $thread) {
    echo view("items/comments/thread", array("thread" => $thread, "messages" => $messages, "item_info" => $item_info, "can_comment" => $can_comment, "can_manage" => $can_manage, "login_user_id" => $login_user_id));
}

if ($total > $next_offset) {
    ?>
    <div class="text-center store-feedback-load-more">
        <?php echo js_anchor(app_lang("load_more"), array("class" => "btn btn-default btn-sm round js-store-feedback-load-more", "data-url" => get_uri("store_comments/threads/" . $item_info->id . "/" . $next_offset))); ?>
    </div>
<?php } ?>
