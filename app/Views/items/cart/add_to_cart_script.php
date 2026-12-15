<script>
    //add to cart and buy now buttons of the store grid, item modal and item details page
    //buy now adds the item to the cart and opens the checkout page
    $(document).ready(function() {
        $("body").on("click", ".item-add-to-cart-btn, .item-buy-now-btn", function(e) {
            e.preventDefault();
            var itemId = $(this).attr("data-item_id"),
                $instance = $(this),
                isBuyNow = $instance.hasClass("item-buy-now-btn"),
                isFromModal = $instance.closest(".modal").length ? true : false,
                postData = {
                    id: itemId,
                    buy_now: isBuyNow ? 1 : 0
                };

            //buyer inputs (ex: domain name) of the item
            if ($instance.attr("data-has_checkout_fields") === "1") {
                var $fields = $("#item-checkout-fields"),
                    isValid = true;

                $fields.find(":input[data-rule-required]").each(function() {
                    var $field = $(this);
                    $field.closest(".form-group").find(".checkout-field-error").remove();
                    if (!$.trim($field.val())) {
                        isValid = false;
                        $field.closest(".form-group").append("<span class='checkout-field-error help-block text-danger'>" + $field.attr("data-msg-required") + "</span>");
                    }
                });

                if (!isValid) {
                    return false;
                }

                $fields.find(":input[name^='checkout_field']").each(function() {
                    postData[$(this).attr("name")] = $(this).val();
                });
            }

            appLoader.show();
            //add item to the order items table and show count on cart box
            appAjaxRequest({
                url: "<?php echo get_uri('store/add_item_to_cart'); ?>",
                data: postData,
                cache: false,
                type: 'POST',
                dataType: 'json',
                success: function(response) {
                    if (response.success && isBuyNow && response.redirect_to) {
                        window.location.href = response.redirect_to; //keep the loader until the checkout opens
                        return;
                    }

                    appLoader.hide();
                    if (response.success) {
                        //reload cart value
                        window.countCartItems();

                        if (isFromModal) {
                            $("#ajaxModal").modal('hide');
                        }

                        if (response.can_add_again) {
                            appAlert.success(response.message, {
                                duration: 3000
                            });
                            return;
                        }

                        //change the selector when it's added from view modal, and update every copy of the grid button (on the image + below the details)
                        var $gridButtons = $("#items-container").find(".item-add-to-cart-btn[data-item_id='" + itemId + "']");
                        if (isFromModal) {
                            $instance = $gridButtons;
                        } else {
                            $instance = $instance.add($gridButtons);
                        }

                        //change button text
                        $instance.html("<i data-feather='shopping-bag' class='icon-16'></i> <?php echo app_lang("added_to_cart"); ?>");
                        $instance.removeClass("item-add-to-cart-btn");
                        $instance.attr("disabled", "disabled");
                        feather.replace();
                    } else {
                        appAlert.error(response.message);
                    }
                }
            });
        });
    });
</script>
