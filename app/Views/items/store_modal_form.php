<?php
$checkout_fields = \App\Libraries\Store_manager::get_checkout_fields($model_info, false); //only the saved fields, not the plugin fields
$repeat_type_dropdown = array(
    "days" => app_lang("interval_days"),
    "weeks" => app_lang("interval_weeks"),
    "months" => app_lang("interval_months"),
    "years" => app_lang("interval_years"),
);
?>
<?php echo form_open(get_uri("items/save_store_options"), array("id" => "item-store-form", "class" => "general-form", "role" => "form")); ?>
<div id="item-store-dropzone" class="post-dropzone">
    <div class="modal-body clearfix">
        <div class="container-fluid">
            <input type="hidden" name="id" value="<?php echo $model_info->id; ?>" />

            <div class="form-section">
                <?php if ($login_user->is_admin) { ?>
                    <div class="form-group form-switch">
                        <div class="row">
                            <label for="show_in_client_portal" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('show_in_client_portal'); ?></label>
                            <div class=" col-md-9 col-xs-4 col-sm-8">
                                <?php
                                echo form_checkbox("show_in_client_portal", "1", $model_info->show_in_client_portal ? true : false, "id='show_in_client_portal' class='form-check-input'");
                                ?>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <div class="form-group">
                    <div class="row">
                        <label for="item_old_rate" class=" col-md-3"><?php echo app_lang('old_price'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('old_price_help_message'); ?>"><i data-feather="help-circle" class="icon-14"></i></span></label>
                        <div class="col-md-4">
                            <?php
                            echo form_input(array(
                                "id" => "item_old_rate",
                                "name" => "item_old_rate",
                                "value" => (float) $model_info->old_rate ? to_decimal_format($model_info->old_rate) : "",
                                "class" => "form-control",
                                "placeholder" => app_lang('old_price')
                            ));
                            ?>
                        </div>
                    </div>
                </div>

                <div class="form-group form-switch">
                    <div class="row">
                        <label for="fixed_quantity" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('fixed_quantity'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('fixed_quantity_help_message'); ?>"><i data-feather="help-circle" class="icon-14"></i></span></label>
                        <div class=" col-md-9 col-xs-4 col-sm-8">
                            <?php echo form_checkbox("fixed_quantity", "1", $model_info->fixed_quantity ? true : false, "id='fixed_quantity' class='form-check-input'"); ?>
                        </div>
                    </div>
                </div>

                <?php if (get_setting("module_subscription")) { ?>
                <div class="form-group form-switch">
                    <div class="row">
                        <label for="item_recurring" class=" col-md-3 col-xs-8 col-sm-4"><?php echo app_lang('recurring'); ?></label>
                        <div class=" col-md-9 col-xs-4 col-sm-8">
                            <?php echo form_checkbox("recurring", "1", $model_info->recurring ? true : false, "id='item_recurring' class='form-check-input'"); ?>
                        </div>
                    </div>
                </div>

                <div id="item-recurring-fields" class="<?php echo $model_info->recurring ? "" : "hide"; ?>">
                    <div class="form-group">
                        <div class="row">
                            <label for="item_repeat_every" class=" col-md-3"><?php echo app_lang('repeat_every'); ?></label>
                            <div class="col-md-4">
                                <?php
                                echo form_input(array(
                                    "id" => "item_repeat_every",
                                    "name" => "repeat_every",
                                    "type" => "number",
                                    "value" => $model_info->repeat_every ? $model_info->repeat_every : 1,
                                    "min" => 1,
                                    "class" => "form-control",
                                    "placeholder" => app_lang('repeat_every')
                                ));
                                ?>
                            </div>
                            <div class="col-md-5">
                                <?php echo form_dropdown("repeat_type", $repeat_type_dropdown, $model_info->repeat_type ? $model_info->repeat_type : "months", "class='select2' id='item_repeat_type'"); ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="item_no_of_cycles" class=" col-md-3"><?php echo app_lang('cycles'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('item_cycles_help_message'); ?>"><i data-feather="help-circle" class="icon-14"></i></span></label>
                            <div class="col-md-4">
                                <?php
                                echo form_input(array(
                                    "id" => "item_no_of_cycles",
                                    "name" => "no_of_cycles",
                                    "type" => "number",
                                    "min" => 0,
                                    "value" => $model_info->no_of_cycles ? $model_info->no_of_cycles : "",
                                    "class" => "form-control",
                                    "placeholder" => app_lang('unlimited')
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-9 offset-md-3">
                                <div class="alert alert-info mb0 p10 d-flex">
                                    <i data-feather="repeat" class="icon-16 flex-shrink-0 mt-1"></i>
                                    <span class="ms-2"><?php echo app_lang('item_recurring_help_message'); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>

            <div class="form-section">
                <div class="form-group">
                    <div class="row">
                        <label for="item_content" class="col-md-3"><?php echo app_lang('item_page_content'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('item_page_content_help_message'); ?>"><i data-feather="help-circle" class="icon-14"></i></span></label>
                        <div class=" col-md-9">
                            <?php
                            echo form_textarea(array(
                                "id" => "item_content",
                                "name" => "content",
                                "value" => $model_info->content ? process_images_from_content($model_info->content, false) : "",
                                "class" => "form-control",
                                "placeholder" => app_lang('item_page_content'),
                                "data-rich-text-editor" => true
                            ));
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php
            //plugins can add their fields here (ex: a Paddle price id), name them plugin_data[<plugin>][<key>]
            ob_start();
            app_hooks()->do_action("app_hook_item_modal_form_store_options", $model_info);
            $plugin_fields = ob_get_clean();
            if (trim($plugin_fields)) {
                echo "<div class='form-section'>" . $plugin_fields . "</div>";
            }
            ?>

            <div class="form-section">
                <div class="form-group">
                    <div class="row">
                        <label class=" col-md-3"><?php echo app_lang('buyer_inputs'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('buyer_inputs_help_message'); ?>"><i data-feather="help-circle" class="icon-14"></i></span></label>
                        <div class="col-md-9">
                            <div id="checkout-fields-container">
                                <?php
                                $checkout_field_rows = $checkout_fields ? $checkout_fields : array();
                                $checkout_field_rows[] = array("title" => "", "type" => "text", "options" => "", "placeholder" => "", "required" => 0, "is_template" => 1);
                                foreach ($checkout_field_rows as $field) {
                                    $is_template = get_array_value($field, "is_template");
                                ?>
                                    <div class="checkout-field-row mb10 <?php echo $is_template ? "hide checkout-field-template" : ""; ?>">
                                        <div class="row g-2">
                                            <div class="col-md-5">
                                                <input type="text" <?php echo $is_template ? "data-name" : "name"; ?>="checkout_field_title[]" value="<?php echo esc(get_array_value($field, "title")); ?>" class="form-control" placeholder="<?php echo app_lang("checkout_field_title_placeholder"); ?>" />
                                            </div>
                                            <div class="col-md-3">
                                                <select <?php echo $is_template ? "data-name" : "name"; ?>="checkout_field_type[]" class="form-control checkout-field-type">
                                                    <?php foreach (array("text" => app_lang("field_type_text"), "textarea" => app_lang("field_type_textarea"), "number" => app_lang("field_type_number"), "select" => app_lang("field_type_select")) as $type_key => $type_text) { ?>
                                                        <option value="<?php echo $type_key; ?>" <?php echo get_array_value($field, "type") === $type_key ? "selected" : ""; ?>><?php echo $type_text; ?></option>
                                                    <?php } ?>
                                                </select>
                                            </div>
                                            <div class="col-md-3">
                                                <select <?php echo $is_template ? "data-name" : "name"; ?>="checkout_field_required[]" class="form-control">
                                                    <option value="0"><?php echo app_lang("optional"); ?></option>
                                                    <option value="1" <?php echo get_array_value($field, "required") ? "selected" : ""; ?>><?php echo app_lang("required"); ?></option>
                                                </select>
                                            </div>
                                            <div class="col-md-1 text-center">
                                                <?php echo js_anchor("<i data-feather='x' class='icon-16'></i>", array("class" => "remove-checkout-field mt10 inline-block", "title" => app_lang("delete"))); ?>
                                            </div>
                                            <div class="col-md-11 checkout-field-options <?php echo get_array_value($field, "type") === "select" ? "" : "hide"; ?>">
                                                <input type="text" <?php echo $is_template ? "data-name" : "name"; ?>="checkout_field_options[]" value="<?php echo esc(get_array_value($field, "options")); ?>" class="form-control" placeholder="<?php echo app_lang("checkout_field_options_placeholder"); ?>" />
                                            </div>
                                            <input type="hidden" <?php echo $is_template ? "data-name" : "name"; ?>="checkout_field_placeholder[]" value="<?php echo esc(get_array_value($field, "placeholder")); ?>" />
                                        </div>
                                    </div>
                                <?php } ?>
                            </div>
                            <?php echo js_anchor("<i data-feather='plus-circle' class='icon-16'></i> " . app_lang("add_buyer_input"), array("id" => "add-checkout-field", "class" => "btn btn-default")); ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- digital delivery: files and instructions which are available to the buyer after payment -->
            <div class="form-section">
                <div class="form-group">
                    <div class="row">
                        <label for="delivery_note" class="col-md-3"><?php echo app_lang('delivery_instructions'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('digital_delivery_help_message'); ?>"><i data-feather="help-circle" class="icon-14"></i></span></label>
                        <div class="col-md-9">
                            <?php
                            echo form_textarea(array(
                                "id" => "delivery_note",
                                "name" => "delivery_note",
                                "value" => $model_info->delivery_note ? process_images_from_content($model_info->delivery_note, false) : "",
                                "class" => "form-control",
                                "placeholder" => app_lang('delivery_instructions_placeholder'),
                                "data-rich-text-editor" => true
                            ));
                            ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label class="col-md-3"><?php echo app_lang('downloadable_files'); ?></label>
                        <div class="col-md-9">
                            <div class="row pr0">
                                <?php echo view("includes/file_list", array("files" => $model_info->delivery_files)); ?>
                            </div>
                            <?php echo view("includes/dropzone_preview"); ?>
                            <button class="btn btn-default upload-file-button" type="button"><i data-feather="upload" class="icon-16"></i> <?php echo app_lang("upload_file"); ?></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal-footer">
        <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
        <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
    </div>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        var uploadUrl = "<?php echo get_uri("uploader/upload_file"); ?>";
        var validationUri = "<?php echo get_uri("uploader/validate_file"); ?>";

        attachDropzoneWithForm("#item-store-dropzone", uploadUrl, validationUri);

        $("#item-store-form").appForm({
            onSuccess: function(result) {
                if (window.refreshAfterUpdate) {
                    window.refreshAfterUpdate = false;
                    location.reload();
                } else {
                    $("#item-table").appTable({
                        newData: result.data,
                        dataId: result.id
                    });
                }
            }
        });

        $("#item-store-form .select2").select2();

        $('#item-store-form [data-bs-toggle="tooltip"]').tooltip();

        $("#item_recurring").on("change", function() {
            $("#item-recurring-fields").toggleClass("hide", !$(this).is(":checked"));
        });

        $("#add-checkout-field").on("click", function() {
            var $row = $("#checkout-fields-container .checkout-field-template").clone();
            $row.removeClass("hide checkout-field-template");
            $row.find("[data-name]").each(function() {
                $(this).attr("name", $(this).attr("data-name")).removeAttr("data-name");
            });
            $("#checkout-fields-container").append($row);
            feather.replace();
            $row.find("input:first").focus();
        });

        $("#checkout-fields-container").on("click", ".remove-checkout-field", function() {
            $(this).closest(".checkout-field-row").remove();
        });

        $("#checkout-fields-container").on("change", ".checkout-field-type", function() {
            $(this).closest(".checkout-field-row").find(".checkout-field-options").toggleClass("hide", $(this).val() !== "select");
        });
    });
</script>
