<div id="store-item-comments" class="store-item-feedback" data-feedback-total="<?php echo $comments_count; ?>">
    <?php if ($can_comment) { ?>
        <form id="store-comment-form" class="general-form mb20">
            <input type="hidden" name="item_id" value="<?php echo $item_info->id; ?>" />
            <div class="d-flex store-feedback-form">
                <div class="flex-shrink-0 d-none d-sm-block">
                    <span class="avatar avatar-sm mr15"><img src="<?php echo get_avatar($login_user->image); ?>" alt="..." /></span>
                </div>
                <div class="w-100">
                    <textarea name="description" class="form-control" rows="3" maxlength="<?php echo \App\Libraries\Store_feedback::MAX_TEXT_LENGTH; ?>" placeholder="<?php echo app_lang("write_a_comment"); ?>"></textarea>
                    <footer class="card-footer b-a clearfix">
                        <button class="btn btn-primary float-end" type="submit"><i data-feather="send" class="icon-16"></i> <?php echo app_lang("post_comment"); ?></button>
                    </footer>
                </div>
            </div>
        </form>
    <?php } else { ?>
        <div class="store-feedback-signin mb20">
            <?php echo anchor(get_uri("signin?redirect=" . urlencode(\App\Libraries\Store_manager::get_item_url($item_info))), "<i data-feather='log-in' class='icon-16'></i> " . app_lang("store_comment_signin_message")); ?>
        </div>
    <?php } ?>

    <div id="store-comment-threads">
        <?php if ($threads) { ?>
            <?php echo view("items/comments/threads"); ?>
        <?php } else { ?>
            <div class="text-off text-center p20 js-store-feedback-empty"><?php echo app_lang("store_no_comments_message"); ?></div>
        <?php } ?>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var $container = $("#store-item-comments"),
            saveUrl = "<?php echo get_uri("store_comments/save"); ?>";

        var postComment = function ($form, onSuccess) {
            var $textarea = $form.find("textarea[name='description']");
            if (!$.trim($textarea.val())) {
                $textarea.focus();
                return false;
            }

            var $button = $form.find("[type='submit']").attr("disabled", "disabled");
            appAjaxRequest({
                url: saveUrl,
                type: "POST",
                dataType: "json",
                data: $form.serialize(),
                success: function (result) {
                    $button.removeAttr("disabled");
                    if (result.success) {
                        $textarea.val("");
                        onSuccess(result);
                        feather.replace();
                    } else {
                        appAlert.error(result.message);
                    }
                },
                error: function () {
                    $button.removeAttr("disabled");
                }
            });
        };

        $("#store-comment-form").on("submit", function (e) {
            e.preventDefault();
            postComment($(this), function (result) {
                $container.find(".js-store-feedback-empty").remove();
                $("#store-comment-threads").prepend(result.data);
                window.updateStoreFeedbackCount && window.updateStoreFeedbackCount("comments", 1);
            });
        });

        $container.on("submit", ".store-comment-reply-form", function (e) {
            e.preventDefault();
            var $form = $(this);
            postComment($form, function (result) {
                $("#comment-" + result.thread_id).replaceWith(result.data);
                window.updateStoreFeedbackCount && window.updateStoreFeedbackCount("comments", 1);
            });
        });

        //own comment: edit in place
        $container.on("submit", ".store-comment-edit-form", function (e) {
            e.preventDefault();
            postComment($(this), function (result) {
                $("#comment-" + result.thread_id).replaceWith(result.data);
            });
        });

        $container.on("click", ".js-store-comment-edit-toggle", function () {
            var $body = $(this).closest(".store-feedback-body"),
                $form = $body.find(".store-comment-edit-form").toggleClass("hide");

            $body.find(".store-feedback-text").toggleClass("hide", !$form.hasClass("hide"));
            if (!$form.hasClass("hide")) {
                $form.find("textarea").focus();
            }
        });

        //managers hide a comment from the public or show it again
        $container.on("click", ".js-store-comment-toggle-hidden", function () {
            var $link = $(this);
            appAjaxRequest({
                url: "<?php echo get_uri("store_comments/toggle_hidden"); ?>",
                type: "POST",
                dataType: "json",
                data: {id: $link.attr("data-id")},
                success: function (result) {
                    if (result.success) {
                        $("#comment-" + result.thread_id).replaceWith(result.data);
                        feather.replace();
                    } else {
                        appAlert.error(result.message);
                    }
                }
            });
        });

        //the reply link opens the reply box of the thread
        $container.on("click", ".js-store-comment-reply-toggle", function () {
            var $thread = $(this).closest(".store-comment-thread");
            $(this).addClass("hide");
            $thread.find(".store-comment-reply-form").removeClass("hide").find("textarea").focus();
        });

        $container.on("click", ".js-store-feedback-load-more", function () {
            var $button = $(this);
            appAjaxRequest({
                url: $button.attr("data-url"),
                type: "GET",
                success: function (response) {
                    $button.closest(".store-feedback-load-more").replaceWith(response);
                    feather.replace();
                }
            });
        });

        window.storeCommentDeleted = function (result, $target) {
            if (!result.success) {
                return;
            }

            var $message = $target.closest(".store-feedback-message"),
                $thread = $message.closest(".store-comment-thread");

            if (result.is_thread) {
                window.updateStoreFeedbackCount && window.updateStoreFeedbackCount("comments", -$thread.find(".store-feedback-message").length);
                $thread.remove();
            } else {
                window.updateStoreFeedbackCount && window.updateStoreFeedbackCount("comments", -1);
                $message.remove();
            }
        };
    });
</script>
