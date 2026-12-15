<div class="modal-body clearfix">
    <div class="container-fluid">
        <?php if (!$feedbacks) { ?>
            <div class="text-off text-center p20"><?php echo app_lang("no_record_found"); ?></div>
        <?php } ?>

        <?php foreach ($feedbacks as $feedback) { ?>
            <div class="d-flex pt15 pb15 b-b article-feedback-item">
                <span class="avatar avatar-xs mr10 flex-shrink-0"><img src="<?php echo get_avatar($feedback->created_by_avatar); ?>" alt="..." /></span>
                <div class="w100p">
                    <div class="mb5">
                        <strong>
                            <?php
                            if (!$feedback->created_by || !trim((string) $feedback->created_by_name)) {
                                echo app_lang("visitor");
                            } else if ($feedback->created_by_user_type == "client") {
                                echo get_client_contact_profile_link($feedback->created_by, esc($feedback->created_by_name));
                            } else {
                                echo get_team_member_profile_link($feedback->created_by, esc($feedback->created_by_name));
                            }
                            ?>
                        </strong>
                        <span class="text-off ml5"><?php echo format_to_relative_time($feedback->created_at); ?></span>
                    </div>
                    <div class="text-wrap"><?php echo nl2br(esc(html_entity_decode((string) $feedback->feedback, ENT_QUOTES))); ?></div>
                </div>
                <?php
                if ($can_delete_feedback) {
                    echo js_anchor("<i data-feather='x' class='icon-16'></i>", array("title" => app_lang("delete"), "class" => "action-option delete align-self-start flex-shrink-0 ml10", "data-id" => $feedback->id, "data-action-url" => get_uri("help/delete_article_feedback"), "data-action" => "delete-confirmation", "data-success-callback" => "onArticleFeedbackDeleted"));
                }
                ?>
            </div>
        <?php } ?>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
</div>

<script type="text/javascript">
    window.onArticleFeedbackDeleted = function(result, $target) {
        $target.closest(".article-feedback-item").fadeOut(300, function() {
            $(this).remove();
        });

        if ($("#article-table").length) {
            $("#article-table").appTable({
                reload: true
            });
        }
    };
</script>
