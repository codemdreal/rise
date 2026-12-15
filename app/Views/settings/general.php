<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "general";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <div class="card">

                <ul data-bs-toggle="ajax-tab" class="nav nav-tabs bg-white title scrollable-tabs" role="tablist">
                    <li><a role="presentation" data-bs-toggle="tab" href="javascript:;" data-bs-target="#general-settings-tab"> <?php echo app_lang('general_settings'); ?></a></li>
                    <li><a role="presentation" data-bs-toggle="tab" href="<?php echo_uri("settings/ui_options"); ?>" data-bs-target="#ui-options-settings-tab"><?php echo app_lang('ui_options'); ?></a></li>
                    <li><a role="presentation" data-bs-toggle="tab" href="<?php echo_uri("settings/top_menu"); ?>" data-bs-target="#top-menu-settings-tab"><?php echo app_lang('top_menu'); ?></a></li>
                    <li><a role="presentation" data-bs-toggle="tab" href="<?php echo_uri("settings/footer"); ?>" data-bs-target="#footer-settings-tab"><?php echo app_lang('footer'); ?></a></li>
                    <li><a role="presentation" data-bs-toggle="tab" href="<?php echo_uri("settings/pwa"); ?>" data-bs-target="#pwa-settings-tab">PWA</a></li>
                </ul>

                <div class="tab-content">
                    <div role="tabpanel" class="tab-pane fade" id="general-settings-tab">
                        <?php echo form_open(get_uri("settings/save_general_settings"), array("id" => "general-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>

                        <div class="card-body post-dropzone">
                            <div class="form-group">
                                <div class="row">
                                    <label for="logo" class=" col-md-3"><?php echo app_lang('site_logo'); ?></label>
                                    <div class=" col-md-9">
                                        <div class="float-start mr15">
                                            <img id="site-logo-preview" class="max-height-width-logo" src="<?php echo get_logo_url(); ?>" alt="..." />
                                        </div>
                                        <?php echo view("includes/image_upload", array("name" => "site_logo", "width" => 0, "height" => 0, "preview" => "#site-logo-preview")); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="row">
                                    <label for="favicon" class="col-md-3"><?php echo app_lang('favicon'); ?> (32x32)</label>
                                    <div class="col-lg-9">
                                        <div class="float-start mr15">
                                            <img id="favicon-preview" src="<?php echo get_favicon_url(); ?>" alt="..." style="width: 32px" />
                                        </div>
                                        <?php echo view("includes/image_upload", array("name" => "favicon", "width" => 32, "height" => 32, "preview" => "#favicon-preview")); ?>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group form-switch">
                                <div class="row">
                                    <label for="show_logo_in_signin_page" class=" col-md-3"><?php echo app_lang('show_logo_in_signin_page'); ?></label>
                                    <div class="col-md-9">

                                        <?php
                                        echo form_checkbox("show_logo_in_signin_page", "yes", get_setting("show_logo_in_signin_page") ? true : false, "id='show_logo_in_signin_page' class='form-check-input'");
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group form-switch">
                                <div class="row">
                                    <label for="show_topmenu_in_signin_page" class=" col-md-3"><?php echo app_lang('show_topmenu_in_signin_page'); ?></label>
                                    <div class="col-md-9">

                                        <?php
                                        echo form_checkbox("show_topmenu_in_signin_page", "yes", get_setting("show_topmenu_in_signin_page") ? true : false, "id='show_topmenu_in_signin_page' class='form-check-input'");
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group form-switch">
                                <div class="row">
                                    <label for="show_background_image_in_signin_page" class=" col-md-3"><?php echo app_lang('show_background_image_in_signin_page'); ?></label>
                                    <div class="col-md-9">

                                        <?php
                                        echo form_checkbox("show_background_image_in_signin_page", "yes", get_setting("show_background_image_in_signin_page") ? true : false, "id='show_background_image_in_signin_page' class='form-check-input'");
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="row">
                                    <label class=" col-md-3"><?php echo app_lang('signin_page_background'); ?></label>
                                    <div class=" col-md-9">
                                        <div class="float-start mr15">
                                            <img id="signin-background-preview" style="max-width: 100px; max-height: 80px;" src="<?php echo get_file_from_setting("signin_page_background"); ?>" alt="..." />
                                        </div>
                                        <div class="float-start mr15">
                                            <?php echo view("includes/dropzone_preview"); ?>
                                        </div>
                                        <div class="float-start upload-file-button btn btn-default btn-sm">
                                            <span>...</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="row">
                                    <label for="app_title" class=" col-md-3"><?php echo app_lang('app_title'); ?></label>
                                    <div class=" col-md-9">
                                        <?php
                                        echo form_input(array(
                                            "id" => "app_title",
                                            "name" => "app_title",
                                            "value" => get_setting('app_title'),
                                            "class" => "form-control",
                                            "placeholder" => app_lang('app_title'),
                                            "data-rule-required" => true,
                                            "data-msg-required" => app_lang("field_required"),
                                        ));
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="row">
                                    <label for="accepted_file_formats" class=" col-md-3"><?php echo app_lang('accepted_file_format'); ?></label>
                                    <div class=" col-md-9">
                                        <?php
                                        echo form_input(array(
                                            "id" => "accepted_file_formats",
                                            "name" => "accepted_file_formats",
                                            "value" => get_setting('accepted_file_formats'),
                                            "class" => "form-control",
                                            "placeholder" => app_lang('comma_separated'),
                                            "data-rule-required" => true,
                                            "data-msg-required" => app_lang("field_required"),
                                        ));
                                        ?>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="row">
                                    <label for="landing_page" class=" col-md-3">
                                        <?php echo app_lang('landing_page'); ?>
                                        <span class="help" data-container="body" data-bs-toggle="tooltip" title="<?php echo app_lang('landing_page_help_text') ?>"><i data-feather="help-circle" class="icon-16"></i></span>

                                    </label>
                                    <div class=" col-md-9">
                                        <?php
                                        echo form_input(array(
                                            "id" => "landing_page",
                                            "name" => "landing_page",
                                            "value" => get_setting('landing_page'),
                                            "class" => "form-control",
                                            "placeholder" => app_lang('landing_page')
                                        ));
                                        ?>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group color-plate" id="settings-color-plate">
                                <div class="row">
                                    <label for="default_theme_color" class="col-md-3"><?php echo app_lang('default_theme_color'); ?></label>
                                    <div class="col-md-9">
                                        <?php echo get_custom_theme_color_list(); ?>
                                        <input id="default-theme-color" type="hidden" name="default_theme_color" value="<?php echo get_setting("default_theme_color"); ?>" />
                                    </div>
                                </div>
                            </div>

                            <?php app_hooks()->do_action('app_hook_general_settings_extension'); ?>

                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
                        </div>

                        <?php echo form_close(); ?>
                    </div>
                    <div role="tabpanel" class="tab-pane fade" id="ui-options-settings-tab"></div>
                    <div role="tabpanel" class="tab-pane fade" id="top-menu-settings-tab"></div>
                    <div role="tabpanel" class="tab-pane fade" id="footer-settings-tab"></div>
                    <div role="tabpanel" class="tab-pane fade" id="pwa-settings-tab"></div>

                </div>

            </div>
        </div>
    </div>
</div>



<script type="text/javascript">
    $(document).ready(function() {

        $("#general-settings-form").appForm({
            isModal: false,
            beforeAjaxSubmit: function(data) {
                $.each(data, function(index, obj) {
                    if (obj.name === "site_logo" || obj.name === "favicon") {
                        var image = replaceAll(":", "~", data[index]["value"]);
                        data[index]["value"] = image;
                    }
                });
            },
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });
                if ($("#site_logo").val() || $("#favicon").val() || result.reload_page) {
                    location.reload();
                }
            }
        });

        AppHelper.code = "<?php echo get_setting('item_purchase_code'); ?>";

        var uploadUrl = "<?php echo get_uri("uploader/upload_file"); ?>";
        var validationUrl = "<?php echo get_uri("uploader/validate_file"); ?>";

        var dropzone = attachDropzoneWithForm("#general-settings-form", uploadUrl, validationUrl, {
            maxFiles: 1
        });


        var existingColor = "<?php echo get_setting("default_theme_color"); ?>";
        if (existingColor === "F2F2F2") {
            $("#settings-color-plate span:first-child").addClass("active");
        } else {
            $("#settings-color-plate").find("[data-color='" + existingColor + "']").addClass("active");
        }

        $("#settings-color-plate span").click(function() {
            $("#settings-color-plate span").removeClass("active");
            $(this).addClass("active");

            var color = $(this).attr("data-color");
            if (color) {
                $("#default-theme-color").val($(this).attr("data-color"));
            } else {
                $("#default-theme-color").val("F2F2F2");
            }
        });

        // any periods (.) will automatically be replaced by commas (,)
        $("#accepted_file_formats").on("input", function() {
            $(this).val($(this).val().replace(/\./g, ','));
        });
    });
</script>