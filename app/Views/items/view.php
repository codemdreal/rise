<div class="modal-body clearfix general-form">
    <div class="container-fluid">

        <?php
        //images, videos and video links (sorted in the item modal)
        $item_media = \App\Libraries\Item_media::get_media_list($model_info->files);
        if ($item_media) {
            ?>
            <div class="col-md-12 mb20 <?php echo \App\Libraries\Store_manager::get_image_ratio_class(); ?>">
                <?php echo view("items/media_gallery", array("gallery" => array("media" => $item_media, "alt" => $model_info->title))); ?>
            </div>
        <?php } ?>

        <div class="clearfix">
            <div class="col-md-12">
                <strong class="font-18"><?php echo $model_info->title; ?></strong>
                <?php if ($model_info->show_in_client_portal && isset($login_user->id) && $login_user->is_admin && get_setting("module_order")) { ?>
                    <span class="ml5 text-off font-11" data-bs-toggle="tooltip" data-placement="right" title="<?php echo app_lang('showing_in_client_portal'); ?>"><i data-feather="shopping-cart" class="icon-16"></i></span>
                <?php } ?>
                <?php if (($model_info->taxable || $model_info->tax_id * 1 || $model_info->tax_id2 * 1) && isset($login_user->id)) { ?>
                    <span class="ml5 text-off font-11" data-bs-toggle="tooltip" data-placement="right" title="<?php echo app_lang('taxable'); ?>"><i data-feather="file-text" class="icon-16"></i></span>
                <?php } ?>
            </div>
        </div>

        <div class="col-md-12 mb15">
            <?php echo \App\Libraries\Store_manager::get_item_old_rate_html($model_info, "font-14 mr5"); ?><span class="badge item-rate-badge font-18 strong store-item-rate"><?php echo to_currency($model_info->rate); ?></span> <?php echo $model_info->unit_type ? "/" . $model_info->unit_type : ""; ?>
            <?php echo \App\Libraries\Store_manager::get_item_sales_count_html($model_info, "ml10"); ?>
            <?php echo \App\Libraries\Store_manager::get_billing_cycle_badge($model_info, "ml10"); ?>
            <?php if (\App\Libraries\Store_manager::get_billing_cycle_text($model_info)) { ?>
                <div class="text-off mt10"><?php echo app_lang("recurring_item_client_message"); ?></div>
            <?php } ?>
        </div>

        <div class="col-md-12 mb15">
            <?php echo $model_info->description ? custom_nl2br(link_it(process_images_from_content($model_info->description))) : "-"; ?>
        </div>

        <?php if ($model_info->content) { ?>
            <div class="col-md-12 mb15 pt15 b-t store-item-content">
                <?php echo process_images_from_content($model_info->content); ?>
            </div>
        <?php } ?>

        <?php
            if (count($custom_fields_list)) {
                foreach ($custom_fields_list as $data) {
                    if ($data->value) {
                        ?>
                        <div class="col-md-12 pt10">
                            <?php echo \App\Libraries\Custom_field_display::render_field($data, array("bold_label" => true)); ?>
                        </div>
                        <?php
                    }
                }
            }
        ?>

        <?php
        $can_add_to_cart = !isset($login_user->id) || (isset($login_user->id) && $login_user->user_type == "client");
        $checkout_fields = isset($checkout_fields) ? $checkout_fields : array();
        if ($checkout_fields) {
            ?>
            <div class="col-md-12 pt15 mt10 b-t" id="item-checkout-fields">
                <?php echo view("items/checkout_fields", array("checkout_fields" => $checkout_fields, "can_add_to_cart" => $can_add_to_cart)); ?>
            </div>
        <?php } ?>

        <div class="col-md-12">
            <?php echo view("items/details_buttons", array("model_info" => $model_info, "context" => "modal")); ?>
        </div>

    </div>
</div>

<div class="modal-footer">
    <?php
    if (isset($login_user->id) && $login_user->user_type == "staff") {
        echo modal_anchor(get_uri("items/modal_form"), "<i data-feather='edit' class='icon-16'></i> " . app_lang('edit_item'), array("class" => "btn btn-default", "data-post-id" => $model_info->id, "title" => app_lang('edit_item')));
        if (get_setting("module_order")) {
            echo \App\Libraries\Store_manager::get_store_options_modal_anchor($model_info, "<i data-feather='package' class='icon-16'></i> " . app_lang('store_options'), array("class" => "btn btn-default"));
        }
    }
    ?>
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <?php
    //show add to cart/buy now button on client portal
    if ($can_add_to_cart) {
        //the same button as the store grid (setting store_page_button)
        if (\App\Libraries\Store_manager::get_store_page_button() === "add_to_cart") {
            if (!$model_info->added_to_cart || $checkout_fields) {
                echo js_anchor("<i data-feather='shopping-cart' class='icon-16'></i> " . app_lang("add_to_cart"), array("class" => "btn btn-primary item-add-to-cart-btn", "data-item_id" => $model_info->id, "data-has_checkout_fields" => $checkout_fields ? "1" : "0"));
            }
        } else {
            echo js_anchor("<i data-feather='zap' class='icon-16'></i> " . app_lang("buy_now"), array("class" => "btn btn-primary item-buy-now-btn", "data-item_id" => $model_info->id, "data-has_checkout_fields" => $checkout_fields ? "1" : "0"));
        }
    }
    ?>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        $('[data-bs-toggle="tooltip"]').tooltip();
        $("#item-checkout-fields .select2").select2();
    });
</script>