<?php
//tax fields of items and invoice items. $model_info: item or invoice item, $label_column / $field_column: grid classes, $taxes_in_one_row: tax and second tax side by side
$label_column = isset($label_column) ? $label_column : "col-md-3";
$field_column = isset($field_column) ? $field_column : "col-md-9";

if (get_setting("enable_item_taxes")) {
    $item_taxes_dropdown = get_item_taxes_dropdown($model_info);
    ?>
    <input type="hidden" name="has_item_taxes" value="1" />
    <?php
    $tax_dropdown = form_dropdown("tax_id", $item_taxes_dropdown, array($model_info->tax_id ? $model_info->tax_id : ""), "id='item_tax_id' class='item-tax-select2 w100p'");
    $second_tax_dropdown = form_dropdown("tax_id2", $item_taxes_dropdown, array($model_info->tax_id2 ? $model_info->tax_id2 : ""), "id='item_tax_id2' class='item-tax-select2 w100p'");

    if (isset($taxes_in_one_row) && $taxes_in_one_row) {
        ?>
        <div class="form-group">
            <div class="row">
                <label for="item_tax_id" class="col-md-3"><?php echo app_lang('tax'); ?></label>
                <div class="col-md-4"><?php echo $tax_dropdown; ?></div>
                <label for="item_tax_id2" class="col-md-2"><?php echo app_lang('second_tax'); ?></label>
                <div class="col-md-3"><?php echo $second_tax_dropdown; ?></div>
            </div>
        </div>
    <?php } else { ?>
        <div class="form-group">
            <div class="row">
                <label for="item_tax_id" class="<?php echo $label_column; ?>"><?php echo app_lang('tax'); ?></label>
                <div class="<?php echo $field_column; ?>"><?php echo $tax_dropdown; ?></div>
            </div>
        </div>
        <div class="form-group">
            <div class="row">
                <label for="item_tax_id2" class="<?php echo $label_column; ?>"><?php echo app_lang('second_tax'); ?></label>
                <div class="<?php echo $field_column; ?>"><?php echo $second_tax_dropdown; ?></div>
            </div>
        </div>
    <?php } ?>

    <?php if (get_setting("item_tax_code_label")) { ?>
        <input type="hidden" name="has_item_tax_code" value="1" />
        <div class="form-group">
            <div class="row">
                <label for="item_tax_code" class="<?php echo $label_column; ?>"><?php echo esc(get_setting("item_tax_code_label")); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <?php
                    echo form_input(array(
                        "id" => "item_tax_code",
                        "name" => "tax_code",
                        "value" => $model_info->tax_code ? $model_info->tax_code : "",
                        "class" => "form-control",
                        "maxlength" => 50,
                        "placeholder" => get_setting("item_tax_code_label")
                    ));
                    ?>
                </div>
            </div>
        </div>
    <?php } ?>

    <script type="text/javascript">
        $(document).ready(function() {
            $(".item-tax-select2").select2();
        });
    </script>
<?php } ?>
