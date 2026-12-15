<?php if (get_setting("invoice_style") == "style_3") { ?>
<div style="font-size: 25px; color: #666; margin-bottom: 10px;"><?php echo app_lang("order"); ?></div>
<div style="line-height: 5px;"></div>
<span class="invoice-meta text-default"><?php echo app_lang("order_number") . ": " . $order_info->display_id; ?></span><br />
<?php } else { ?>
<span style="font-size:20px; font-weight: bold;background-color: <?php echo $color; ?>; color: #fff;">&nbsp;<?php echo $order_info->display_id; ?>&nbsp;</span>
<div style="line-height: 10px;"></div>
<?php } ?>

<span class="invoice-meta text-default"><?php 
if (isset($order_info->custom_fields) && $order_info->custom_fields) {
    foreach ($order_info->custom_fields as $field) {
        if ($field->value) {
            echo "<span>" . \App\Libraries\Custom_field_display::render_field($field, array("document" => true)) . "</span><br />";
        }
    }
}

echo app_lang("order_date") . ": " . format_to_date($order_info->order_date, false); ?>
</span>