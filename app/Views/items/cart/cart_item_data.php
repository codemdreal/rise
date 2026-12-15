<div class="box">
    <div class="box-content cart-item-details">
        <div class="store-item-thumb cart-item-image-container <?php echo \App\Libraries\Store_manager::get_image_ratio_class(); ?>">
            <img src="<?php echo get_store_item_image($item->files); ?>" alt="" loading="lazy" />
        </div>
    </div>

    <div class="box-content cart-item-details-container cart-item-details">
        <div class="ml15">
            <div class="cart-item-title"><?php echo $item->title; ?></div>
            <div class="cart-item-unit-price"><?php echo to_currency($item->rate) . ($item->unit_type ? " / " . $item->unit_type : ""); ?></div>
            <?php
            echo \App\Libraries\Store_manager::get_options_html($item->options ?? "", "text-off font-12");
            $billing_cycle_badge = \App\Libraries\Store_manager::get_billing_cycle_badge($item);
            if ($billing_cycle_badge) {
                echo "<div class='mt5'>" . $billing_cycle_badge . "</div>";
            }
            ?>
        </div>
    </div>

    <div class="box-content cart-item-details">
        <div class="text-center ml10 mr15">
            <?php if (!empty($item->fixed_quantity)) { ?>
                <!-- fixed quantity (ex: recurring items): no +/-, the trash button removes it (minus on quantity 1 deletes) -->
                <div class="cart-item-plus-minus-section cart-item-quantity-fixed">
                    <?php echo js_anchor('<i data-feather="trash-2" class="icon-14"></i>', array("class" => "cart-item-quantity-btn cart-item-remove-btn", "data-action" => "minus", "title" => app_lang("delete"))); ?>
                    <div class="cart-item-quantity" data-quantity="1">1</div>
                </div>
            <?php } else { ?>
            <div class="cart-item-plus-minus-section">
                <?php
                //minus on quantity 1 removes the item
                $is_last_one = $item->quantity * 1 <= 1;
                echo js_anchor('<i data-feather="' . ($is_last_one ? "trash-2" : "minus") . '" class="icon-14"></i>', array("class" => "cart-item-quantity-btn" . ($is_last_one ? " cart-item-remove-btn" : ""), "data-action" => "minus", "title" => app_lang($is_last_one ? "delete" : "quantity")));
                ?>
                <div class="cart-item-quantity clickable cart-item-quantity-<?php echo $item->id; ?>" data-quantity="<?php echo $item->quantity; ?>"><?php echo $item->quantity; ?></div>
                <?php echo js_anchor('<i data-feather="plus" class="icon-14"></i>', array("class" => "cart-item-quantity-btn", "data-action" => "plus", "title" => app_lang("quantity"))); ?>
            </div>

            <div class="cart-item-input-section hide">
                <?php echo form_open(get_uri("store/change_cart_item_quantity/input"), array("id" => "item-quantity-form-$item->id", "class" => "general-form", "role" => "form")); ?>
                <input type="hidden" name="id" value="<?php echo $item->id; ?>" />
                <input type="text" value="<?php echo $item->quantity; ?>" name="item_quantity" autocomplete="off" class="w50 form-control inline-block item-quantity-input-box" />
                <button type="submit" class="btn btn-primary btn-sm item-quantity-btn"><span data-feather="check" class="icon-16"></span></button>
                <?php echo form_close(); ?>
            </div>
            <?php } ?>
        </div>
    </div>

    <div class="box-content cart-item-details text-right">
        <span class="cart-item-total"><?php echo to_currency($item->total); ?></span>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var itemId = "<?php echo $item->id; ?>";

        $(".cart-item-quantity-" + itemId).on("click", function () {
            $(this).closest(".cart-item-plus-minus-section").addClass("hide");
            $(this).closest(".cart-item-plus-minus-section").siblings(".cart-item-input-section").removeClass("hide");
            $(".item-quantity-input-box").focus().select();
        });

        $("#item-quantity-form-" + itemId).appForm({
            isModal: false,
            onSuccess: function (response) {
                var $itemRow = $("#item-quantity-form-" + itemId).closest(".js-item-row");
                $itemRow.html(response.data);
                $("#cart-total-section").html(response.cart_total_view);
                appLoader.hide();
            }
        });
    });
</script>