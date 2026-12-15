<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "store";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <?php echo form_open(get_uri("settings/save_store_settings"), array("id" => "store-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>
            <div class="card">
                <div class=" card-header">
                    <h4><?php echo app_lang("store_settings"); ?></h4>
                </div>
                <div class="card-body post-dropzone">
                    <?php
                    //section header: title + optional one line about what the settings below do
                    $section_header = function ($title, $description = "") {
                        $description_html = $description ? ("<div class='settings-section-description'>" . app_lang($description) . "</div>") : "";
                        return "<div class='settings-section-header'><h4 class='settings-section-title'>" . app_lang($title) . "</h4>" . $description_html . "</div>";
                    };
                    ?>

                    <!-- access -->
                    <div class="settings-section">
                        <?php echo $section_header("store_settings_access"); ?>

                        <div class="form-group form-switch">
                            <div class="row">
                                <label for="visitors_can_see_store_before_login" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('visitors_can_see_store_before_login'); ?></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php
                                    echo form_checkbox(
                                        "visitors_can_see_store_before_login",
                                        "1",
                                        get_setting('visitors_can_see_store_before_login') ? true : false,
                                        "id='visitors_can_see_store_before_login' class='form-check-input'"
                                    );
                                    ?>
                                    <span class="related_to_public_store_setting ml10 <?php echo get_setting("visitors_can_see_store_before_login") ? "" : "hide" ?>"><i data-feather="alert-circle" class="icon-16"></i> <?php echo app_lang('public_store_page_setting_help_message'); ?> <span><?php echo anchor("settings/general", app_lang("general_settings")); ?></span></span>
                                </div>
                                <?php if (!get_setting("client_can_access_store")) { ?>
                                    <div class="related_to_public_store_setting col-md-12 ml10 mt5 text-danger <?php echo get_setting("visitors_can_see_store_before_login") ? "" : "hide" ?>"><i data-feather="alert-triangle" class="icon-16"></i> <?php echo app_lang('public_store_page_setting_permission_error_message'); ?></div>
                                <?php } ?>
                            </div>
                        </div>

                        <div id="accept_order_before_login_area" class="form-group form-switch <?php echo (get_setting("visitors_can_see_store_before_login") && !get_setting("payment_flow")) ? "" : "hide" ?>">
                            <div class="row">
                                <label for="accept_order_before_login" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('accept_order_before_login'); ?></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php
                                    echo form_checkbox(
                                        "accept_order_before_login",
                                        "1",
                                        get_setting('accept_order_before_login') ? true : false,
                                        "id='accept_order_before_login' class='form-check-input'"
                                    );
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- checkout and payment -->
                    <div class="settings-section">
                        <?php echo $section_header("store_settings_checkout", "store_settings_checkout_description"); ?>

                        <div class="form-group">
                            <div class="row">
                                <label for="payment_flow" class=" col-md-3"><?php echo app_lang('payment_flow'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    $payment_flow_dropdown = array(
                                        "" => "-",
                                        "order_invoice_payment" => app_lang("order") . " > " . app_lang("invoice") . " > " . app_lang("payment"),
                                        "payment_order_invoice" => app_lang("payment") . " > " . app_lang("order") . " > " . app_lang("invoice"),
                                    );
                                    echo form_dropdown(
                                        "payment_flow",
                                        $payment_flow_dropdown,
                                        get_setting("payment_flow"),
                                        "class='select2 mini' id='payment-flow'"
                                    );
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div id="order_status_after_payment_area" class="form-group <?php echo get_setting("payment_flow") === "order_invoice_payment" ? "" : "hide" ?>">
                            <div class="row">
                                <label for="order_status_after_payment" class="col-md-3"><?php echo app_lang('order_status_after_payment'); ?></label>
                                <div class="col-md-9">
                                    <?php
                                    echo form_dropdown("order_status_after_payment", $order_statuses_dropdown, array(get_setting('order_status_after_payment')), "class='select2 tax-select2 mini'");
                                    //get first item
                                    $first_order_status = array_slice($order_statuses_dropdown, 1, 1);
                                    $first_order_status = $first_order_status[0];
                                    ?>
                                    <span class="ml10"><i data-feather="alert-circle" class="icon-16"></i> <?php echo app_lang('order_status_after_payment_help_message') . " " . "<b>$first_order_status</b>."; ?></span>
                                </div>
                            </div>
                        </div>

                        <div class="form-group form-switch">
                            <div class="row">
                                <label for="enable_order_note" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('enable_order_note'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('enable_order_note_help_message'); ?>"><i data-feather="help-circle" class="icon-16"></i></span></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php echo form_checkbox("enable_order_note", "1", get_setting("disable_order_note") ? false : true, "id='enable_order_note' class='form-check-input'"); ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- store page -->
                    <div class="settings-section">
                        <?php echo $section_header("store_settings_store_page"); ?>

                        <div class="form-group">
                            <div class="row">
                                <label for="store_page_button" class=" col-md-3"><?php echo app_lang('store_page_button'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    echo form_dropdown(
                                        "store_page_button",
                                        array(
                                            "" => app_lang("add_to_cart"),
                                            "buy_now" => app_lang("buy_now"),
                                        ),
                                        get_setting("store_page_button"),
                                        "class='select2 mini' id='store_page_button'"
                                    );
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="row">
                                <label class=" col-md-3"><?php echo app_lang('store_image_ratio'); ?></label>
                                <div class=" col-md-9">
                                    <div class="image-ratio-options" role="radiogroup" aria-label="<?php echo app_lang('store_image_ratio'); ?>">
                                        <?php
                                        $selected_image_ratio = \App\Libraries\Store_manager::get_image_ratio();
                                        foreach (\App\Libraries\Store_manager::get_image_ratios() as $ratio => $recommended_size) {
                                            ?>
                                            <label class="image-ratio-option" title="<?php echo $recommended_size; ?>">
                                                <input type="radio" name="store_image_ratio" value="<?php echo $ratio; ?>" <?php echo $ratio === $selected_image_ratio ? "checked" : ""; ?> />
                                                <span class="image-ratio-tile">
                                                    <span class="image-ratio-shape" style="aspect-ratio: <?php echo str_replace(":", " / ", $ratio); ?>;"></span>
                                                    <span class="image-ratio-label"><?php echo $ratio; ?></span>
                                                </span>
                                            </label>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="row">
                                <label class=" col-md-3"><?php echo app_lang('store_grid_columns'); ?></label>
                                <div class=" col-md-9">
                                    <div class="image-ratio-options" role="radiogroup" aria-label="<?php echo app_lang('store_grid_columns'); ?>">
                                        <?php
                                        $selected_grid_columns = \App\Libraries\Store_manager::get_grid_columns();
                                        foreach (array(4, 3) as $grid_columns) {
                                            ?>
                                            <label class="image-ratio-option">
                                                <input type="radio" name="store_grid_columns" value="<?php echo $grid_columns === 4 ? "" : $grid_columns; ?>" <?php echo $grid_columns === $selected_grid_columns ? "checked" : ""; ?> />
                                                <span class="image-ratio-tile">
                                                    <span class="grid-columns-shape"><?php echo str_repeat("<span></span>", $grid_columns); ?></span>
                                                    <span class="image-ratio-label"><?php echo $grid_columns; ?></span>
                                                </span>
                                            </label>
                                        <?php } ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group form-switch">
                            <div class="row">
                                <label for="show_store_item_sales_count" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('show_store_item_sales_count'); ?></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php echo form_checkbox("show_store_item_sales_count", "1", get_setting("show_store_item_sales_count") ? true : false, "id='show_store_item_sales_count' class='form-check-input'"); ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group form-switch">
                            <div class="row">
                                <label for="show_store_items_by_category" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('show_store_items_by_category'); ?></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php echo form_checkbox("show_store_items_by_category", "1", get_setting("show_store_items_by_category") ? true : false, "id='show_store_items_by_category' class='form-check-input'"); ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group form-switch">
                            <div class="row">
                                <label for="enable_store_wishlist" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('enable_store_wishlist'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('enable_store_wishlist_help'); ?>"><i data-feather="help-circle" class="icon-16"></i></span></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php echo form_checkbox("enable_store_wishlist", "1", get_setting("enable_store_wishlist") ? true : false, "id='enable_store_wishlist' class='form-check-input'"); ?>
                                </div>
                            </div>
                        </div>

                        <?php $store_banner_type = get_setting("store_banner_type"); ?>
                        <div class="form-group">
                            <div class="row">
                                <label for="store_banner_type" class=" col-md-3"><?php echo app_lang('store_banner'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    echo form_dropdown(
                                        "store_banner_type",
                                        array(
                                            "" => app_lang("image"),
                                            "html" => app_lang("html_content"),
                                            "none" => "-",
                                        ),
                                        $store_banner_type,
                                        "class='select2 mini' id='store_banner_type'"
                                    );
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div id="store-banner-width-area" class="form-group <?php echo $store_banner_type === "none" ? "hide" : ""; ?>">
                            <div class="row">
                                <label for="store_banner_width" class=" col-md-3"><?php echo app_lang('store_banner_width'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    echo form_dropdown(
                                        "store_banner_width",
                                        array(
                                            "" => app_lang("store_banner_width_items"),
                                            "full" => app_lang("store_banner_width_full"),
                                        ),
                                        get_setting("store_banner_width"),
                                        "class='select2 mini' id='store_banner_width'"
                                    );
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div id="store-banner-image-area" class="form-group <?php echo $store_banner_type ? "hide" : ""; ?>">
                            <div class="row">
                                <label class=" col-md-3"><?php echo app_lang('store_banner_image'); ?></label>
                                <div class=" col-md-9">
                                    <?php if (get_setting("banner_image_on_public_store")) { ?>
                                        <div class="float-start mr15">
                                            <img id="banner-image-on-public-store-preview" style="max-width: 300px; max-height: 80px;" src="<?php echo get_file_from_setting("banner_image_on_public_store", false, get_setting("timeline_file_path")); ?>" alt="..." />
                                        </div>
                                    <?php } ?>
                                    <div class="float-start mr15">
                                        <?php echo view("includes/dropzone_preview"); ?>
                                    </div>
                                    <div class="float-start upload-file-button btn btn-default btn-sm">
                                        <span>...</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div id="store-banner-html-area" class="form-group <?php echo $store_banner_type === "html" ? "" : "hide"; ?>">
                            <div class="row">
                                <label for="store_banner_html" class=" col-md-3"><?php echo app_lang('html_content'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    echo form_textarea(array(
                                        "id" => "store_banner_html",
                                        "name" => "store_banner_html",
                                        "value" => get_setting("store_banner_html"),
                                        "class" => "form-control font-monospace font-13",
                                        "rows" => 10,
                                        "spellcheck" => "false",
                                        "placeholder" => esc("<style>.hero { padding: 40px; background: #f2f4f6; }</style>\n<div class=\"hero\"><h2>Welcome</h2></div>")
                                    ));
                                    ?>
                                    <div class="text-off font-12 mt5"><?php echo app_lang('store_banner_html_help_message'); ?></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- featured items -->
                    <div class="settings-section">
                        <?php echo $section_header("store_featured_items"); ?>

                        <?php $is_featured_enabled = get_setting("enable_store_featured_items") ? true : false; ?>
                        <div class="form-group form-switch">
                            <div class="row">
                                <label for="enable_store_featured_items" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('show_store_featured_items'); ?></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php echo form_checkbox("enable_store_featured_items", "1", $is_featured_enabled, "id='enable_store_featured_items' class='form-check-input'"); ?>
                                </div>
                            </div>
                        </div>

                        <div id="store-featured-items-area" class="form-group <?php echo $is_featured_enabled ? "" : "hide"; ?>">
                            <div class="row">
                                <label for="store-featured-item-select" class=" col-md-3"><?php echo app_lang('items'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    echo form_input(array(
                                        "id" => "store-featured-item-select",
                                        "class" => "form-control",
                                        "placeholder" => app_lang("add_item")
                                    ));
                                    ?>
                                    <!-- store items only (available in the client portal), drag to set the order -->
                                    <div id="store-featured-items-list" class="list-group store-featured-items-list mt10">
                                        <?php
                                        foreach ($featured_items as $featured_item) {
                                            echo view("settings/store/featured_item_row", array("item_id" => $featured_item->id, "item_title" => $featured_item->title));
                                        }
                                        ?>
                                    </div>
                                    <template id="store-featured-item-template">
                                        <?php echo view("settings/store/featured_item_row", array("item_id" => "", "item_title" => "")); ?>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- item details -->
                    <div class="settings-section">
                        <?php echo $section_header("item_details"); ?>

                        <div class="form-group">
                            <div class="row">
                                <label for="store_item_view" class=" col-md-3"><?php echo app_lang('show_item_details_in'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    echo form_dropdown(
                                        "store_item_view",
                                        array(
                                            "" => app_lang("modal"),
                                            "page" => app_lang("details_page"),
                                        ),
                                        get_setting("store_item_view"),
                                        "class='select2 mini' id='store_item_view'"
                                    );
                                    ?>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <div class="row">
                                <label for="store_item_details_info" class=" col-md-3"><?php echo app_lang('store_item_details_info'); ?></label>
                                <div class=" col-md-9">
                                    <?php
                                    echo form_textarea(array(
                                        "id" => "store_item_details_info",
                                        "name" => "store_item_details_info",
                                        "value" => get_setting("store_item_details_info"),
                                        "class" => "form-control font-monospace font-13",
                                        "rows" => 4,
                                        "spellcheck" => "false",
                                        "placeholder" => esc("<i data-feather=\"shield\" class=\"icon-16\"></i> Free support. <a href=\"#\">Learn more</a>")
                                    ));
                                    ?>
                                    <div class="text-off font-12 mt5"><?php echo app_lang('store_item_details_info_help_message'); ?></div>
                                </div>
                            </div>
                        </div>

                        <?php
                        $is_details_page_view = get_setting("store_item_view") === "page";
                        foreach (array("enable_store_item_comments", "enable_store_item_reviews") as $feedback_setting) {
                            ?>
                            <div class="form-group form-switch">
                                <div class="row">
                                    <label for="<?php echo $feedback_setting; ?>" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang($feedback_setting); ?></label>
                                    <div class="col-md-9 col-xs-4 col-sm-8">
                                        <span class="store-feedback-setting inline-block" data-bs-toggle="tooltip" title="<?php echo app_lang("store_feedback_details_page_required_message"); ?>">
                                            <?php
                                            echo form_checkbox($feedback_setting, "1", ($is_details_page_view && get_setting($feedback_setting)) ? true : false, "id='$feedback_setting' class='form-check-input js-store-feedback-setting'" . ($is_details_page_view ? "" : " disabled='disabled'"));
                                            ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <!-- maintenance: pause the checkout -->
                    <?php
                    $checkout_paused = get_setting("store_checkout_paused") ? true : false;
                    $checkout_paused_until = \App\Libraries\Store_manager::get_checkout_paused_until();
                    $checkout_paused_until_date = "";
                    $checkout_paused_until_time = "";
                    if ($checkout_paused_until) {
                        $local_paused_until = convert_date_utc_to_local($checkout_paused_until);
                        $checkout_paused_until_date = date("Y-m-d", strtotime($local_paused_until));
                        $checkout_paused_until_time = get_setting("time_format") == "24_hours" ? date("H:i", strtotime($local_paused_until)) : convert_time_to_12hours_format(date("H:i:s", strtotime($local_paused_until)));
                    }
                    ?>
                    <div class="settings-section">
                        <?php echo $section_header("store_settings_maintenance", "store_settings_maintenance_description"); ?>

                        <div class="form-group form-switch">
                            <div class="row">
                                <label for="store_checkout_paused" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('store_pause_checkout'); ?></label>
                                <div class="col-md-9 col-xs-4 col-sm-8">
                                    <?php echo form_checkbox("store_checkout_paused", "1", $checkout_paused, "id='store_checkout_paused' class='form-check-input'"); ?>
                                    <span class="ml10"><i data-feather="alert-circle" class="icon-16"></i> <?php echo app_lang('store_pause_checkout_help_message'); ?></span>
                                </div>
                            </div>
                        </div>

                        <div id="store-checkout-paused-area" class="<?php echo $checkout_paused ? "" : "hide"; ?>">
                            <div class="form-group">
                                <div class="row">
                                    <label for="store_checkout_paused_until_date" class=" col-md-3"><?php echo app_lang('store_resume_checkout_at'); ?></label>
                                    <div class="col-md-9">
                                        <div class="row">
                                            <div class="col-md-4 col-sm-6 mb5">
                                                <?php
                                                echo form_input(array(
                                                    "id" => "store_checkout_paused_until_date",
                                                    "name" => "store_checkout_paused_until_date",
                                                    "value" => $checkout_paused_until_date,
                                                    "class" => "form-control",
                                                    "placeholder" => app_lang('date'),
                                                    "autocomplete" => "off"
                                                ));
                                                ?>
                                            </div>
                                            <div class="col-md-4 col-sm-6 mb5">
                                                <?php
                                                echo form_input(array(
                                                    "id" => "store_checkout_paused_until_time",
                                                    "name" => "store_checkout_paused_until_time",
                                                    "value" => $checkout_paused_until_time,
                                                    "class" => "form-control",
                                                    "placeholder" => app_lang('time'),
                                                    "autocomplete" => "off"
                                                ));
                                                ?>
                                            </div>
                                        </div>
                                        <div class="text-off font-12"><?php echo app_lang('store_resume_checkout_at_help_message'); ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="row">
                                    <label for="store_checkout_paused_message" class=" col-md-3"><?php echo app_lang('message'); ?></label>
                                    <div class="col-md-9">
                                        <?php
                                        echo form_textarea(array(
                                            "id" => "store_checkout_paused_message",
                                            "name" => "store_checkout_paused_message",
                                            "value" => get_setting("store_checkout_paused_message"),
                                            "class" => "form-control",
                                            "rows" => 3,
                                            "maxlength" => 1000,
                                            "placeholder" => app_lang("store_checkout_paused_default_message")
                                        ));
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-footer">
                    <button type="submit" class="btn btn-primary"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save'); ?></button>
                </div>
            </div>

            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#store-settings-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                if (result.success) {
                    appAlert.success(result.message, {
                        duration: 10000
                    });
                } else {
                    appAlert.error(result.message);
                }
            }
        });

        var uploadUrl = "<?php echo get_uri("uploader/upload_file"); ?>";
        var validationUrl = "<?php echo get_uri("uploader/validate_file"); ?>";

        var dropzone = attachDropzoneWithForm("#store-settings-form", uploadUrl, validationUrl, {
            maxFiles: 1
        });

        $("#store-settings-form .select2").select2();
        $('[data-bs-toggle="tooltip"]').tooltip();

        var $paymentFlow = $("#payment-flow"),
            $visitors_can_see_store_before_login = $("#visitors_can_see_store_before_login"),
            $accept_order_before_login = $("#accept_order_before_login"),
            $accept_order_before_login_area = $("#accept_order_before_login_area"),
            $order_status_after_payment_area = $("#order_status_after_payment_area");

        var toggleOptionsForPaymentFlow = function() {
            if ($paymentFlow.val() === "order_invoice_payment") {

                $accept_order_before_login_area.addClass("hide");
                $order_status_after_payment_area.removeClass("hide");
            } else if ($paymentFlow.val() === "payment_order_invoice") {

                $accept_order_before_login_area.addClass("hide");
                $order_status_after_payment_area.addClass("hide");
            } else {

                $accept_order_before_login_area.removeClass("hide");
                $order_status_after_payment_area.removeClass("hide");
            }
        };

        //comments and reviews need the details page view
        var toggleStoreFeedbackSettings = function() {
            var isDetailsPage = $("#store_item_view").val() === "page";
            $(".js-store-feedback-setting").each(function() {
                var $checkbox = $(this);

                $checkbox.prop("disabled", !isDetailsPage);
                if (!isDetailsPage) {
                    $checkbox.prop("checked", false);
                }

                $checkbox.closest(".store-feedback-setting").tooltip(isDetailsPage ? "disable" : "enable");
            });
        };

        $("#store_item_view").on("change", toggleStoreFeedbackSettings);
        toggleStoreFeedbackSettings();

        $paymentFlow.select2().on("change", function() {
            toggleOptionsForPaymentFlow();
        });

        toggleOptionsForPaymentFlow();

        $("#store_banner_type").on("change", function() {
            var bannerType = $(this).val();
            $("#store-banner-image-area").toggleClass("hide", bannerType !== "");
            $("#store-banner-html-area").toggleClass("hide", bannerType !== "html");
            $("#store-banner-width-area").toggleClass("hide", bannerType === "none");
        });

        //featured items: pick from the store items, drag to sort
        var $featuredList = $("#store-featured-items-list"),
            $featuredSelect = $("#store-featured-item-select");

        Sortable.create($featuredList[0], {
            animation: 150,
            handle: ".move-icon",
            chosenClass: "sortable-chosen",
            ghostClass: "sortable-ghost"
        });

        var getFeaturedItemsDropdown = function() {
            var addedIds = $featuredList.find(".store-featured-item").map(function() {
                return String($(this).attr("data-id"));
            }).get();

            return $.grep(<?php echo json_encode($store_items_dropdown); ?>, function(item) {
                return addedIds.indexOf(String(item.id)) === -1;
            });
        };

        //the list is read on every open, so added items drop out of it
        $featuredSelect.select2({
            data: function() {
                return {results: getFeaturedItemsDropdown()};
            },
            placeholder: "<?php echo app_lang("add_item"); ?>"
        });

        $featuredSelect.on("change", function() {
            var itemId = $featuredSelect.val(),
                item = $featuredSelect.select2("data");
            if (!itemId || !item) {
                return;
            }

            var $row = $($("#store-featured-item-template").html().trim());
            $row.attr("data-id", itemId);
            $row.find("input").val(itemId);
            $row.find(".store-featured-item-title").text(item.text);
            $featuredList.append($row);
            feather.replace();
            $featuredSelect.select2("val", "");
        });

        $featuredList.on("click", ".store-featured-item-remove", function() {
            $(this).closest(".store-featured-item").remove();
        });

        $("#enable_store_featured_items").on("click", function() {
            $("#store-featured-items-area").toggleClass("hide", !$(this).is(":checked"));
        });

        setDatePicker("#store_checkout_paused_until_date");
        setTimePicker("#store_checkout_paused_until_time");

        $("#store_checkout_paused").on("click", function() {
            $("#store-checkout-paused-area").toggleClass("hide", !$(this).is(":checked"));
        });

        $visitors_can_see_store_before_login.click(function() {
            if ($(this).is(":checked")) {
                $(".related_to_public_store_setting").removeClass("hide");
            } else {
                $(".related_to_public_store_setting").addClass("hide");
            }
        });
    });
</script>