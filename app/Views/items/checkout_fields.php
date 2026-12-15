<?php
//buyer inputs (ex: domain name) of a store item, values are posted by the add to cart script
?>
<?php if (!$can_add_to_cart) { ?>
    <div class="mb10 strong"><?php echo app_lang("buyer_inputs"); ?></div>
<?php } ?>

<?php foreach ($checkout_fields as $index => $field) {
    $field_id = "checkout-field-" . $index;
    $attributes = array(
        "id" => $field_id,
        "name" => "checkout_field[$index]",
        "class" => "form-control",
        "placeholder" => get_array_value($field, "placeholder") ? get_array_value($field, "placeholder") : get_array_value($field, "title"),
    );

    if (!$can_add_to_cart) {
        $attributes["disabled"] = "disabled";
    }

    if (get_array_value($field, "required")) {
        $attributes["data-rule-required"] = true;
        $attributes["data-msg-required"] = app_lang("field_required");
    }
    ?>
    <div class="form-group">
        <label for="<?php echo $field_id; ?>" class="mb5"><?php echo get_array_value($field, "title") . (get_array_value($field, "required") ? " *" : ""); ?></label>
        <?php
        $type = get_array_value($field, "type");
        if ($type === "textarea") {
            echo form_textarea($attributes);
        } else if ($type === "select") {
            $default = (string) get_array_value($field, "default");
            $select_options = $default === "" ? array("" => "-") : array();
            foreach (\App\Libraries\Store_manager::get_checkout_field_options($field) as $option) {
                $select_options[$option] = $option;
            }

            //options with a rate change the shown item price
            $option_rates = get_array_value($field, "option_rates");
            $rate_texts = array();
            foreach ($option_rates ? $option_rates : array() as $option => $rate) {
                $rate_texts[$option] = to_currency($rate);
            }

            $extra = "id='$field_id' class='form-control select2" . ($rate_texts ? " checkout-field-with-rates" : "") . "'" . (get_array_value($field, "required") ? " data-rule-required='true' data-msg-required='" . app_lang("field_required") . "'" : "") . (!$can_add_to_cart ? " disabled='disabled'" : "");
            if ($rate_texts) {
                $extra .= " data-option_rates='" . esc(json_encode($rate_texts), "attr") . "'";
            }
            echo form_dropdown("checkout_field[$index]", $select_options, $default, $extra);
        } else {
            if ($type === "number") {
                $attributes["type"] = "number";
            }
            echo form_input($attributes);
        }
        ?>
    </div>
<?php } ?>

<script type="text/javascript">
    $(document).ready(function () {
        //show the rate of the chosen option (ex: extended license) as the item price
        $("#item-checkout-fields").on("change", "select.checkout-field-with-rates", function () {
            var $scope = $(this).closest(".modal-content").length ? $(this).closest(".modal-content") : $(document),
                    $rate = $scope.find(".store-item-rate").first(),
                    rateText = "";

            if (!$rate.length) {
                return;
            }

            if ($rate.attr("data-default_rate") === undefined) {
                $rate.attr("data-default_rate", $rate.text());
            }

            $scope.find("select.checkout-field-with-rates").each(function () {
                var rates = $(this).data("option_rates") || {};
                if (!rateText && rates[$(this).val()]) {
                    rateText = rates[$(this).val()];
                }
            });

            rateText = rateText || $rate.attr("data-default_rate");
            $rate.text(rateText);
            $scope.find(".store-old-price").toggleClass("hide", rateText !== $rate.attr("data-default_rate"));
        });

        $("#item-checkout-fields select.checkout-field-with-rates").trigger("change");
    });
</script>
