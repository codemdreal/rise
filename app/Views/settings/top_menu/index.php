<?php echo form_open(get_uri("settings/save_top_menu_settings"), array("id" => "top-menu-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>

<div class="card-body">
    <div class="form-group">
        <div class="row">
            <div class="col-md-12">
                <i data-feather="info" class="icon-16"></i> <?php echo app_lang("top_menu_description_message"); ?>
            </div>
        </div>
    </div>

    <div class="form-group form-switch">
        <div class="row">
            <label for="enable_top_menu" class=" col-md-2"><?php echo app_lang('enable_top_menu'); ?></label>
            <div class="col-md-10">
                <?php
                echo form_checkbox("enable_top_menu", "1", get_setting("enable_top_menu") ? true : false, "id='enable_top_menu' class='form-check-input ml15'");
                ?>
            </div>
        </div>
    </div>

    <div class="form-group form-switch">
        <div class="row">
            <label for="transparent_top_menu" class=" col-md-2"><?php echo app_lang('transparent_top_menu'); ?></label>
            <div class="col-md-10">
                <?php
                echo form_checkbox("transparent_top_menu", "1", get_setting("transparent_top_menu") ? true : false, "id='transparent_top_menu' class='form-check-input ml15'");
                ?>
            </div>
        </div>
    </div>

    <div id="top-menu-details-area" class="<?php echo get_setting("enable_top_menu") ? "" : "hide"; ?>">
        <div class="form-group">
            <div class="row">
                <label class=" col-md-2"><?php echo app_lang('menu_items'); ?></label>
                <div class="col-md-10">
                    <?php echo view("includes/link_list_editor", array("link_list" => array("id" => "top-menus-editor", "input_name" => "top_menus", "items" => $top_menus))); ?>
                </div>
            </div>
        </div>
    </div>

</div>
<div class="card-footer">
    <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
</div>

<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#top-menu-settings-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                if (result.success) {
                    appAlert.success(result.message, {
                        duration: 10000
                    });
                } else {
                    appAlert.error(result.message);
                }
            }
        });

        //show/hide details area
        $("#enable_top_menu").click(function() {
            $("#top-menu-details-area").toggleClass("hide", !$(this).is(":checked"));
        });
    });
</script>