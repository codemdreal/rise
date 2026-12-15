<?php
//collapsed by the setting ticket_comments_default_view (Tickets::_get_collapsed_ticket_comment_ids), the header row expands it
$comment_collapsed = isset($collapsed) && $collapsed;
?>
<div id="ticket-comment-<?php echo $comment->id; ?>" class="b-b p10 m0 text-break bg-white comment-highlight-section comment-container ticket-comment-container <?php echo $comment->is_note ? "note-background" : "" ?> <?php echo $comment_collapsed ? "ticket-comment-collapsed" : ""; ?>">
    <div class="d-flex">
        <div class="flex-shrink-0 mr10">
            <span class="avatar avatar-xs">
                <?php if (!$comment->created_by || $comment->created_by == 999999999) { ?>
                    <img src="<?php echo get_avatar("system_bot"); ?>" alt="..." />
                <?php } else { ?>
                    <img src="<?php echo get_avatar($comment->created_by_avatar); ?>" alt="..." />
                <?php
                }
                ?>
            </span>
        </div>
        <div class="w-100 ticket-comment-main">
            <div class="ticket-comment-header" aria-expanded="<?php echo $comment_collapsed ? "false" : "true"; ?>">
                <?php
                if ($comment->created_by == 999999999) {
                    //user is an app boot for auto reply tickets
                    echo "<span class='dark strong'>" . get_setting('app_title') . "</span>";
                } else if (!$comment->created_by && $comment->creator_email) {
                    //user is an undefined client from email
                    $sender_type = (isset($ticket_lead) && $ticket_lead) ? app_lang("lead") : app_lang("unknown_client");
                    echo "<span class='dark strong'>" . $comment->creator_name . " [" . $sender_type . "]" . "</span>";
                } else {
                    if ($comment->user_type === "staff") {
                        echo get_team_member_profile_link($comment->created_by, $comment->created_by_user, array("class" => "dark strong"));
                    } else if ($comment->user_type === "lead") {
                        echo get_lead_contact_profile_link($comment->created_by, $comment->created_by_user, array("class" => "dark strong")) . " <span class='dark strong'>[" . app_lang("lead") . "]</span>";
                    } else {
                        echo get_client_contact_profile_link($comment->created_by, $comment->created_by_user, array("class" => "dark strong"));
                    }
                }
                ?>
                <small><span class="text-off"><?php echo format_to_relative_time($comment->created_at); ?></span></small>

                <?php
                //the receiving email server's DKIM/DMARC check of the sender (email piping)
                $comment_email_authentication = isset($comment->email_authentication) ? $comment->email_authentication : "";
                if ($login_user->user_type == "staff" && ($comment_email_authentication === "passed" || $comment_email_authentication === "failed")) {
                    $is_verified = $comment_email_authentication === "passed";
                    ?>
                    <small class="ml5 <?php echo $is_verified ? "text-success" : "text-warning"; ?>" title="<?php echo app_lang($is_verified ? "verified_sender_help_message" : "unverified_sender_help_message"); ?>"><i data-feather="<?php echo $is_verified ? "shield" : "shield-off"; ?>" class="icon-14"></i> <?php echo app_lang($is_verified ? "verified_sender" : "unverified_sender"); ?></small>
                <?php } ?>

                <?php
                $quick_ai_assistant_target = "quick-ai-assistant-content-" . make_random_string(5);
                if ($login_user->user_type == "staff") { ?>
                    <span class="float-end dropdown comment-dropdown">
                        <div class="text-off dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="true">
                            <i data-feather="chevron-down" class="icon-16 clickable"></i>
                        </div>
                        <ul class="dropdown-menu dropdown-menu-end" role="menu">

                            <?php
                            $pin_status = "";
                            $unpin_status = "";

                            if ($comment->pinned_comment_status) {
                                $pin_status = "hide";
                                $unpin_status = "";
                            } else {
                                $pin_status = "";
                                $unpin_status = "hide";
                            }
                            ?>

                            <?php if ($comment->is_note) { ?>
                                <li role="presentation"><a href="javascript:;" title="<?php echo app_lang('insert_into_editor') ?>" class="insert-into-editor-button dropdown-item"><span data-feather="clipboard" class="icon-16"></span> <?php echo app_lang('insert_into_editor'); ?></a></li>
                            <?php } else { ?>
                                <li role="presentation"><?php echo js_anchor("<i data-feather='map-pin' class='icon-16'></i> " . app_lang('pin_comment'), array("id" => "pin-comment-button-$comment->id", "class" => "dropdown-item pin-comment-button $pin_status", 'title' => app_lang('pin_comment'), "data-action-url" => get_uri("tickets/pin_comment/" . $comment->id), "data-pin-comment-id" => $comment->id)); ?> </li>
                                <li role="presentation"><?php echo ajax_anchor(get_uri("tickets/pin_comment/" . $comment->id . "/" . $comment->ticket_id), "<i data-feather='map-pin' class='icon-16'></i> " . app_lang('unpin_comment'), array("id" => "unpin-comment-button-$comment->id", "class" => "dropdown-item unpin-comment-button $unpin_status", 'title' => app_lang('unpin_comment'), "data-pin-comment-id" => $comment->id, "data-fade-out-on-success" => "#pinned-comment-$comment->id")); ?> </li>
                            <?php } ?>

                            <li role="presentation"><?php echo ajax_anchor(get_uri("tickets/delete_comment/$comment->id"), "<i data-feather='x' class='icon-16'></i> " . app_lang('delete'), array("class" => "dropdown-item", "title" => app_lang('delete'), "data-fade-out-on-success" => "#ticket-comment-$comment->id")); ?> </li>
                        </ul>
                    </span>
                    
                    <span class="float-end">
                        <?php echo view("ai_client/quick_ai_assistant", array(
                            "content_source" => "#" . $quick_ai_assistant_target,
                            "target_input_field" => ""
                        )); ?>
                    </span>
                <?php } ?>

                <?php if (!$comment->created_by && $comment->creator_email && !(isset($ticket_lead) && $ticket_lead)) { //the lead's name is in the header ?>
                    <div class="block text-off"><?php echo $comment->creator_email; ?></div>
                <?php } ?>

                <?php
                //one line of the message, shown while it's collapsed
                $comment_snippet = preg_replace('/<\/?(br|p|div|li|h\d|tr|td|ul|ol|table|blockquote)\b[^>]*>/i', " ", (string) $comment->description);
                $comment_snippet = preg_replace('/<(style|script)\b[^>]*>.*?<\/\1>/is', " ", $comment_snippet);
                $comment_snippet = trim(preg_replace('/\s+/u', " ", html_entity_decode(strip_tags($comment_snippet), ENT_QUOTES, "UTF-8")));
                ?>
                <div class="ticket-comment-snippet text-off">
                    <?php if ($comment->files) { ?><i data-feather="paperclip" class="icon-14"></i> <?php } ?>
                    <?php echo esc(mb_substr($comment_snippet, 0, 200)); ?>
                </div>
            </div>

            <div class="ticket-comment-body">

            <?php if ($comment->is_note) {
                echo "<textarea id='ticket-comment-description' class='hide'>" . $comment->description . "</textarea>";
            } ?>

            <div class="quick-ai-assistant-message ticket-comment-content" data-quick-ai-assistant-message-type="<?php echo ($comment->user_type === "client" || $comment->user_type === "lead") ? "user" : "assistant"; ?>" id="<?php echo $quick_ai_assistant_target; ?>">
                    <?php
                    $files = array();
                    if ($comment->files) {
                        $files = unserialize($comment->files);
                    }

                    $comment_description = "";
                    if ($comment->description) {
                        $comment_description = custom_nl2br(link_it(process_images_from_content($comment->description)), true);

                        foreach ($files as $key => $attachment) {
                            if (
                                !get_array_value($attachment, "content_id") ||
                                !str_contains($comment_description, "cid:" . get_array_value($attachment, "content_id"))
                            ) {
                                continue;
                            }

                            $url = get_source_url_of_file($attachment, get_setting("timeline_file_path"), "thumbnail");
                            $comment_description = str_replace("cid:" . get_array_value($attachment, "content_id"), $url, $comment_description);

                            // don't show this file anymore as attachment
                            unset($files[$key]);
                        }
                    }

                    echo $comment_description;
                    ?>
            </div>

            <div class="comment-image-box clearfix">

                <?php
                if ($files) {
                    $total_files = count($files);
                    echo view("includes/timeline_preview", array("files" => $files));

                    if ($total_files) {
                        $download_caption = app_lang('download');
                        if ($total_files > 1) {
                            $download_caption = sprintf(app_lang('download_files'), $total_files);
                        }
                        echo "<i data-feather='paperclip' class='icon-16'></i>";
                        echo anchor(get_uri("tickets/download_comment_files/" . $comment->id), $download_caption, array("class" => "float-end", "title" => $download_caption));
                    }
                }

                ?>
            </div>
            </div><!-- /.ticket-comment-body -->
        </div>
    </div>
</div>