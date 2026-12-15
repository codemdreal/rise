<?php
$chat_id = isset($chat_info->id) ? $chat_info->id : 0;

$agent_avatar = get_ai_agent_avatar($ai_agent_info->image, $ai_agent_info->ai_service);
?>

<?php
$chat_type = $chat_type ?? "staff";
$chat_status = $chat_status ?? "active";
$fallback_options = $fallback_options ?? array();
$is_customer_chat = $chat_type === "client" || $chat_type === "public";

//customer actions: talk to a person, create a ticket, new chat (public)
$customer_menu_items = "";
if ($is_customer_chat) {
    if (get_array_value($fallback_options, "transfer")) {
        $customer_menu_items .= '<a role="presentation" href="javascript:;" class="dropdown-item js-ai-chat-action js-ai-chat-transfer-action ' . ($chat_info ? "" : "hide") . '" data-action="transfer"><i data-feather="user" class="icon-16 me-1"></i> ' . app_lang("ai_chat_talk_to_a_person") . '</a>';
    }
    if (get_array_value($fallback_options, "ticket")) {
        $customer_menu_items .= '<a role="presentation" href="javascript:;" class="dropdown-item js-ai-chat-action ' . ($chat_info ? "" : "hide") . '" data-action="create_ticket"><i data-feather="life-buoy" class="icon-16 me-1"></i> ' . app_lang("create_a_ticket") . '</a>';
    }
    if (get_array_value($chat_urls, "new_chat")) {
        $customer_menu_items .= '<a role="presentation" href="javascript:;" class="dropdown-item js-ai-chat-new-chat ' . ($chat_info ? "" : "hide") . '"><i data-feather="plus-circle" class="icon-16 me-1"></i> ' . app_lang("ai_chat_start_new_chat") . '</a>';
    }
}
?>

<div class="rise-chat-header">
    <?php if (!($hide_back_button ?? false)) { ?>
        <div class="chat-back chat-topbar-btn" id="js-back-to-ai-chat-tabs">
            <i data-feather="chevron-left" class="icon-22"></i>
        </div>
    <?php } ?>
    <div class="chat-title">
        <div>
            <?php
            echo "<span class='avatar avatar-xs mr10'><img src='$agent_avatar' /></span>";
            echo "<span>" . esc($ai_agent_info->title) . "</span>";
            ?>
        </div>
    </div>

    <?php echo view("messages/chat/chat_header_actions", array("extra_menu_items" => $customer_menu_items, "is_public_chat" => $chat_type === "public")); ?>
</div>

<div id="js-ai-chat-status-bar" class="ai-chat-status-bar <?php echo $chat_status === "transferred" ? "" : "hide"; ?>">
    <i data-feather="user-check" class="icon-14"></i> <?php echo app_lang("ai_chat_team_member_will_reply"); ?>
</div>

<div class="rise-ai-chat-body clearfix">
    <div id="js-ai-chat-messages-container" class="clearfix"></div>
    <div id="js-ai-chat-reply-indicator"></div>
</div>

<?php
echo view("includes/chat_reply_box", array(
    "form_id" => "send-message-to-agent-form",
    "hidden_fields" => array("ai_agent_id" => $ai_agent_info->id, "chat_id" => $chat_id, "last_message_id" => ""),
    "textarea_id" => "js-ai-chat-message-textarea",
    "placeholder" => app_lang("ask_anything")
));
?>

