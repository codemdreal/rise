<?php echo form_open(get_uri("ai_agents/import_url"), array("id" => "import-url-form", "class" => "general-form", "role" => "form")); ?>
<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="agent_id" value="<?php echo $agent_id; ?>" />

        <div class="form-group">
            <div class="row">
                <label for="url" class=" col-md-12"><?php echo app_lang('url'); ?></label>
                <div class=" col-md-12">
                    <?php
                    echo form_input(array(
                        "id" => "url",
                        "name" => "url",
                        "class" => "form-control",
                        "placeholder" => "https://example.com/help",
                        "autofocus" => true,
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required")
                    ));
                    ?>
                    <div class="text-off font-12 mt5"><?php echo app_lang("import_from_url_help_message"); ?></div>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="depth" class=" col-md-12"><?php echo app_lang('link_depth'); ?></label>
                <div class=" col-md-12">
                    <?php
                    echo form_dropdown("depth", array(
                        "0" => app_lang("link_depth_0"),
                        "1" => app_lang("link_depth_1"),
                        "2" => app_lang("link_depth_2"),
                        "3" => app_lang("link_depth_3")
                    ), "1", "class='select2' id='depth'");
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="max_pages" class=" col-md-12"><?php echo app_lang('max_pages'); ?></label>
                <div class=" col-md-12">
                    <?php
                    echo form_input(array(
                        "id" => "max_pages",
                        "name" => "max_pages",
                        "type" => "number",
                        "min" => 1,
                        "max" => 50,
                        "value" => 20,
                        "class" => "form-control",
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required")
                    ));
                    ?>
                    <div class="text-off font-12 mt5"><?php echo app_lang("max_pages_help_message"); ?></div>
                </div>
            </div>
        </div>

        <div class="form-group mb0">
            <div class="row">
                <div class="col-md-12">
                    <?php echo form_checkbox("same_path", "1", false, "id='same_path' class='form-check-input'"); ?>
                    <label for="same_path" class="ml5"><?php echo app_lang('only_pages_under_this_path'); ?></label>
                </div>
            </div>
        </div>

    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('import'); ?></button>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#depth").select2();

        $("#import-url-form").appForm({
            onSuccess: function(result) {
                if (result.success) {
                    appAlert.success(result.message, {duration: 10000});
                } else {
                    appAlert.error(result.message);
                }
            }
        });
    });
</script>
