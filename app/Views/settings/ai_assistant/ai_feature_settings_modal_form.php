<?php echo form_open(get_uri("settings/save_ai_feature_settings"), array("id" => "ai-feature-settings-form", "class" => "general-form", "role" => "form")); ?>

<div class="modal-body clearfix">
    <div class="container-fluid">
        <input type="hidden" name="feature" value="<?php echo $feature; ?>" />

        <br />
        <div class="form-group">
            <div class="row">
                <label for="ai_feature_agent_id" class=" col-md-3"><?php echo app_lang('ai_agent'); ?></label>
                <div class="col-md-9">
                    <?php
                    echo form_input(array(
                        "id" => "ai_feature_agent_id",
                        "name" => "agent_id",
                        "value" => get_setting($setting_name),
                        "class" => "form-control validate-hidden",
                        "placeholder" => app_lang('ai_agent'),
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                    <div class="text-off mt5"><?php echo app_lang("ai_" . $feature . "_agent_help"); ?></div>
                </div>
            </div>
        </div>

    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal"><span data-feather="x" class="icon-16"></span> <?php echo app_lang('close'); ?></button>
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>

<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#ai-feature-settings-form").appForm({
            onSuccess: function(result) {
                location.reload();
            }
        });

        $("#ai_feature_agent_id").appDropdown({
            list_data: <?php echo $agents_dropdown; ?>
        });
    });
</script>
