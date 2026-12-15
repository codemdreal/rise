<?php
$user_id = $login_user->id;
?>

<div class="details-view-top-button clearfix">
    <?php
    echo view("includes/back_button", array("button_url" => get_uri("tickets/index"), "button_text" => app_lang("tickets"), "extra_class" => "float-start dark"));

    echo "<a href='javascript:;' class='reply-button dark d-sm-none pe-auto'><i data-feather='corner-up-left' class='icon-22 mr5 pe-auto'></i> " . app_lang('reply') . "</a>";
    ?>
</div>

<div class="page-content ticket-details-view xs-full-width clearfix hide-under-modal">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div id="ticket-details-top-bar"><?php echo view("tickets/top_bar"); ?></div>
                <?php echo view("tickets/details"); ?>
            </div>
        </div>
    </div>
</div>

<?php echo view("tickets/bottom_menu_bar"); ?>

<textarea id="signature-text" class="hide"><?php echo get_setting('user_' . $user_id . '_signature'); ?></textarea>

<script type="text/javascript">
    $(document).ready(function() {

        var ticketDetailsBuilder = appContentBuilder.init("<?php echo get_uri('tickets/view/' . $ticket_info->id); ?>", {
            id: "ticket-details-page-builder",
            data: {
                view_type: "ticket_meta"
            },
            reloadHooks: [{
                    type: "app_form",
                    id: "ticket-form"
                },
                {
                    type: "app_form",
                    id: "comment-form"
                },
                {
                    type: "app_form",
                    id: "change-email-form"
                },
                {
                    type: "ajax_request",
                    group: "ticket_status"
                },
                {
                    type: "app_modifier",
                    group: "ticket_info"
                },
                {
                    type: "app_table_row_update",
                    tableId: "ticket-table"
                }
            ],
            reload: function(bind, result) {
                if (window.reloadActivityLogTimelines) {
                    reloadActivityLogTimelines(); //the action may have added a log
                }

                bind("#ticket-details-top-bar", result.top_bar);
                bind("#ticket-details-ticket-info", result.ticket_info);
                bind("#ticket-details-client-info", result.client_info);
            }
        });

        var decending = "<?php echo $sort_as_decending; ?>";

        <?php if (\App\Libraries\Ticket_live_updates::is_enabled()) { ?>
            //live ticket updates (live updates poller / pusher): inform about new replies/notes before replying, keep the ticket info up to date
            //bound before $("#comment-form").appForm(), so the submit guard runs before the form is posted
            (function() {
                var ticketId = <?php echo (int) $ticket_info->id; ?>,
                    pendingHtml = "",
                    pendingFromOthers = 0,
                    notificationWhileAway = false,
                    eventName = "rise:ticket_updated.ticketDetails";

                var isThisTicketOpen = function() {
                    return $("#comment-form input[name='ticket_id']").val() == ticketId;
                };

                var getLastCommentId = function() {
                    var lastId = 0;
                    $("#ticket-comments-section .ticket-comment-container[id^='ticket-comment-']").each(function() {
                        var id = parseInt(this.id.replace("ticket-comment-", ""), 10) || 0;
                        if (id > lastId) {
                            lastId = id;
                        }
                    });
                    return lastId;
                };

                var $notice = $("<div class='ticket-live-reply-notice bg-white hide' role='status'>" +
                    "<i data-feather='message-circle' class='icon-16'></i>" +
                    "<span class='flex-grow-1'><?php echo app_lang("ticket_has_new_reply"); ?></span>" +
                    "<button type='button' class='btn btn-default btn-sm'><?php echo app_lang("view"); ?></button>" +
                    "</div>");

                //under the send box (the comment box is hidden on small screens until reply: top of the comments then)
                var placeNotice = function() {
                    if ($("#comment-form-container").is(":visible")) {
                        $("#comment-form-container").append($notice);
                    } else {
                        $("#ticket-comments-section").prepend($notice);
                    }
                };
                placeNotice();

                var markNotificationsAsRead = delayAction(function() {
                    appAjaxRequest({
                        url: "<?php echo get_uri("tickets/mark_notifications_as_read"); ?>",
                        type: "POST",
                        dataType: "json",
                        data: {
                            ticket_id: ticketId
                        },
                        success: function() {
                            if (typeof LiveUpdates !== "undefined") { //a top level const, not a window property
                                LiveUpdates.requestCheck(["web"]);
                            }
                        }
                    });
                }, 1000);

                var isSeen = function() {
                    return document.visibilityState === "visible" && isThisTicketOpen() && !pendingFromOthers;
                };

                var showPendingComments = function() {
                    if (!pendingHtml) {
                        return;
                    }

                    var $comments = $(pendingHtml).filter(".ticket-comment-container");
                    if (decending) {
                        $comments.insertAfter("#comment-form-container");
                    } else {
                        $comments.insertBefore("#comment-form-container");
                    }

                    pendingHtml = "";
                    pendingFromOthers = 0;
                    $notice.addClass("hide");
                    notificationWhileAway = false;
                    markNotificationsAsRead(); //the replies are seen now

                    if (typeof feather !== "undefined") {
                        feather.replace();
                    }

                    $comments.addClass("comment-highlight");
                    setTimeout(function() {
                        $comments.removeClass("comment-highlight");
                    }, 6000);

                    if ($comments.length) {
                        $comments.get(0).scrollIntoView({
                            behavior: "smooth",
                            block: "center"
                        });
                    }
                };

                var loadNewComments = delayAction(function() {
                    appAjaxRequest({
                        url: "<?php echo get_uri("tickets/live_comments"); ?>",
                        type: "POST",
                        dataType: "json",
                        data: {
                            ticket_id: ticketId,
                            last_comment_id: getLastCommentId()
                        },
                        success: function(result) {
                            if (!result || !result.success || !result.count || !isThisTicketOpen()) {
                                return;
                            }

                            pendingHtml = result.html;
                            pendingFromOthers = result.from_others;

                            if (pendingFromOthers) {
                                placeNotice();
                                $notice.removeClass("hide");
                            } else {
                                showPendingComments(); //added by me in another tab
                            }
                        }
                    });
                }, 500);

                var reloadTicketInfo = delayAction(function() {
                    ticketDetailsBuilder.reload();
                }, 500);

                $notice.on("click", "button", showPendingComments);

                //don't send a reply before seeing the new one
                $("#comment-form").on("submit.ticketLive", function(e) {
                    if (pendingFromOthers) {
                        e.preventDefault();
                        e.stopImmediatePropagation();
                        showPendingComments();
                        appAlert.warning("<?php echo app_lang("check_new_reply_before_sending"); ?>", {
                            duration: 10000
                        });
                        return false;
                    }
                });

                LiveUpdates.watch("ticket_details", "medium", isThisTicketOpen, "ticket");

                //a notification of this ticket while all its replies are shown here: no alert, mark it as read
                var notificationEventName = "rise:notification_received.ticketDetails";
                $(window).off(notificationEventName).on(notificationEventName, function(e, data, seen) {
                    if (!isThisTicketOpen()) {
                        $(window).off(notificationEventName);
                        return;
                    }

                    if (data && parseInt(data.ticket_id, 10) === ticketId) {
                        if (isSeen()) {
                            seen.handled = true;
                            markNotificationsAsRead();
                        } else {
                            notificationWhileAway = true;
                        }
                    }
                });

                //back to this tab: what came while away is seen now (unless the new reply bar waits)
                $(document).off("visibilitychange.ticketDetails").on("visibilitychange.ticketDetails", function() {
                    if (!isThisTicketOpen()) {
                        $(document).off("visibilitychange.ticketDetails");
                        return;
                    }
                    if (notificationWhileAway && isSeen()) {
                        notificationWhileAway = false;
                        markNotificationsAsRead();
                    }
                });

                $(window).off(eventName).on(eventName, function(e, data) {
                    if (!isThisTicketOpen()) {
                        $(window).off(eventName); //another ticket is open now (compact view) or the page changed
                        return;
                    }

                    data = data || {};
                    var changedTicketId = parseInt(data.ticket_id, 10) || 0;

                    if (!changedTicketId || changedTicketId === ticketId) {
                        //this ticket changed, or reconnected after a connection loss
                        loadNewComments();
                        reloadTicketInfo();
                    } else if (data.action === "created") {
                        var ticketUrl = ($("#ticket-table").length ? "<?php echo get_uri("tickets/compact_view/"); ?>" : "<?php echo get_uri("tickets/view/"); ?>") + changedTicketId;
                        appAlert.info("<?php echo app_lang("new_ticket_received"); ?> <a href='" + ticketUrl + "'><?php echo app_lang("view"); ?></a>", {
                            duration: 8000,
                            clearAll: false
                        });
                    }
                });
            })();
        <?php } ?>

        //the server marked the notifications of this ticket as read (compact view: refresh the badge and the list's count)
        if (typeof LiveUpdates !== "undefined") { //a top level const, not a window property
            LiveUpdates.requestCheck(["web"]);
        }
        $("#ticket-table .ticket-unread-count[data-ticket-id='<?php echo (int) $ticket_info->id; ?>']").remove();

        $("#comment-form").appForm({
            isModal: false,
            onSuccess: function(result) {

                if (decending) {
                    $(result.data).insertAfter("#comment-form-container");
                } else {
                    $(result.data).insertBefore("#comment-form-container");
                }

                appAlert.success(result.message, {
                    duration: 10000
                });

                if (result.validation_error) {
                    appAlert.error(result.message, {
                        duration: 10000
                    });
                }

                if (window.formDropzone) {
                    window.formDropzone['ticket-comment-dropzone'].removeAllFiles();
                }

                if (AppHelper.settings.enableRichTextEditor === "1") {
                    setTimeout(function() {
                        $("#description").val($("#signature-text").val());
                        initWYSIWYGEditor("#description");
                    }, 200);
                } else {
                    $("#description").val($("#signature-text").val() || "");
                }
            }
        });

        if (!$("#signature-text").val()) {
            $("#description").text() ? $("#description").text("\n" + $("#description").text()) : "";
            $("#description").focus();
        }

        if (AppHelper.settings.enableRichTextEditor === "1") {
            initWYSIWYGEditor("#description");
        }

        var $inputField = $("#description"),
            $lastFocused;


        $inputField.focus(function() {
            $lastFocused = document.activeElement;
        });

        function insertTemplate(text) {

            if (AppHelper.settings.enableRichTextEditor === "1") {
                insertHTMLintoWYSIWYGEditor($inputField, text);
            } else {
                if ($lastFocused === undefined) {
                    return;
                }

                var scrollPos = $lastFocused.scrollTop;
                var pos = 0;
                var browser = (($lastFocused.selectionStart || $lastFocused.selectionStart === "0") ? "ff" : (document.selection ? "ie" : false));

                if (browser === "ff") {
                    pos = $lastFocused.selectionStart;
                }

                var front = ($lastFocused.value).substring(0, pos);
                var back = ($lastFocused.value).substring(pos, $lastFocused.value.length);
                $lastFocused.value = front + text + back;
                pos = pos + text.length;

                $lastFocused.scrollTop = scrollPos;
            }

            //close the modal
            $("#close-template-modal-btn").trigger("click");
        }

        // Common function for inserting template
        function insertTemplateIntoEditor(template) {
            if (AppHelper.settings.enableRichTextEditor !== "1") {
                //insert only text when rich editor isn't enabled
                template = $("<div>").html(template).text();
            }

            if ($lastFocused === undefined) {
                if (AppHelper.settings.enableRichTextEditor === "1") {
                    insertTemplate(template);
                } else {
                    $("#description").text(template);
                }
            } else {
                insertTemplate(template);
            }

            // Close modal if exists
            $("#close-template-modal-btn").trigger("click");
        }

        // When clicking on the ticket template table row
        $("body").on("click", "#ticket-template-table tr", function() {
            var template = $(this).find(".js-description").html();
            insertTemplateIntoEditor(template);
        });

        //the ai triage modal sends its suggested reply
        $("body").on("insert-ticket-reply", function(e, reply) {
            insertTemplateIntoEditor(reply);
        });

        //click the header row of a message to expand/collapse it (links, buttons and menus in the header keep working)
        $("body").off("click.ticketCommentToggle").on("click.ticketCommentToggle", ".ticket-comment-header", function(e) {
            if ($(e.target).closest("a, button, input, textarea, select, .dropdown, .dropdown-menu, [data-bs-toggle], .quick-ai-assistant").length) {
                return;
            }

            var selection = window.getSelection ? window.getSelection().toString() : "";
            if (selection) {
                return; //selecting the text, not a click
            }

            var $comment = $(this).closest(".ticket-comment-container");
            $comment.toggleClass("ticket-comment-collapsed");
            $(this).attr("aria-expanded", $comment.hasClass("ticket-comment-collapsed") ? "false" : "true");
        });

        $("body").on("click", ".insert-into-editor-button", function() {
            var template = $(this).closest(".ticket-comment-container").find("#ticket-comment-description").val();
            insertTemplateIntoEditor(template);
        });

        //set value 1, when click save as button
        $("#save-as-note-button").click(function() {
            $("#is-note").val('1');
            $(this).trigger("submit");
            setTimeout(function() {
                $("#is-note").val('0');
            }, 300);
        });

        //set value 0, when click post comment button
        $("#save-ticket-comment-button").click(function() {
            $("#is-note").val('0');
        });

        $('[data-bs-toggle="tooltip"]').tooltip();

        $(".pin-comment-button").click(function() {
            var comment_id = $(this).attr('data-pin-comment-id');
            var ticketId = "<?php echo $ticket_info->id; ?>";

            appLoader.show();
            appAjaxRequest({
                url: "<?php echo get_uri("tickets/pin_comment/"); ?>/" + comment_id + "/" + ticketId,
                type: 'POST',
                dataType: "json",
                success: function(result) {
                    if (result.success) {
                        $("#ticket-pinned-comments").find(".card-body").append(result.data);
                        appLoader.hide();
                    } else {
                        appAlert.error(result.message);
                    }

                    if (result.status) {
                        $("#pin-comment-button-" + comment_id).addClass("hide");
                        $("#unpin-comment-button-" + comment_id).removeClass("hide");
                        $("#ticket-pinned-comments").removeClass("hide");
                    }
                }
            });
        });

        $(".unpin-comment-button").click(function() {
            var comment_id = $(this).attr('data-pin-comment-id');
            $("#pin-comment-button-" + comment_id).removeClass("hide");
            $("#unpin-comment-button-" + comment_id).addClass("hide");
        });

        //remove comment link from url
        var commentHash = window.location.hash;
        if (commentHash.indexOf('#ticket-comment') > -1) {
            history.replaceState("", "", window.location.pathname);
        }

        function highlightSpecificComment(commentId) {
            $(".comment-highlight-section").removeClass("comment-highlight");
            var $comment = $("#ticket-comment-" + commentId);
            $comment.addClass("comment-highlight").removeClass("ticket-comment-collapsed");
            $comment.find(".ticket-comment-header").attr("aria-expanded", "true");

            if (isMobile()) {
                // For mobile, manually scroll to the element with offset
                $('html, body').animate({
                    scrollTop: $comment.offset().top - 70
                }, 200);
            } else {
                // Default behavior for desktop
                window.location.hash = "";
                window.location.hash = "#ticket-comment-" + commentId;
            }
        }

        $(".pinned-comment-highlight-link").click(function(e) {
            var comment_id = $(this).attr('data-original-comment-link-id');
            highlightSpecificComment(comment_id);
        });

        <?php if ($can_edit_ticket) { ?>
            $('body').on('click', '[data-act=ticket-modifier]', function(e) {
                $(this).appModifier({
                    dropdownData: {
                        labels: <?php echo json_encode($label_suggestions); ?>,
                        assigned_to: <?php echo json_encode($assign_to_dropdown); ?>,
                        cc_contacts_and_emails: <?php echo json_encode($cc_contacts_dropdown); ?>,
                        status: <?php echo json_encode($status_dropdown); ?>
                    }
                });

                return false;
            });
        <?php } ?>

        //initialize mobile view layout
        initMobileViewLayout(true);
    });
</script>