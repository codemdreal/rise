<?php
use App\Libraries\Store_feedback;

$is_guest = !isset($login_user->id);
$show_form = $review_permission["allowed"];
?>
<div id="store-item-reviews" class="store-item-feedback" data-feedback-total="<?php echo $summary["total"]; ?>">
    <div class="store-review-summary d-flex flex-wrap align-items-center mb20">
        <div class="store-review-average text-center me-4">
            <div class="store-review-average-value"><?php echo $summary["total"] ? number_format($summary["average"], 1) : "-"; ?></div>
            <?php echo Store_feedback::get_stars_html($summary["average"]); ?>
            <div class="text-off font-12 mt5"><?php echo \App\Libraries\Store_feedback::get_review_count_text($summary["total"]); ?></div>
        </div>
        <div class="store-review-bars flex-grow-1">
            <?php foreach ($summary["stars"] as $star => $count) {
                $percentage = $summary["total"] ? round($count * 100 / $summary["total"]) : 0;
                ?>
                <div class="d-flex align-items-center store-review-bar-row">
                    <span class="store-review-bar-label"><?php echo $star; ?> <i data-feather="star" class="icon-14"></i></span>
                    <div class="progress flex-grow-1 mx-2"><div class="progress-bar" style="width: <?php echo $percentage; ?>%"></div></div>
                    <span class="text-off font-12 store-review-bar-count"><?php echo $count; ?></span>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php if ($own_review && $can_edit_own_review && !$show_form) { ?>
        <div class="text-off mb20"><i data-feather="info" class="icon-14"></i> <?php echo esc($review_permission["message"]); ?></div>
    <?php } ?>

    <?php if ($show_form) { ?>
        <div class="store-review-form-wrapper mb20">
            <?php if ($own_review) { ?>
                <div class="mb10">
                    <span class="strong"><?php echo app_lang("store_your_review"); ?></span>
                    <?php echo js_anchor("<i data-feather='edit-2' class='icon-14'></i> " . app_lang("edit"), array("class" => "ml10 js-store-review-edit")); ?>
                </div>
            <?php } ?>
            <form id="store-review-form" class="general-form <?php echo $own_review ? "hide" : ""; ?>">
                <input type="hidden" name="item_id" value="<?php echo $item_info->id; ?>" />
                <div class="mb10"><?php echo $own_review ? app_lang("store_edit_your_review") : app_lang("store_write_a_review"); ?></div>
                <div class="store-rating-input mb10">
                    <?php for ($i = 5; $i >= 1; $i--) { ?>
                        <input type="radio" name="rating" value="<?php echo $i; ?>" id="store-review-rating-<?php echo $i; ?>" <?php echo ($own_review && $own_review->rating == $i) ? "checked" : ""; ?> />
                        <label for="store-review-rating-<?php echo $i; ?>" title="<?php echo $i; ?>/5"><i data-feather="star" class="icon-22"></i></label>
                    <?php } ?>
                </div>
                <div class="store-feedback-form">
                    <textarea name="review" class="form-control" rows="3" maxlength="<?php echo Store_feedback::MAX_TEXT_LENGTH; ?>" placeholder="<?php echo app_lang("store_review_placeholder"); ?>"><?php echo $own_review && $own_review->review ? esc(html_entity_decode($own_review->review, ENT_QUOTES)) : ""; ?></textarea>
                    <footer class="card-footer b-a clearfix">
                        <button type="submit" class="btn btn-primary float-end"><i data-feather="send" class="icon-16"></i> <?php echo app_lang("submit"); ?></button>
                        <?php if ($own_review) { ?>
                            <button type="button" class="btn btn-default float-end mr10 js-store-review-edit"><?php echo app_lang("cancel"); ?></button>
                        <?php } ?>
                    </footer>
                </div>
            </form>
        </div>
    <?php } else if ($is_guest) { ?>
        <div class="store-feedback-signin mb20">
            <?php echo anchor(get_uri("signin?redirect=" . urlencode(\App\Libraries\Store_manager::get_item_url($item_info))), "<i data-feather='log-in' class='icon-16'></i> " . app_lang("store_review_signin_message")); ?>
        </div>
    <?php } else if (!$own_review && $review_permission["message"] && $login_user->user_type === "client") { ?>
        <div class="text-off mb20"><i data-feather="info" class="icon-14"></i> <?php echo esc($review_permission["message"]); ?></div>
    <?php } ?>

    <div id="store-review-list">
        <?php if ($reviews) { ?>
            <?php echo view("items/reviews/reviews"); ?>
        <?php } else { ?>
            <div class="text-off text-center p20"><?php echo app_lang("store_no_reviews_message"); ?></div>
        <?php } ?>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var $container = $("#store-item-reviews");

        var reloadReviews = function () {
            window.loadStoreFeedbackTab && window.loadStoreFeedbackTab("reviews", true);
        };

        $container.on("click", ".js-store-review-edit", function () {
            $("#store-review-form").toggleClass("hide");
        });

        $("#store-review-form").on("submit", function (e) {
            e.preventDefault();
            var $form = $(this);
            if (!$form.find("input[name='rating']:checked").length) {
                appAlert.error("<?php echo app_lang("store_review_rating_required"); ?>");
                return false;
            }

            var $button = $form.find("[type='submit']").attr("disabled", "disabled");
            appAjaxRequest({
                url: "<?php echo get_uri("store_reviews/save"); ?>",
                type: "POST",
                dataType: "json",
                data: $form.serialize(),
                success: function (result) {
                    $button.removeAttr("disabled");
                    if (result.success) {
                        appAlert.success(result.message, {duration: 3000});
                        reloadReviews();
                    } else {
                        appAlert.error(result.message);
                    }
                },
                error: function () {
                    $button.removeAttr("disabled");
                }
            });
        });

        $container.on("click", ".js-store-review-reply-toggle", function () {
            $(this).closest(".store-review").find(".store-review-reply-form").toggleClass("hide").find("textarea").focus();
        });

        $container.on("submit", ".store-review-reply-form", function (e) {
            e.preventDefault();
            var $form = $(this),
                $button = $form.find("[type='submit']").attr("disabled", "disabled");

            appAjaxRequest({
                url: "<?php echo get_uri("store_reviews/save_reply"); ?>",
                type: "POST",
                dataType: "json",
                data: $form.serialize(),
                success: function (result) {
                    $button.removeAttr("disabled");
                    if (result.success) {
                        $("#review-" + result.id).replaceWith(result.data);
                        feather.replace();
                    } else {
                        appAlert.error(result.message);
                    }
                },
                error: function () {
                    $button.removeAttr("disabled");
                }
            });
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

        window.storeReviewDeleted = function (result) {
            if (result.success) {
                reloadReviews();
            }
        };
    });
</script>