<script type="text/javascript">
    var chatId = <?php echo isset($chat_info->id) ? $chat_info->id : 0; ?>;
    var type = "<?php echo $type; ?>";
    var aiChatUrls = <?php echo json_encode($chat_urls); ?>;
    var aiChatType = "<?php echo $chat_type; ?>";
    var aiChatStatus = "<?php echo $chat_status; ?>";
    var aiChatFallbackOptions = <?php echo json_encode($fallback_options ? $fallback_options : new \stdClass()); ?>;

    $(document).ready(function() {
        //if type is new, and no chat id then, append a welcome message
        if (type === "new" && !chatId) {
            var agentAvatar = "<?php echo $agent_avatar; ?>";

            $("#js-ai-chat-messages-container").append(
                '<div class="chat-other chat-row single-message mt-2 bot-message">' +
                '<div class="row">' +
                '<div class="col-md-12">' +

                '<div class="avatar-xs avatar mr10">' +
                '<img alt="..." src="' + agentAvatar + '" />' +
                '</div>' +

                '<div class="chat-msg js-chat-msg">' +
                '<div class="chat-msg-text">' +
                <?php echo json_encode(app_lang("initial_ai_chat_message")); ?> +
                '</div>' +
                '</div>' +

                '</div>' +
                '</div>' +
                '</div>'
            );
        }

        if (chatId) {
            loadAiChatMessages(1);
        }

        //client chat with chat via pusher: a team member's reply/transfer/status change arrives right away
        $(window).off("rise:ai_chat_updated.aiChatPanel").on("rise:ai_chat_updated.aiChatPanel", function(e, data) {
            if (chatId && $("#js-ai-chat-messages-container").length && (!data || !data.ai_chat_id || data.ai_chat_id == chatId)) {
                loadAiChatMessages(0);
            }
        });

        var aiRequestInProgress = false;

        function getAiAgentResponse() {
            if (aiRequestInProgress) {
                return;
            }

            aiRequestInProgress = true;

            var submitUrl = aiChatUrls.send_message;

            // Make streaming request using XMLHttpRequest
            var xhr = new XMLHttpRequest();
            xhr.open('POST', submitUrl, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
            xhr.setRequestHeader('Accept', 'text/event-stream');
            if (AppHelper.csrfTokenName) {
                xhr.setRequestHeader('X-CSRF-TOKEN', AppHelper.csrfHash);
            }

            // Prepare form data
            var formData = new URLSearchParams();
            formData.append('ai_agent_id', $("#send-message-to-agent-form").find("input[name='ai_agent_id']").val());
            formData.append('chat_id', chatId);
            formData.append('last_message_id', getAiChatLastMessageId());
            formData.append('message', $("#js-ai-chat-message-textarea").val());

            // clear message input box and show loading indicator
            $("#js-ai-chat-message-textarea").val("");
            $("#send-message-to-agent-form").append('<div id="fast-loader" class="fast-line"></div>');
            $(".bot-message").remove();

            // --- Streaming parse state ---
            // processedLength tracks how much of xhr.responseText we've already
            // consumed into complete events. Any trailing partial event (cut off
            // mid-chunk) is held back and prepended to the next progress tick.
            var processedLength = 0;

            // --- Render queue state ---
            // Events are parsed as soon as they're available, but actually
            // *rendered* one at a time via requestAnimationFrame so that a
            // batch of events arriving together (common on Apache/PHP-FPM)
            // still paints incrementally instead of all at once.
            var renderQueue = [];
            var isRendering = false;

            var tempId = getRandomAlphabet(5);

            function queueRender(rawEvent) {
                renderQueue.push(rawEvent);
                drainRenderQueue();
            }

            function drainRenderQueue() {
                if (isRendering || renderQueue.length === 0) {
                    return;
                }
                isRendering = true;

                requestAnimationFrame(function step() {
                    var rawEvent = renderQueue.shift();
                    if (rawEvent) {
                        handleSseEvent(rawEvent);
                        aiChatScrollToBottom();
                    }

                    if (renderQueue.length > 0) {
                        requestAnimationFrame(step);
                    } else {
                        isRendering = false;
                    }
                });
            }

            function appendAgentResponseBubble(processingText) {
                $("#send-message-to-agent-form #fast-loader").remove();

                // Add thinking indicator
                var agentAvater = "<?php echo $agent_avatar; ?>";
                var typingIndicator = "<div class='chat-other single-message'>" +
                    "<div class='row'>" +
                    "<div class='col-md-12'>" +
                    "<div class='avatar-xs avatar mr10'>" +
                    "<img src='" + agentAvater + "' alt='Agent Avatar'>" +
                    "</div>" +
                    "<div class='chat-msg' id='js-ai-chat-response-container-" + tempId + "'>" +
                    "<span class='processing-text' id='js-ai-processing-text-" + tempId + "'>" + processingText + "</span>" +
                    "<span class='typing-indicator'><span></span><span></span><span></span></span>" +
                    "</div>" +
                    "</div>" +
                    "</div>" +
                    "</div>";

                $("#js-ai-chat-messages-container").append(typingIndicator);
            }

            var hasError = false;

            // the ai service couldn't respond, show a notice in the agent's message bubble
            function showUnavailableNotice(message) {
                if (hasError) {
                    return;
                }

                hasError = true;

                if (!$("#js-ai-chat-response-container-" + tempId).length) {
                    appendAgentResponseBubble("");
                }

                $("#js-ai-chat-response-container-" + tempId).html(getAiUnavailableNoticeDom(message));
                feather.replace();
                aiChatScrollToBottom();
            }

            function handleSseEvent(rawEvent) {
                var $responseContainer = $("#js-ai-chat-response-container-" + tempId);

                if (rawEvent.indexOf('data: ') === 0) {
                    try {
                        var jsonData = JSON.parse(rawEvent.substring(6));

                        // if this was a new chat, set chatId now
                        if (jsonData.chat_id && chatId === 0) {
                            chatId = jsonData.chat_id;
                            $("#send-message-to-agent-form").find("input[name='chat_id']").val(chatId);
                        }

                        // the reply came as saved messages (fallback options, transfer): drop the streaming bubble
                        if (jsonData.remove_response) {
                            $("#js-ai-chat-response-container-" + tempId).closest(".chat-other").remove();
                        }

                        // render the message
                        if (jsonData.data) {
                            renderAiChatMessages(jsonData.data, true);
                        }

                        if (jsonData.chat_id) {
                            $("#js-rise-ai-assistant-wrapper .rise-chat-header .js-ai-chat-action, #js-rise-ai-assistant-wrapper .js-ai-chat-new-chat").removeClass("hide");
                            if (!jsonData.status) {
                                setAiChatStatus(aiChatStatus);
                            }
                        }

                        if (jsonData.status) {
                            setAiChatStatus(jsonData.status);
                        }

                        if (jsonData.last_message_id) {
                            $responseContainer.attr("data-message_id", jsonData.last_message_id);
                        }
                    } catch (e) {
                        console.error('Error parsing SSE "data:" event:', e, rawEvent);
                    }
                    return;
                }

                if (rawEvent.indexOf('init_agent_response') === 0 || rawEvent.indexOf('processing_tool_call') === 0) {
                    aiRequestInProgress = false;

                    var processingText = "<?php echo app_lang("thinking"); ?>";
                    if (rawEvent.indexOf('processing_tool_call') === 0) {
                        processingText = "<?php echo app_lang("processing"); ?>";
                    }

                    var $jsAiProcessingText = $("#js-ai-processing-text-" + tempId);
                    if ($jsAiProcessingText.length) {
                        // update the processing text
                        $jsAiProcessingText.html(processingText);
                    } else {
                        // the agent response is starting
                        appendAgentResponseBubble(processingText);
                    }
                    return;
                }

                // a team member answers this chat
                if (rawEvent.indexOf('human_mode') === 0) {
                    aiRequestInProgress = false;
                    $("#send-message-to-agent-form #fast-loader").remove();
                    setAiChatStatus("transferred");
                    return;
                }

                // the ai couldn't answer: offer a ticket or a person
                if (rawEvent.indexOf('support_options: ') === 0) {
                    try {
                        showAiChatSupportOptions(JSON.parse(rawEvent.substring(17)));
                    } catch (e) {
                        console.error('Error parsing SSE "support_options:" event:', e, rawEvent);
                    }
                    return;
                }

                if (rawEvent.indexOf('error: ') === 0) {
                    showUnavailableNotice(rawEvent.substring(7).trim());
                    return;
                }

                if (rawEvent.indexOf('response: ') === 0) {
                    // re-select in case the container was just created above
                    $responseContainer = $("#js-ai-chat-response-container-" + tempId);
                    if ($responseContainer.length < 1) {
                        return; // the response container is not found
                    }

                    // Remove processing and typing indicator
                    $responseContainer.find(".typing-indicator, .processing-text").remove();

                    try {
                        var data = JSON.parse(rawEvent.substring(10));

                        if (data.content) {
                            // escape it, the reply can contain html from the prompt or the training data
                            var processedContent = getAiTextAsSafeHtml(data.content);
                            $responseContainer.append(processedContent);
                        }
                    } catch (e) {
                        console.error('Error parsing SSE "response:" event:', e, rawEvent);
                    }
                }
            }

            // on streaming response
            xhr.onprogress = function(e) {
                var response = xhr.responseText;
                var newData = response.substring(processedLength);

                if (!newData) {
                    return;
                }

                var parts = newData.split('\n\n');
                var incomplete = '';

                // If the chunk doesn't end exactly on an event boundary, the
                // last part is a partial event - hold it back until more
                // data arrives in a later progress tick.
                if (!newData.endsWith('\n\n')) {
                    incomplete = parts.pop();
                }

                // Only mark as processed what we actually consumed (i.e.
                // everything except the held-back partial fragment).
                processedLength += (newData.length - incomplete.length);

                parts.forEach(function(rawEvent) {
                    rawEvent = rawEvent.trim();
                    if (rawEvent) {
                        queueRender(rawEvent);
                    }
                });
            };

            xhr.onload = function() {
                var $responseContainer = $("#js-ai-chat-response-container-" + tempId);

                // Reset request in progress flag
                aiRequestInProgress = false;

                $("#send-message-to-agent-form #fast-loader").remove();

                if (xhr.status >= 200 && xhr.status < 300) {
                    console.log('Stream complete');
                } else {
                    console.error('Request failed with status:', xhr.status);
                    showUnavailableNotice();
                }
            };

            xhr.onerror = function() {
                // Reset request in progress flag
                aiRequestInProgress = false;

                console.error('Request failed');
                showUnavailableNotice();
            };

            // Send the request
            xhr.send(formData.toString());
        }

        // Enter to send
        $("#js-ai-chat-message-textarea").keypress(function(e) {
            if (e.keyCode === 13 && !e.shiftKey) {
                getAiAgentResponse();
                $(this).attr("style", "");
                return false;
            }
        });

        $("#js-rise-ai-assistant-wrapper .message-send-button").off("click.aiChat").on("click.aiChat", function() {
            getAiAgentResponse();
        });

        $("#js-back-to-ai-chat-tabs").click(function() {
            clearAiChatPolling();
            if (aiChatUrls.new_chat) {
                loadPublicAiChat(aiChatUrls.new_chat, {});
            } else {
                loadAiAssistantTabs();
            }
        });

        $("#js-rise-ai-assistant-wrapper").off("click.aiChatAction").on("click.aiChatAction", ".js-ai-chat-action", function() {
            runAiChatAction($(this).attr("data-action"));
        });

        $("#js-rise-ai-assistant-wrapper").off("click.aiChatNew").on("click.aiChatNew", ".js-ai-chat-new-chat", function() {
            clearAiChatPolling();
            loadPublicAiChat(aiChatUrls.new_chat, {});
        });

        setAiChatStatus(aiChatStatus);

        makeDraggable("#js-rise-ai-assistant-wrapper .rise-chat-header", "#js-rise-ai-assistant-wrapper", async function(pos) {
            var currentDimensions = await IDBHelper.getValue('ai_assistant_window_dimensions') || {};

            await IDBHelper.setValue('ai_assistant_window_dimensions', {
                ...currentDimensions,
                top: pos.target.offset().top,
                left: pos.target.offset().left
            });
        });
    });

    function loadAiChatMessages(firstLoad) {
        if (!chatId) {
            return;
        }

        // checkNewMessagesAutomatically();
        appAjaxRequest({
            url: aiChatUrls.view_chat,
            type: "POST",
            dataType: "json",
            data: {
                chat_id: chatId,
                last_message_id: getAiChatLastMessageId(),
                is_first_load: firstLoad
            },
            success: function(response) {
                if (response && response.html) {
                    renderAiChatMessages(response.html, false);
                }
                if (response && response.status) {
                    setAiChatStatus(response.status);
                }
            }
        });
    }

    function getAiChatLastMessageId() {
        return $("#js-ai-chat-messages-container .chat-msg[data-message_id]").last().attr("data-message_id") || 0;
    }

    function clearAiChatPolling() {
        if (window.aiChatPollTimer) {
            clearInterval(window.aiChatPollTimer);
            window.aiChatPollTimer = null;
        }
    }

    // transferred chats: a team member answers, check for the replies
    function setAiChatStatus(status) {
        aiChatStatus = status;
        $("#js-ai-chat-status-bar").toggleClass("hide", status !== "transferred");
        $("#js-rise-ai-assistant-wrapper .js-ai-chat-transfer-action").toggleClass("hide", status === "transferred" || !chatId);

        //hide the actions menu when it has nothing to show (a new chat on phones)
        var $menu = $("#js-rise-ai-assistant-wrapper .rise-chat-header .dropdown-menu");
        $("#js-rise-ai-assistant-wrapper .rise-chat-header .more-options").toggleClass("hide", !$menu.children(":not(.hide)").length);

        if (typeof adjustAiChatBodyHeight === "function") {
            adjustAiChatBodyHeight();
        }

        clearAiChatPolling();
        if (status === "transferred" && chatId && typeof LiveUpdates !== "undefined" && window.AppHelper && AppHelper.userId) {
            //signed in: the team member's replies come as live events (rise:ai_chat_updated)
            var watchedChatId = chatId;
            LiveUpdates.watch("ai_chat_panel", "fast", function() {
                return chatId === watchedChatId && $("#js-ai-chat-messages-container").length > 0 && !$("#js-rise-ai-assistant-wrapper").hasClass("hide");
            }, "ai_chat");
        } else if (status === "transferred" && chatId) {
            //visitors (not signed in) check by themselves
            window.aiChatPollTimer = setInterval(function() {
                if (!$("#js-ai-chat-messages-container").length || $("#js-rise-ai-assistant-wrapper").hasClass("hide")) {
                    if (!$("#js-ai-chat-messages-container").length) {
                        clearAiChatPolling();
                    }
                    return;
                }

                if (typeof NotificationHelper !== "undefined" && NotificationHelper.isChatViaPusherActive()) {
                    return; //pusher sends the changes (rise:ai_chat_updated)
                }
                loadAiChatMessages(0);
            }, 5000);
        }
    }

    function showAiChatSupportOptions(options) {
        aiChatFallbackOptions = $.extend(aiChatFallbackOptions, options);
        $("#js-ai-chat-messages-container .js-ai-chat-support-options").remove();

        var buttons = "";
        if (options.ticket) {
            buttons += '<button type="button" class="btn btn-default js-ai-chat-action" data-action="create_ticket"><i data-feather="life-buoy" class="icon-16"></i> ' + <?php echo json_encode(app_lang("create_a_ticket")); ?> + '</button>';
        }
        if (options.transfer) {
            buttons += '<button type="button" class="btn btn-default js-ai-chat-action" data-action="transfer"><i data-feather="user" class="icon-16"></i> ' + <?php echo json_encode(app_lang("ai_chat_talk_to_a_person")); ?> + '</button>';
        }

        if (buttons) {
            $("#js-ai-chat-messages-container").append('<div class="ai-chat-support-options js-ai-chat-support-options">' + buttons + '</div>');
            feather.replace();
            aiChatScrollToBottom(true);
        }
    }

    // public visitors leave their name and email before a ticket or transfer
    function showAiChatContactForm(action) {
        $("#js-ai-chat-messages-container .js-ai-chat-support-options").remove();

        var $form = $('<form class="ai-chat-contact-form general-form" method="post"></form>').attr("action", getAiChatActionUrl(action));
        $form.append(
            '<p>' + <?php echo json_encode(app_lang("ai_chat_enter_your_email")); ?> + '</p>' +
            '<input type="hidden" name="chat_id">' +
            '<input type="hidden" name="last_message_id">' +
            '<div class="form-group">' +
            '<input type="text" name="name" class="form-control" maxlength="100" placeholder="' + <?php echo json_encode(app_lang("name")); ?> + '">' +
            '</div>' +
            '<div class="form-group">' +
            '<input type="email" name="email" class="form-control" maxlength="100" placeholder="' + <?php echo json_encode(app_lang("email")); ?> + '" data-rule-required="true" data-msg-required="' + <?php echo json_encode(app_lang("field_required")); ?> + '" data-rule-email="true" data-msg-email="' + <?php echo json_encode(app_lang("enter_valid_email")); ?> + '">' +
            '</div>' +
            '<button type="submit" class="btn btn-primary"><i data-feather="send" class="icon-16"></i> ' + <?php echo json_encode(app_lang("submit")); ?> + '</button>'
        );

        $("#js-ai-chat-messages-container").append($('<div class="ai-chat-support-options js-ai-chat-support-options"></div>').append($form));

        $form.appForm({
            isModal: false,
            onSubmit: function() {
                $form.find("[name='chat_id']").val(chatId);
                $form.find("[name='last_message_id']").val(getAiChatLastMessageId());
            },
            onSuccess: function(response) {
                aiChatFallbackOptions.need_contact = false;
                showAiChatActionResponse(response);
            }
        });

        feather.replace();
        aiChatScrollToBottom(true);
        $form.find("[name='name']").focus();
    }

    function getAiChatActionUrl(action) {
        return action === "transfer" ? aiChatUrls.transfer : aiChatUrls.create_ticket;
    }

    function showAiChatActionResponse(response) {
        $("#js-ai-chat-messages-container .js-ai-chat-support-options").remove();
        if (response.html) {
            renderAiChatMessages(response.html, false);
            aiChatScrollToBottom(true);
        }
        if (response.status) {
            setAiChatStatus(response.status);
        }
    }

    function runAiChatAction(action) {
        if (!chatId) {
            return;
        }

        if (aiChatType === "public" && aiChatFallbackOptions.need_contact) {
            showAiChatContactForm(action);
            return;
        }

        appLoader.show({container: "#js-rise-ai-assistant-wrapper", css: "bottom: 40%; right: 40%;"});

        appAjaxRequest({
            url: getAiChatActionUrl(action),
            type: "POST",
            dataType: "json",
            data: {chat_id: chatId, last_message_id: getAiChatLastMessageId()},
            success: function(response) {
                appLoader.hide();
                if (!response.success) {
                    appAlert.error(response.message);
                    return;
                }

                showAiChatActionResponse(response);
            },
            error: function() {
                appLoader.hide();
            }
        });
    }

    function renderAiChatMessages(html, isMe = true) {
        appendAiChatMessage(html, isMe);
        aiChatScrollToBottom();
    }

    function appendAiChatMessage(html, isMe = true) {
        if (!html || $.trim(html) === "") return;

        var container = $("#js-ai-chat-messages-container");

        var newMessage = $(html);
        var messageId = newMessage.find(".chat-msg").attr("data-message_id");

        if (messageId) {
            var exists = container.find('.chat-msg[data-message_id="' + messageId + '"]');

            if (exists.length) {
                return;
            }
        }

        container.append(newMessage);
    }

    function aiChatScrollToBottom(force) {
        if (force || $("#js-ai-chat-message-textarea").is(":focus")) {
            $("#js-rise-ai-assistant-wrapper .rise-ai-chat-body").animate({
                scrollTop: 10000000
            }, 100);
        }
    }
</script>