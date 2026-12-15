<?php
use App\Libraries\Store_feedback;
?>
<div class="store-review store-feedback-item" id="review-<?php echo $review->id; ?>">
    <div class="store-feedback-message d-flex">
        <span class="avatar avatar-xs mr10 flex-shrink-0"><img src="<?php echo get_avatar($review->created_by_avatar); ?>" alt="..." /></span>
        <div class="flex-grow-1 store-feedback-body">
            <div class="store-feedback-meta">
                <span class="strong"><?php echo esc($review->created_by_user); ?></span>
                <?php echo Store_feedback::get_stars_html($review->rating, "ml5"); ?>
                <span class="text-off font-12 ml5"><?php echo format_to_relative_time($review->created_at); ?></span>
                <?php
                if ($can_manage) {
                    echo js_anchor("<i data-feather='x' class='icon-14'></i>", array("title" => app_lang("delete"), "class" => "store-feedback-delete float-end text-off", "data-id" => $review->id, "data-action-url" => get_uri("store_reviews/delete"), "data-action" => "delete-confirmation", "data-success-callback" => "storeReviewDeleted"));
                }
                ?>
            </div>
            <?php if ($review->review) { ?>
                <div class="mt5 store-feedback-text"><?php echo Store_feedback::get_text_html($review->review); ?></div>
            <?php } ?>

            <?php if ($review->reply) { ?>
                <div class="store-review-reply d-flex mt15">
                    <span class="avatar avatar-xs mr10 flex-shrink-0"><img src="<?php echo get_avatar($review->replied_by_avatar); ?>" alt="..." /></span>
                    <div class="flex-grow-1 store-feedback-body">
                        <div class="store-feedback-meta">
                            <span class="strong"><?php echo esc($review->replied_by_user); ?></span>
                            <span class="badge store-feedback-team-badge ml5"><?php echo app_lang("store_team_badge"); ?></span>
                            <span class="text-off font-12 ml5"><?php echo format_to_relative_time($review->replied_at); ?></span>
                            <?php
                            if ($can_manage) {
                                echo js_anchor("<i data-feather='edit-2' class='icon-14'></i>", array("title" => app_lang("edit"), "class" => "float-end text-off js-store-review-reply-toggle"));
                            }
                            ?>
                        </div>
                        <div class="mt5 store-feedback-text"><?php echo Store_feedback::get_text_html($review->reply); ?></div>
                    </div>
                </div>
            <?php } else if ($can_manage) { ?>
                <div class="mt10">
                    <?php echo js_anchor("<i data-feather='corner-up-left' class='icon-14'></i> " . app_lang("reply"), array("class" => "text-off js-store-review-reply-toggle")); ?>
                </div>
            <?php } ?>

            <?php if ($can_manage) { ?>
                <form class="store-review-reply-form general-form mt10 hide">
                    <input type="hidden" name="id" value="<?php echo $review->id; ?>" />
                    <div class="store-feedback-form">
                        <textarea name="reply" class="form-control" rows="3" maxlength="<?php echo Store_feedback::MAX_TEXT_LENGTH; ?>" placeholder="<?php echo app_lang("store_review_reply_placeholder"); ?>"><?php echo $review->reply ? esc(html_entity_decode($review->reply, ENT_QUOTES)) : ""; ?></textarea>
                        <footer class="card-footer b-a clearfix">
                            <button type="submit" class="btn btn-primary float-end"><i data-feather="corner-up-left" class="icon-16"></i> <?php echo app_lang("post_reply"); ?></button>
                            <button type="button" class="btn btn-default float-end mr10 js-store-review-reply-toggle"><?php echo app_lang("cancel"); ?></button>
                        </footer>
                    </div>
                </form>
            <?php } ?>
        </div>
    </div>
</div>
