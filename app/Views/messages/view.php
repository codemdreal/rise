<div class="message-container-<?php echo $message_info->id; ?> list-details-body" data-total_messages="<?php echo $found_rows ?>">
    <?php
    $message_user_id = $message_info->from_user_id;
    $to_label = "";
    if ($mode === "sent_items" && $is_reply != "1" || $mode === "inbox" && $is_reply == "1") {
        $message_user_id = $message_info->to_user_id;
        $to_label = app_lang("to") . ": ";
    }

    if ($message_info->user_type == "client") {
        $message_user_link = get_client_contact_profile_link($message_user_id, $message_info->user_name, array("class" => "dark strong"));
    } else {
        $message_user_link = get_team_member_profile_link($message_user_id, $message_info->user_name, array("class" => "dark strong"));
    }

    echo view("includes/list_details_header", array(
        "title" => $message_info->subject,
        "subtitle" => $to_label . $message_user_link,
        "menu_items" => array(
            js_anchor("<i data-feather='x' class='icon-16'></i> " . app_lang('delete'), array("class" => "dropdown-item", "title" => app_lang('delete'), "data-id" => $message_info->id, "data-action-url" => get_uri("messages/delete_my_messages/$message_info->id"), "data-action" => "delete-confirmation", "data-success-callback" => "onMessageDeleted"))
        )
    ));
    ?>

    <div id="js-message-preview-messages" class="chat-preview-messages p15">
        <?php
        //the first message, then the older replies (load more) and the latest ones
        $has_more_replies = $found_rows > count($replies);
        echo view("messages/chat/single_message", array("reply_info" => $first_message, "next_info" => $has_more_replies ? null : get_array_value($replies, 0)));

        if ($has_more_replies) {
        ?>
            <div id="load-messages" class="text-center mt10 mb10">
                <?php echo js_anchor(app_lang("load_more"), array("class" => "btn btn-default spinning-btn", "title" => app_lang("load_more"), "id" => "load-more-messages-link")); ?>
            </div>
        <?php } ?>
        <div id="js-message-replies">
            <div id="load-more-messages-container"></div>
            <?php echo view("messages/reply_rows", array("replies" => $replies)); ?>
        </div>
    </div>

    <?php
    echo view("includes/chat_reply_box", array(
        "form_id" => "message-reply-form",
        "form_url" => get_uri("messages/reply"),
        "hidden_fields" => array("message_id" => $message_info->id),
        "textarea_id" => "js-message-reply-textarea",
        "textarea_name" => "reply_message",
        "placeholder" => app_lang("write_a_reply"),
        "show_upload" => true,
        "extra_buttons" => view("ai_client/quick_ai_assistant", array("target_input_field" => "#js-message-reply-textarea", "wrapper_class" => "ms-2")),
        "submit_on_enter" => true
    ));
    ?>
    <script type="text/javascript">
        $(document).ready(function() {
            var $messages = $("#js-message-preview-messages");
            $messages.scrollTop($messages[0].scrollHeight);

            $("#message-reply-form").appForm({
                isModal: false,
                showLoader: false,
                beforeAjaxSubmit: function() {
                    $("#message-reply-form").append('<div id="fast-loader" class="fast-line"></div>');
                },
                onAjaxSuccess: function() {
                    $("#message-reply-form #fast-loader").remove();
                },
                onSuccess: function(result) {
                    $("#js-message-reply-textarea").val("").css("height", "");
                    $("#js-message-replies").append(result.data);
                    feather.replace();
                    $messages.scrollTop($messages[0].scrollHeight);
                    if (window.formDropzone) {
                        window.formDropzone['message-reply-form-dropzone'].removeAllFiles();
                    }
                }
            });

            //older replies, keep the scroll position (local: the chat box has its own loadMoreMessages)
            $("#load-more-messages-link").click(function() {
                var scrollHeight = $messages[0].scrollHeight,
                    $link = $(this).addClass("spinning");

                appAjaxRequest({
                    url: "<?php echo get_uri('messages/view_messages'); ?>",
                    type: "POST",
                    data: {
                        message_id: "<?php echo $message_info->id; ?>",
                        top_message_id: $("#js-message-replies .js-chat-msg").first().attr("data-message_id")
                    },
                    success: function(response) {
                        $link.removeClass("spinning");
                        $("#load-more-messages-container").prepend(response);
                        feather.replace();
                        $messages.scrollTop($messages.scrollTop() + $messages[0].scrollHeight - scrollHeight);

                        if ($("<div>").html(response).find(".js-chat-msg").length < 10) {
                            $("#load-messages").remove(); //no more messages left
                        }
                    }
                });
            });
        });
    </script>
</div>