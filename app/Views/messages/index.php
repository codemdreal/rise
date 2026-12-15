<div id="page-content" class="page-wrapper clearfix">
    <div class="list-details-view" id="messages-page">
        <div class="list-details-list">
            <div class="card">
                <ul id="messages-source-tabs" class="nav nav-tabs bg-white title" role="tablist">
                    <?php if ($show_messages) { ?>
                        <li><a role="presentation" data-bs-toggle="tab" href="javascript:;" data-bs-target="#messages-source" data-source="messages" class="<?php echo $source === "messages" ? "active" : ""; ?>"><?php echo app_lang("messages"); ?></a></li>
                    <?php } ?>
                    <?php if ($show_ai_chats) { ?>
                        <li><a role="presentation" data-bs-toggle="tab" href="javascript:;" data-bs-target="#ai-chats-source" data-source="ai_chats" class="<?php echo $source === "ai_chats" ? "active" : ""; ?>"><?php echo app_lang("ai_chats"); ?><?php echo $waiting_ai_chats ? " <span class='badge bg-primary ms-1'>" . $waiting_ai_chats . "</span>" : ""; ?></a></li>
                    <?php } ?>
                    <?php if ($show_messages) { ?>
                        <div class="tab-title clearfix no-border">
                            <div class="title-button-group">
                                <?php echo modal_anchor(get_uri("messages/modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('compose'), array("class" => "btn btn-default", "title" => app_lang('send_message'))); ?>
                            </div>
                        </div>
                    <?php } ?>
                </ul>

                <div class="tab-content">
                    <?php if ($show_messages) { ?>
                        <div role="tabpanel" class="tab-pane fade <?php echo $source === "messages" ? "show active" : ""; ?>" id="messages-source">
                            <div class="table-responsive">
                                <table id="message-table" class="display no-thead no-padding clickable" cellspacing="0" width="100%">
                                </table>
                            </div>
                        </div>
                    <?php } ?>
                    <?php if ($show_ai_chats) { ?>
                        <div role="tabpanel" class="tab-pane fade <?php echo $source === "ai_chats" ? "show active" : ""; ?>" id="ai-chats-source">
                            <div class="table-responsive">
                                <table id="ai-chat-table" class="display no-thead no-padding clickable" cellspacing="0" width="100%">
                                </table>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="list-details-details">
            <div id="message-details-section" class="card">
                <div class="list-details-empty">
                    <div><?php echo app_lang("select_a_message"); ?></div>
                    <i data-feather="mail" width="10rem" height="10rem"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    var loadAiChatDetails;

    $(document).ready(function() {
        var autoSelectIndex = "<?php echo $auto_select_index; ?>",
            autoSelectSource = "<?php echo $source; ?>",
            $page = $("#messages-page"),
            $details = $("#message-details-section"),
            emptyDetails = $details.html(),
            sourceUrls = {messages: "<?php echo get_uri("messages"); ?>", ai_chats: "<?php echo get_uri("messages/ai_chats"); ?>"};

        function showDetails(html) {
            $details.html(html);
            $page.addClass("list-details-open"); //phones: the details pane over the list
            feather.replace();
        }

        function showEmptyDetails() {
            $details.html(emptyDetails);
            $page.removeClass("list-details-open");
            $("#message-table tr.active, #ai-chat-table tr.active").removeClass("active");
            feather.replace();
        }

        function autoSelectRow($table, source) {
            if (autoSelectIndex && autoSelectSource === source) {
                var $tr = $table.find("[data-index=" + autoSelectIndex + "]").closest("tr");
                if ($tr.length) {
                    $tr.trigger("click");
                }
                autoSelectIndex = "";
            }
        }

        <?php if ($show_messages) { ?>
            $("#message-table").appTable({
                source: '<?php echo_uri("messages/list_data") ?>',
                columnShowHideOption: false,
                order: [[1, "desc"]],
                filterDropdown: [
                    {name: "status", class: "w150", options: <?php echo json_encode(array(array("id" => "", "text" => "- " . app_lang("all") . " -"), array("id" => "unread", "text" => app_lang("unread")))); ?>}
                ],
                columns: [
                    {title: '<?php echo app_lang("message") ?>'},
                    {visible: false},
                    {visible: false}
                ],
                onInitComplete: function() {
                    autoSelectRow($("#message-table"), "messages");
                }
            });

            /*load a message details*/
            $("#message-table").on("click", "tr", function() {
                var $row = $(this).find(".message-row");
                $(this).find(".unread").removeClass("unread");

                if (!$row.length || $(this).hasClass("active")) {
                    return;
                }

                $("#message-table tr.active, #ai-chat-table tr.active").removeClass("active");
                $(this).addClass("active");

                //to remove the row with the deleted message
                $(this).addClass("message-container-" + $row.attr("data-index"));

                appAjaxRequest({
                    url: "<?php echo get_uri("messages/view"); ?>/" + $row.attr("data-id") + "/" + $row.attr("data-mode") + "/" + $row.attr("data-reply"),
                    dataType: "json",
                    success: function(result) {
                        if (result.success) {
                            showDetails(result.data);
                        } else {
                            appAlert.error(result.message);
                        }
                    }
                });
            });
        <?php } ?>

        <?php if ($show_ai_chats) { ?>
            $("#ai-chat-table").appTable({
                source: '<?php echo_uri("ai_chats/list_data") ?>',
                smartFilterIdentity: "ai_chats_list", //a to z and _ only. should be unique to avoid conflicts
                columnShowHideOption: false,
                order: [[1, "desc"]],
                filterDropdown: <?php echo json_encode($ai_chats_filters); ?>,
                columns: [
                    {title: '<?php echo app_lang("ai_chat") ?>'},
                    {visible: false},
                    {visible: false}
                ],
                onInitComplete: function() {
                    autoSelectRow($("#ai-chat-table"), "ai_chats");
                }
            });

            //rowOnly = refresh the list row (status, assignee) and keep the open details
            loadAiChatDetails = function(chatId, rowOnly) {
                appAjaxRequest({
                    url: "<?php echo get_uri("ai_chats/view"); ?>/" + chatId,
                    dataType: "json",
                    success: function(result) {
                        if (!result.success) {
                            appAlert.error(result.message);
                            return;
                        }

                        var $row = $("#ai-chat-table [data-ai_chat_id=" + chatId + "]");
                        if ($row.length) {
                            $row.replaceWith($(result.row[0]).removeClass("unread"));
                            feather.replace();
                        }

                        if (!rowOnly) {
                            showDetails(result.data);
                            setViewingAiChat(chatId); //the view registered it as open (no notification/push of it for me)
                        }
                    }
                });
            };

            //auto refresh: the open chat's new messages + the list when a chat is added/changed
            //polling every 5 seconds, or right away on the pusher event when chat via pusher is active
            var aiChatListSignature = "",
                aiChatUpdatesBusy = false,
                aiChatUpdatesPending = false;

            function getOpenAiChat() {
                var details = window.aiChatDetails;
                return details && details.$messages.closest("body").length ? details : null;
            }

            //the chat open on my visible screen: the server skips its notifications/push for me while it's renewed (AI_chatbox::CHAT_VIEWER_TTL)
            var viewingAiChatId = 0,
                    aiChatMarkReadPending = false;

            function isOpenAiChatVisible() {
                return !document.hidden && !!getOpenAiChat();
            }

            function leaveAiChat(useBeacon) {
                if (!viewingAiChatId) {
                    return;
                }

                var url = "<?php echo get_uri("ai_chats/leave"); ?>",
                        chatId = viewingAiChatId;
                viewingAiChatId = 0;

                if (useBeacon && navigator.sendBeacon) {
                    var formData = new FormData();
                    formData.append("chat_id", chatId);
                    if (AppHelper.csrfTokenName && AppHelper.csrfHash) {
                        formData.append(AppHelper.csrfTokenName, AppHelper.csrfHash);
                    }
                    navigator.sendBeacon(url, formData);
                } else {
                    appAjaxRequest({url: url, type: "POST", dataType: "json", data: {chat_id: chatId}});
                }
            }

            function setViewingAiChat(chatId) {
                chatId = parseInt(chatId, 10) || 0;
                if (viewingAiChatId && viewingAiChatId !== chatId) {
                    leaveAiChat();
                }
                viewingAiChatId = chatId;
            }

            function checkAiChatUpdates() {
                if (aiChatUpdatesBusy) {
                    aiChatUpdatesPending = true;
                    return;
                }

                var openChat = getOpenAiChat(),
                        data = {chat_id: openChat ? openChat.chatId : "", last_message_id: openChat ? openChat.getLastMessageId() : 0};

                if (openChat) {
                    setViewingAiChat(openChat.chatId);
                    data.viewing = isOpenAiChatVisible() ? "1" : "0";
                    if (data.viewing === "1" && aiChatMarkReadPending) {
                        data.mark_read = "1";
                        aiChatMarkReadPending = false;
                    }
                } else {
                    leaveAiChat();
                }

                aiChatUpdatesBusy = true;
                appAjaxRequest({
                    url: "<?php echo get_uri("ai_chats/updates"); ?>",
                    type: "POST",
                    dataType: "json",
                    data: data,
                    success: function(result) {
                        if (openChat && openChat === getOpenAiChat()) {
                            if (result.chat_removed) {
                                showEmptyDetails();
                            } else if (result.status !== openChat.status || String(result.assigned_to || 0) !== openChat.assignedTo) {
                                loadAiChatDetails(openChat.chatId); //header actions depend on the status/assignee
                            } else {
                                openChat.appendMessages(result.html);
                            }
                        }

                        if (aiChatListSignature && result.list_signature !== aiChatListSignature) {
                            $("#ai-chat-table").appTable({reload: true});
                        }
                        aiChatListSignature = result.list_signature;
                    },
                    complete: function() {
                        aiChatUpdatesBusy = false;
                        if (aiChatUpdatesPending) {
                            aiChatUpdatesPending = false;
                            checkAiChatUpdates();
                        }
                    }
                });
            }

            function isAiChatListVisible() {
                return !document.hidden && $("#ai-chats-source").hasClass("active"); //phones hide the list while a chat is open
            }

            checkAiChatUpdates(); //the starting signature

            //the changes come as live events (rise:ai_chat_updated); check more often while the list is visible
            LiveUpdates.watch("ai_chat_list", "medium", function() {
                return $("#ai-chats-source").length > 0 && isAiChatListVisible();
            }, "ai_chat");

            $(window).on("rise:ai_chat_updated", function() {
                if (isAiChatListVisible()) {
                    checkAiChatUpdates();
                }
            });

            //back to the tab/window: catch up (and the open chat's notifications are seen now); hidden: not viewing the chat any more
            $(document).on("visibilitychange", function() {
                if (document.hidden) {
                    leaveAiChat();
                } else if (getOpenAiChat()) {
                    aiChatMarkReadPending = true;
                    checkAiChatUpdates();
                } else if (isAiChatListVisible()) {
                    checkAiChatUpdates();
                }
            });

            //keep the open chat registered as viewed (also a fallback refresh of its messages)
            setInterval(function() {
                if (isOpenAiChatVisible()) {
                    checkAiChatUpdates();
                } else if (viewingAiChatId && !getOpenAiChat()) {
                    leaveAiChat(); //closed by another action (deleted, other tab)
                }
            }, 30000);

            $(window).on("pagehide", function() {
                leaveAiChat(true);
            });

            //a notification of the open chat (sent just before it was registered): no alert, it's read
            $(window).on("rise:notification_received", function(e, data, seen) {
                var openChat = getOpenAiChat();
                if (data && openChat && parseInt(data.ai_chat_id, 10) === parseInt(openChat.chatId, 10) && isOpenAiChatVisible()) {
                    seen.handled = true;
                    aiChatMarkReadPending = true;
                    checkAiChatUpdates();
                    LiveUpdates.requestCheck(["web"]);
                }
            });

            //keep the open chat selected after a list reload
            $("#ai-chat-table").on("draw.dt", function() {
                var openChat = getOpenAiChat();
                if (openChat) {
                    $(this).find("[data-ai_chat_id=" + openChat.chatId + "]").removeClass("unread").closest("tr").addClass("active");
                }
            });

            $("#ai-chat-table").on("click", "tr", function() {
                var $row = $(this).find(".ai-chat-row");
                if (!$row.length || $(this).hasClass("active")) {
                    return;
                }

                $("#message-table tr.active, #ai-chat-table tr.active").removeClass("active");
                $(this).addClass("active");
                loadAiChatDetails($row.attr("data-ai_chat_id"));
            });
        <?php } ?>

        //conversation deleted (details header menu): remove the list row, empty the details
        function removeDeletedConversation($table, rowSelector) {
            $table.find(rowSelector).closest("tr").fadeOut(function() {
                $(this).remove();
            });
            showEmptyDetails();
            appAlert.success("<?php echo app_lang("record_deleted"); ?>", {duration: 10000});
        }

        window.onMessageDeleted = function(result) {
            removeDeletedConversation($("#message-table"), ".message-row[data-index=" + result.id + "]");
        };

        window.onAiChatDeleted = function(result) {
            removeDeletedConversation($("#ai-chat-table"), "[data-ai_chat_id=" + result.id + "]");
        };

        //switch the list: remember it in the url, start with an empty details pane
        $("#messages-source-tabs [data-source]").on("shown.bs.tab", function() {
            if (window.history && history.replaceState) {
                history.replaceState(null, "", sourceUrls[$(this).attr("data-source")]);
            }

            window.aiChatDetails = null;
            if (typeof leaveAiChat === "function") {
                leaveAiChat();
            }

            showEmptyDetails();
            $($(this).attr("data-bs-target")).find("table").DataTable().columns.adjust();

            if ($(this).attr("data-source") === "ai_chats" && typeof checkAiChatUpdates === "function") {
                checkAiChatUpdates(); //changes while the other list was open
            }
        });

        //phones: back to the list
        $details.on("click", ".js-list-details-back", function() {
            showEmptyDetails();
        });
    });
</script>
