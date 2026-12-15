<?php
use App\Libraries\Store_manager;
use App\Libraries\Custom_field_display;

$is_staff = isset($login_user->id) && $login_user->user_type == "staff";
$billing_cycle_text = Store_manager::get_billing_cycle_text($model_info);
?>

<div id="page-content" class="page-wrapper clearfix <?php echo Store_manager::get_image_ratio_class(); ?>">
    <!-- the same width as the store page -->
    <div class="store-grid-page">
        <div class="store-item-page">
            <?php echo view("orders/checkout_paused_notice"); ?>

            <div class="clearfix mb15">
                <a href="<?php echo get_uri("store"); ?>" class="float-start mt5 store-item-back-link"><i data-feather="arrow-left" class="icon-16"></i> <?php echo app_lang("back_to_store"); ?></a>
                <div class="float-end">
                    <?php
                    //staff tools sit in the top bar, so the buy panel looks the same for everyone
                    if ($is_staff && !empty($can_manage_items)) {
                        echo modal_anchor(get_uri("items/modal_form"), "<i data-feather='edit' class='icon-16'></i> " . app_lang('edit_item'), array("class" => "btn btn-default", "data-post-id" => $model_info->id, "title" => app_lang('edit_item')));
                        echo Store_manager::get_store_options_modal_anchor($model_info, "<i data-feather='package' class='icon-16'></i> " . app_lang('store_options'), array("class" => "btn btn-default ml10"));
                    }
                    ?>
                    <?php echo anchor(get_uri("store/process_order"), "<i data-feather='check-circle' class='icon-16'></i> " . app_lang("checkout"), array("id" => "item-checkout-button", "class" => "btn btn-success ml10 " . ($cart_items_count ? "" : "hide"))); ?>
                </div>
            </div>

            <div class="store-item-details">
                <div class="store-item-details-gallery">
                    <?php echo view("items/media_gallery", array("gallery" => array("media" => $media, "alt" => $model_info->title, "show_placeholder" => true))); ?>
                </div>

                <div class="store-item-details-panel">
                    <div class="store-item-buy-panel card">
                        <div class="card-body">
                            <div class="store-item-heading b-b">
                                <div class="store-item-title-row">
                                    <h1 class="store-item-title h3"><?php echo $model_info->title; ?></h1>
                                    <?php echo Store_manager::get_wishlist_button_html($model_info, "store-wishlist-plain"); ?>
                                </div>
                                <?php if ($model_info->description) { ?>
                                    <div class="store-item-description mt10"><?php echo custom_nl2br(link_it(process_images_from_content($model_info->description))); ?></div>
                                <?php } ?>
                                <?php
                                //short description above, then rating on the left and sales count on the right
                                $has_reviews = $reviews_enabled && $review_summary["total"];
                                $sales_count_html = Store_manager::get_item_sales_count_html($model_info);
                                if ($has_reviews || $sales_count_html) {
                                    ?>
                                    <div class="store-item-heading-meta mt10">
                                        <?php if ($has_reviews) { ?>
                                            <a href="#reviews" class="store-item-rating-link d-inline-block">
                                                <?php echo \App\Libraries\Store_feedback::get_stars_html($review_summary["average"]); ?>
                                                <span class="text-off font-12"><?php echo number_format($review_summary["average"], 1) . " (" . \App\Libraries\Store_feedback::get_review_count_text($review_summary["total"]) . ")"; ?></span>
                                            </a>
                                        <?php } ?>
                                        <?php echo $sales_count_html; ?>
                                    </div>
                                <?php } ?>
                                <?php echo Custom_field_display::render($custom_fields_list, "item_below_description", array("class" => "mt10")); ?>
                            </div>
                            <div class="store-item-price">
                                <?php echo Store_manager::get_item_old_rate_html($model_info, "store-item-old-rate"); ?><span class="store-item-rate text-primary"><?php echo to_currency($model_info->rate); ?></span><?php echo $model_info->unit_type ? "<span class='store-item-unit text-off'>/" . esc($model_info->unit_type) . "</span>" : ""; ?>
                            </div>
                            <?php if ($billing_cycle_text) { ?>
                                <div class="mb10">
                                    <?php echo Store_manager::get_billing_cycle_badge($model_info); ?>
                                    <div class="text-off mt5"><?php echo app_lang("recurring_item_client_message"); ?></div>
                                </div>
                            <?php } ?>

                            <?php if ($checkout_fields) { ?>
                                <div class="general-form pt15 mb15 b-t" id="item-checkout-fields">
                                    <?php echo view("items/checkout_fields", array("checkout_fields" => $checkout_fields, "can_add_to_cart" => true)); ?>
                                </div>
                            <?php } ?>

                            <?php
                            //the same button as the store grid (setting store_page_button), shown to staff too (like the grid)
                            if (Store_manager::get_store_page_button() === "buy_now") {
                                echo js_anchor("<i data-feather='zap' class='icon-16'></i> " . app_lang("buy_now"), array("class" => "btn btn-primary w-100 store-item-main-buy-btn item-buy-now-btn", "data-item_id" => $model_info->id, "data-has_checkout_fields" => $checkout_fields ? "1" : "0"));
                            } else if (!$model_info->added_to_cart || $checkout_fields) {
                                echo js_anchor("<i data-feather='shopping-cart' class='icon-16'></i> " . app_lang("add_to_cart"), array("class" => "btn btn-primary w-100 store-item-main-buy-btn item-add-to-cart-btn", "data-item_id" => $model_info->id, "data-has_checkout_fields" => $checkout_fields ? "1" : "0"));
                            } else {
                                echo js_anchor("<i data-feather='shopping-bag' class='icon-16'></i> " . app_lang("added_to_cart"), array("class" => "btn btn-primary w-100 store-item-main-buy-btn", "disabled" => "disabled"));
                            }

                            //custom fields placed below the buy button
                            echo Custom_field_display::render($custom_fields_list, "item_below_buy_button", array("class" => "store-item-below-buy-fields"));
                            ?>

                            <?php echo view("items/details_buttons", array("model_info" => $model_info, "context" => "page")); ?>

                            <?php
                            //extra info of the store settings (html, links, feather icons), below the buy and plugin (Demo, Docs) buttons
                            $item_details_info = trim((string) get_setting("store_item_details_info"));
                            if ($item_details_info) {
                                ?>
                                <div class="store-item-details-info mt15" id="store-item-details-info"><?php echo $item_details_info; ?></div>
                                <script type="text/javascript">
                                    if (window.feather) {
                                        feather.replace();
                                    }
                                </script>
                            <?php } ?>

                            <?php
                            //info list below the extra info: item custom fields (last updated, requirements, php version...), the unit type is shown beside the price only
                            echo Custom_field_display::render($custom_fields_list, "item_info_list", array("class" => "store-item-info-list mt15"));
                            ?>
                        </div>
                    </div>
                </div>

                <?php
                //tab order: Details | Comments | Reviews
                $feedback_tabs = array();
                if ($comments_enabled) {
                    $feedback_tabs["comments"] = array("title" => app_lang("comments"), "count" => $comments_count, "url" => get_uri("store_comments/index/" . $model_info->id));
                }
                if ($reviews_enabled) {
                    $feedback_tabs["reviews"] = array("title" => app_lang("store_reviews"), "count" => $review_summary["total"], "url" => get_uri("store_reviews/index/" . $model_info->id));
                }

                //custom fields placed in the Details tab, below the content
                $details_tab_fields_html = Custom_field_display::render($custom_fields_list, "item_details_tab", array("class" => "store-item-details-tab-fields"));
                $has_details_tab = $model_info->content || $details_tab_fields_html;

                if ($has_details_tab || $feedback_tabs) {
                    $first_feedback_type = $has_details_tab ? "" : array_key_first($feedback_tabs);
                    ?>
                    <div class="store-item-details-content">
                        <?php if ($feedback_tabs) { ?>
                            <ul class="nav nav-tabs store-item-tabs" id="store-item-tabs" role="tablist">
                                <?php if ($has_details_tab) { ?>
                                    <li class="nav-item" role="presentation"><a class="nav-link active" data-bs-toggle="tab" href="#store-item-tab-details" role="tab"><?php echo app_lang("details"); ?></a></li>
                                <?php } ?>
                                <?php foreach ($feedback_tabs as $type => $tab) { ?>
                                    <li class="nav-item" role="presentation">
                                        <a class="nav-link <?php echo $first_feedback_type === $type ? "active" : ""; ?>" data-bs-toggle="tab" href="#store-item-tab-<?php echo $type; ?>" role="tab" data-feedback="<?php echo $type; ?>" data-url="<?php echo $tab["url"]; ?>">
                                            <?php echo $tab["title"]; ?> <span class="badge store-feedback-count js-store-feedback-count" data-type="<?php echo $type; ?>" data-count="<?php echo $tab["count"]; ?>"><?php echo $tab["count"]; ?></span>
                                        </a>
                                    </li>
                                <?php } ?>
                            </ul>
                        <?php } ?>

                        <div class="tab-content">
                            <?php if ($has_details_tab) { ?>
                                <div class="tab-pane fade show active store-item-content" id="store-item-tab-details" role="tabpanel">
                                    <?php echo $model_info->content ? process_images_from_content($model_info->content) : ""; ?>
                                    <?php echo $details_tab_fields_html; ?>
                                </div>
                            <?php } ?>
                            <?php foreach ($feedback_tabs as $type => $tab) { ?>
                                <div class="tab-pane fade <?php echo $first_feedback_type === $type ? "show active" : ""; ?>" id="store-item-tab-<?php echo $type; ?>" role="tabpanel"></div>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<?php echo view("items/cart/add_to_cart_script"); ?>
<?php echo view("items/wishlist_script"); ?>

<script type="application/ld+json"><?php echo json_encode($structured_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?></script>

<script type="text/javascript">
    $(document).ready(function() {
        //show the current readable url when an old/wrong slug or store/item/<id> was opened (the page is found by the id)
        var itemUrl = "<?php echo $item_url; ?>";
        if (window.history && history.replaceState && window.location.pathname !== new URL(itemUrl, window.location.href).pathname) {
            history.replaceState(history.state, "", itemUrl + window.location.search + window.location.hash);
        }

        window.refreshAfterUpdate = true; //reload the page after editing the item

        $("#item-checkout-fields .select2").select2();

        //reviews and comments tabs are loaded on the first open, links like #comment-5 / #review-3 open them
        var loadingFeedback = {};
        window.loadStoreFeedbackTab = function(type, reload, callback) {
            var $pane = $("#store-item-tab-" + type),
                $link = $("#store-item-tabs [data-feedback='" + type + "']");

            if (!$pane.length || loadingFeedback[type]) {
                return;
            }

            if ($pane.attr("data-loaded") && !reload) {
                callback && callback();
                return;
            }

            loadingFeedback[type] = true;
            appAjaxRequest({
                url: $link.attr("data-url"),
                type: "GET",
                cache: false,
                success: function(response) {
                    loadingFeedback[type] = false;
                    $pane.html(response).attr("data-loaded", "1");
                    var total = $pane.find("[data-feedback-total]").attr("data-feedback-total");
                    if (typeof total !== "undefined") {
                        setStoreFeedbackCount(type, total * 1);
                    }
                    feather.replace();
                    callback && callback();
                },
                error: function() {
                    loadingFeedback[type] = false;
                }
            });
        };

        var setStoreFeedbackCount = function(type, count) {
            $(".js-store-feedback-count[data-type='" + type + "']").attr("data-count", count).text(count);
        };

        window.updateStoreFeedbackCount = function(type, change) {
            var $count = $(".js-store-feedback-count[data-type='" + type + "']");
            setStoreFeedbackCount(type, Math.max(0, ($count.attr("data-count") * 1 || 0) + change));
        };

        var scrollToElement = function($element) {
            if (!$element.length) {
                return;
            }

            var $scrollable = $element.closest(".scrollable-page");
            if ($scrollable.length) {
                $scrollable.scrollTop($scrollable.scrollTop() + $element.offset().top - $scrollable.offset().top - 20);
            } else {
                $element[0].scrollIntoView();
            }
        };

        $("#store-item-tabs [data-feedback]").on("show.bs.tab", function() {
            loadStoreFeedbackTab($(this).attr("data-feedback"));
        });

        var openFeedbackFromHash = function() {
            var hash = window.location.hash.replace("#", ""),
                type = /^comment/.test(hash) ? "comments" : (/^review/.test(hash) ? "reviews" : "");

            if (!type || !$("#store-item-tab-" + type).length) {
                return;
            }

            $("#store-item-tabs [data-feedback='" + type + "']").tab("show");
            loadStoreFeedbackTab(type, false, function() {
                var $target = (hash === "comments" || hash === "reviews") ? $("#store-item-tabs") : $("#" + hash);
                scrollToElement($target);
                $target.not("#store-item-tabs").addClass("store-feedback-highlight");
            });
        };

        //the first tab is a feedback tab when the item has no content
        var $activeFeedback = $("#store-item-tabs .nav-link.active[data-feedback]");
        if ($activeFeedback.length) {
            loadStoreFeedbackTab($activeFeedback.attr("data-feedback"));
        }

        openFeedbackFromHash();
        $(window).on("hashchange", openFeedbackFromHash);
    });
</script>
