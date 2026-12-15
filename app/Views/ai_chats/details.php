<div class="ai-chat-details list-details-body" data-chat_id="<?php echo $chat_info->id; ?>">
    <?php
    //the customer is the title (the chat title is in the list)
    if ($chat_info->chat_type === "client") {
        $title = get_client_contact_profile_link($chat_info->created_by, $customer_name, array("class" => "dark"));
        $customer_info = anchor(get_uri("clients/view/" . $chat_row->client_id), esc($chat_row->company_name));
    } else {
        $title = $customer_name;
        $customer_info = esc(get_array_value($visitor_info, "email"));
    }

    $subtitle = $customer_info . "<div class='" . ($customer_info ? "mt5" : "") . "'>" . $status_badge
        . " <span class='ms-2'><i data-feather='cpu' class='icon-14'></i> " . esc($chat_row->ai_agent_name) . "</span>"
        . " <span class='ms-2'><i data-feather='user' class='icon-14'></i> " . ($chat_row->assigned_to ? esc($chat_row->assigned_to_user) : "-") . "</span>"
        . " <span class='ms-2'><i data-feather='clock' class='icon-14'></i> " . format_to_time_ago($chat_info->created_at) . "</span></div>";

    $menu_items = array(modal_anchor(get_uri("ai_chats/transfer_modal_form"), "<i data-feather='repeat' class='icon-16'></i> " . app_lang("ai_chat_transfer_to"), array("class" => "dropdown-item", "title" => app_lang("ai_chat_transfer_to"), "data-post-chat_id" => $chat_info->id)));
    if ($chat_info->status !== "active") {
        $menu_items[] = js_anchor("<i data-feather='cpu' class='icon-16'></i> " . app_lang("ai_chat_return_to_ai"), array("class" => "dropdown-item js-ai-chat-set-status", "data-status" => "active"));
    }
    if ($chat_info->status !== "closed") {
        $menu_items[] = js_anchor("<i data-feather='check-circle' class='icon-16'></i> " . app_lang("ai_chat_close_chat"), array("class" => "dropdown-item js-ai-chat-set-status", "data-status" => "closed"));
    }
    if ($can_create_ticket) {
        $menu_items[] = js_anchor("<i data-feather='life-buoy' class='icon-16'></i> " . app_lang("create_a_ticket"), array("class" => "dropdown-item js-ai-chat-create-ticket"));
    }

    if ($can_delete) {
        $menu_items[] = js_anchor("<i data-feather='x' class='icon-16'></i> " . app_lang("delete"), array("class" => "dropdown-item", "title" => app_lang("delete"), "data-id" => $chat_info->id, "data-action-url" => get_uri("ai_chats/delete"), "data-action" => "delete-confirmation", "data-success-callback" => "onAiChatDeleted"));
    }

    echo view("includes/list_details_header", array("title" => $title, "subtitle" => $subtitle, "menu_items" => $menu_items));
    ?>

    <div id="js-ai-chat-review-messages" class="chat-preview-messages p15">
        <?php echo $messages_html; ?>
    </div>

    <?php
    $reply_help = app_lang("ai_chat_reply_help") . ($can_give_feedback ? " " . app_lang("ai_chat_feedback_help") : "");
    echo view("includes/chat_reply_box", array(
        "form_id" => "ai-chat-reply-form",
        "form_url" => get_uri("ai_chats/save_reply"),
        "hidden_fields" => array("chat_id" => $chat_info->id, "last_message_id" => ""),
        "textarea_id" => "ai-chat-reply-message",
        "placeholder" => app_lang("ai_chat_write_a_reply"),
        "extra_buttons" => "<span class='text-off ms-2 p5' title='" . esc($reply_help) . "' data-bs-toggle='tooltip'><i data-feather='info' class='icon-16'></i></span>",
        "submit_on_enter" => true
    ));
    ?>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        var chatId = <?php echo $chat_info->id; ?>,
            $messages = $("#js-ai-chat-review-messages");

        function getLastMessageId() {
            return $messages.find(".chat-msg[data-message_id]").last().attr("data-message_id") || 0;
        }

        function appendMessages(html) {
            if ($.trim(html)) {
                $messages.append(html);
                feather.replace();
                $messages.scrollTop($messages[0].scrollHeight);
            }
        }

        $messages.scrollTop($messages[0].scrollHeight);
        $("#ai-chat-reply-form [data-bs-toggle='tooltip']").tooltip();

        $("#ai-chat-reply-form").appForm({
            isModal: false,
            showLoader: false,
            beforeAjaxSubmit: function(data) {
                $.each(data, function(index, obj) {
                    if (obj.name === "last_message_id") {
                        data[index]["value"] = getLastMessageId();
                    }
                });
                $("#ai-chat-reply-form").append('<div id="fast-loader" class="fast-line"></div>');
            },
            onAjaxSuccess: function() {
                $("#ai-chat-reply-form #fast-loader").remove();
            },
            onSuccess: function(result) {
                $("#ai-chat-reply-message").val("").css("height", "");
                appendMessages(result.html);
                loadAiChatDetails(chatId, true); //status/assignee may have changed
            }
        });

        $(".js-ai-chat-set-status").on("click", function() {
            appAjaxRequest({
                url: "<?php echo get_uri("ai_chats/set_status"); ?>",
                type: "POST",
                dataType: "json",
                data: {chat_id: chatId, status: $(this).attr("data-status")},
                success: function() {
                    loadAiChatDetails(chatId);
                }
            });
        });

        $(".js-ai-chat-create-ticket").on("click", function() {
            appLoader.show();
            appAjaxRequest({
                url: "<?php echo get_uri("ai_chats/create_ticket"); ?>",
                type: "POST",
                dataType: "json",
                data: {chat_id: chatId},
                success: function(result) {
                    appLoader.hide();
                    if (result.success) {
                        window.location.href = result.ticket_url;
                    } else {
                        appAlert.error(result.message);
                    }
                }
            });
        });

        //new messages are loaded by the messages page (polling or pusher events), see checkAiChatUpdates()
        window.aiChatDetails = {
            chatId: chatId,
            status: "<?php echo $chat_info->status; ?>",
            assignedTo: "<?php echo (int) $chat_info->assigned_to; ?>",
            $messages: $messages,
            getLastMessageId: getLastMessageId,
            appendMessages: appendMessages
        };
    });
</script>
