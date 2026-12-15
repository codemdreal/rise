<?php echo form_open(get_uri("help/save_batch_update"), array("id" => "article-batch-update-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="article_ids" value="<?php echo $article_ids; ?>" />
        <input type="hidden" name="type" value="<?php echo $type; ?>" />
        <input type="hidden" name="batch_fields" value="" id="batch_fields" />

        <div class="form-group">
            <div class="row">
                <div class="col-md-1">
                    <?php echo form_checkbox("", "1", false, "class='batch-update-checkbox form-check-input'"); ?>
                </div>
                <label for="category_id" class="col-md-2 text-off"><?php echo app_lang('category'); ?></label>
                <div class="col-md-9">
                    <?php echo form_dropdown("category_id", $categories_dropdown, "", "class='select2' id='category_id'"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <div class="col-md-1">
                    <?php echo form_checkbox("", "1", false, "class='batch-update-checkbox form-check-input'"); ?>
                </div>
                <label for="article_labels" class="col-md-2 text-off"><?php echo app_lang('labels'); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_input(array(
                        "id" => "article_labels",
                        "name" => "labels",
                        "class" => "form-control",
                        "placeholder" => app_lang('labels')
                    ));
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <div class="col-md-1">
                    <?php echo form_checkbox("", "1", false, "class='batch-update-checkbox form-check-input'"); ?>
                </div>
                <label for="article_status" class="col-md-2 text-off"><?php echo app_lang('status'); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_dropdown("status", array(
                        "active" => app_lang("active"),
                        "inactive" => app_lang("inactive")
                    ), "", "class='select2' id='article_status'");
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><i data-feather="x" class="icon-16"></i> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><i data-feather="check-circle" class="icon-16"></i> <?php echo app_lang('save'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        var $form = $("#article-batch-update-form");

        $form.appForm({
            beforeAjaxSubmit: function(data) {
                var batchFields = [],
                    batchFieldsIndex = 0;

                $.each(data, function(index, obj) {
                    var $checkBox = $form.find("[name='" + obj.name + "']").closest(".form-group").find("input.batch-update-checkbox");
                    if ($checkBox.length && $checkBox.is(":checked")) {
                        batchFields.push(obj.name);
                    }

                    if (obj.name === "batch_fields") {
                        batchFieldsIndex = index;
                    }
                });

                data[batchFieldsIndex]["value"] = batchFields.join("-");
            },
            onSuccess: function(result) {
                if (result.success) {
                    $("#article-table").appTable({reload: true});
                    $("#article-table").trigger("reset-selection-menu");

                    appAlert.success(result.message, {duration: 10000});
                }
            }
        });

        $form.find(".select2").select2();

        $("#article_labels").select2({
            multiple: true,
            data: <?php echo json_encode($label_suggestions); ?>
        });

        //check the field when a value is selected
        $form.find(".form-group .col-md-9 input, .form-group .col-md-9 select").on("change", function() {
            var $checkBox = $(this).closest(".form-group").find("input.batch-update-checkbox"),
                $label = $(this).closest(".form-group").find("label");

            if ($(this).val() && !$checkBox.is(":checked")) {
                $checkBox.prop("checked", true);
                $label.removeClass("text-off");
            }
        });

        //toggle labels
        $form.find(".batch-update-checkbox").on("click", function() {
            $(this).closest(".form-group").find("label").toggleClass("text-off", !$(this).is(":checked"));
        });
    });
</script>
