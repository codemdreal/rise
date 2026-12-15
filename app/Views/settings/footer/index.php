<?php echo view('includes/intl_tel_input_js'); ?>
<?php echo form_open(get_uri("settings/save_footer_settings"), array("id" => "footer-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>

<div class=" p15">

    <div class="form-group">
        <div class="row">
            <div class="col-md-12">
                <i data-feather="info" class="icon-16"></i> <?php echo app_lang("footer_description_message"); ?>
            </div>
        </div>
    </div>

    <div class="form-group form-switch remove-border">
        <div class="row">
            <label for="enable_footer" class=" col-md-2"><?php echo app_lang('enable_footer'); ?></label>
            <div class="col-md-10">
                <?php
                echo form_checkbox("enable_footer", "1", get_setting("enable_footer") ? true : false, "id='enable_footer' class='form-check-input ml15'");
                ?>
            </div>
        </div>
    </div>

    <div id="footer-details-area" class="<?php echo get_setting("enable_footer") ? "" : "hide"; ?>">
        <div class="card">
            <div class="card-body">
                <div class="form-group">
                    <div class="row">
                        <label for="footer_copyright_text" class="col-md-2"><?php echo app_lang('footer_copyright_text'); ?></label>
                        <div class="col-md-10">
                            <?php
                            echo form_input(array(
                                "id" => "footer_copyright_text",
                                "name" => "footer_copyright_text",
                                "value" => get_setting("footer_copyright_text"),
                                "class" => "form-control",
                                "placeholder" => app_lang('footer_copyright_text')
                            ));
                            ?>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="row">
                        <label for="footer_menus" class=" col-md-2"><?php echo app_lang('footer_menus'); ?></label>
                        <div class="col-md-10">
                            <?php echo view("includes/link_list_editor", array("link_list" => array("id" => "footer-menus-editor", "input_name" => "footer_menus", "items" => $footer_menus))); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Brand Profile Section -->
        <div class="card">
            <div class="card-header">
                <div class="form-switch">
                    <div class="row">
                        <label for="footer_brand_profile" class=" col-md-2"><?php echo app_lang('brand_profile'); ?></label>
                        <div class="col-md-10">
                            <?php
                            echo form_checkbox("footer_brand_profile", "1", get_setting("footer_brand_profile") ? true : false, "id='footer_brand_profile' class='form-check-input ml15'");
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <div id="brand_profile_area" class="<?php echo get_setting("footer_brand_profile") ? "" : "hide"; ?>">
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label class="col-md-2"><?php echo app_lang('logo'); ?></label>
                            <div class="col-md-10">
                                <div class="float-start mr15">
                                    <img id="footer-logo-preview" class="max-height-width-logo" src="<?php echo get_footer_logo_url(); ?>" alt="..." />
                                </div>
                                <?php echo view("includes/image_upload", array("name" => "footer_logo", "width" => 0, "height" => 0, "preview" => "#footer-logo-preview", "default_image" => get_setting("footer_logo") ? get_logo_url() : "")); ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="row">
                            <label for="footer_about_section" class="col-md-2"><?php echo app_lang('about'); ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_textarea(array(
                                    "id" => "footer_about_section",
                                    "name" => "footer_about",
                                    "value" => get_setting("footer_about"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('about')
                                ));
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="row">
                            <label for="footer_social_links" class="col-md-2"><?php echo app_lang('social_links'); ?></label>

                            <div class="col-md-10">
                                <?php echo view("includes/link_list_editor", array("link_list" => array("id" => "footer-social-links-editor", "input_name" => "footer_social_links", "items" => $footer_social_links, "title_key" => "social_link_type", "url_key" => "social_link_url", "options" => $social_link_platforms, "title_label" => app_lang("social_link")))); ?>
                                <div class="text-off font-12 mt5"><?php echo anchor(get_uri("settings/social_links"), app_lang("manage_social_links"), array("target" => "_blank")); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Links Section -->
        <div class="card">
            <div class="card-header">
                <div class="form-switch">
                    <div class="row">
                        <label for="footer_quick_links_enabled" class=" col-md-2"><?php echo app_lang('quick_links'); ?></label>
                        <div class="col-md-10">
                            <?php
                            echo form_checkbox("footer_quick_links_enabled", "1", get_setting("footer_quick_links_enabled") ? true : false, "id='footer_quick_links_enabled' class='form-check-input ml15'");
                            ?>
                        </div>
                    </div>
                </div>
            </div>
            <div id="quick_links_area" class="<?php echo get_setting("footer_quick_links_enabled") ? "" : "hide"; ?> form-group">
                <div class="card-body">
                    <div class="row">
                        <label for="quick_links" class=" col-md-2"><?php echo app_lang('links'); ?></label>
                        <div class="col-md-10">
                            <?php echo view("includes/link_list_editor", array("link_list" => array("id" => "footer-quick-links-editor", "input_name" => "footer_quick_links", "items" => $footer_quick_links, "title_key" => "link_name", "url_key" => "link_url"))); ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Custom Column Section -->
        <div class="card">
            <div class="card-header">
                <div class="form-switch">
                    <div class="row">
                        <label for="footer_custom_column" class=" col-md-2"><?php echo app_lang('custom_column'); ?></label>
                        <div class="col-md-10">
                            <?php
                            echo form_checkbox("footer_custom_column", "1", get_setting("footer_custom_column") ? true : false, "id='footer_custom_column' class='form-check-input ml15'");
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <div id="custom_column_area" class="<?php echo get_setting("footer_custom_column") ? "" : "hide"; ?>">
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="custom_column_title" class="col-md-2"><?php echo app_lang('title'); ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_input(array(
                                    "id" => "custom_column_title",
                                    "name" => "footer_custom_column_title",
                                    "value" => get_setting("footer_custom_column_title"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('title')
                                ));
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="row">
                            <label for="custom_column_content" class="col-md-2"><?php echo app_lang('content'); ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_textarea(array(
                                    "id" => "custom_column_content",
                                    "name" => "footer_custom_column_content",
                                    "value" => get_setting("footer_custom_column_content"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('content'),
                                    "data-rich-text-editor" => true
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Info Section -->
        <div class="card">
            <div class="card-header">
                <div class="form-switch">
                    <div class="row">
                        <label for="footer_contact_info" class=" col-md-2"><?php echo app_lang('contact_info'); ?></label>
                        <div class="col-md-10">
                            <?php
                            echo form_checkbox("footer_contact_info", "1", get_setting("footer_contact_info") ? true : false, "id='footer_contact_info' class='form-check-input ml15'");
                            ?>
                        </div>
                    </div>
                </div>
            </div>

            <div id="contact_info_area" class="<?php echo get_setting("footer_contact_info") ? "" : "hide"; ?>">
                <div class="card-body">
                    <div class="form-group">
                        <div class="row">
                            <label for="footer_address_1" class="col-md-2"><?php echo app_lang('address') . ' 1'; ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_textarea(array(
                                    "id" => "footer_address_1",
                                    "name" => "footer_address_1",
                                    "value" => get_setting("footer_address_1"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('address')
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="footer_address_2" class="col-md-2"><?php echo app_lang('address') . ' 2'; ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_textarea(array(
                                    "id" => "footer_address_2",
                                    "name" => "footer_address_2",
                                    "value" => get_setting("footer_address_2"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('address')
                                ));
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="row">
                            <label for="footer_email_1" class="col-md-2"><?php echo app_lang('email') . ' 1'; ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_input(array(
                                    "id" => "footer_email_1",
                                    "name" => "footer_email_1",
                                    "value" => get_setting("footer_email_1"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('email'),
                                    "data-rule-email" => true,
                                    "data-msg-email" => app_lang("enter_valid_email")
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="footer_email_2" class="col-md-2"><?php echo app_lang('email') . ' 2'; ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_input(array(
                                    "id" => "footer_email_2",
                                    "name" => "footer_email_2",
                                    "value" => get_setting("footer_email_2"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('email'),
                                    "data-rule-email" => true,
                                    "data-msg-email" => app_lang("enter_valid_email")
                                ));
                                ?>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <div class="row">
                            <label for="footer_phone_1" class="col-md-2"><?php echo app_lang('phone') . ' 1'; ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_input(array(
                                    "id" => "footer_phone_1",
                                    "name" => "footer_phone_1",
                                    "value" => get_setting("footer_phone_1"),
                                    "class" => "form-control"
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="footer_phone_2" class="col-md-2"><?php echo app_lang('phone') . ' 2'; ?></label>
                            <div class="col-md-10">
                                <?php
                                echo form_input(array(
                                    "id" => "footer_phone_2",
                                    "name" => "footer_phone_2",
                                    "value" => get_setting("footer_phone_2"),
                                    "class" => "form-control"
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <div class="row">
                            <label for="footer_contact_info_link_title" class="col-md-2"><?php echo app_lang('link'); ?></label>
                            <div class="col-md-4">
                                <?php
                                echo form_input(array(
                                    "id" => "footer_contact_info_link_title",
                                    "name" => "footer_contact_info_link_title",
                                    "value" => get_setting("footer_contact_info_link_title"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('link_title')
                                ));
                                ?>
                            </div>
                            <div class="col-md-6">
                                <?php
                                echo form_input(array(
                                    "id" => "footer_contact_info_link",
                                    "name" => "footer_contact_info_link",
                                    "value" => get_setting("footer_contact_info_link"),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('link')
                                ));
                                ?>
                            </div>
                        </div>
                    </div>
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
        var phoneInput1 = initializeIntlTelInput("#footer_phone_1");
        var phoneInput2 = initializeIntlTelInput("#footer_phone_2");

        $("#footer-settings-form").appForm({
            isModal: false,
            beforeAjaxSubmit: function(data) {
                $.each(data, function(index, obj) {
                    if (obj.name === "footer_about") {
                        var footerAbout = $("#footer_about_section").val().trim();
                        if (footerAbout === '' || /^<p>(<br>|&nbsp;|\s)*<\/p>$/.test(footerAbout)) {
                            data[index].value = '';
                        }
                    }

                    if (obj.name === "footer_phone_1" && phoneInput1) {
                        data[index].value = phoneInput1.getNumber();
                    }

                    if (obj.name === "footer_phone_2" && phoneInput2) {
                        data[index].value = phoneInput2.getNumber();
                    }
                });
            },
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

        //show/hide sections
        bindToggle("#enable_footer", "#footer-details-area");
        bindToggle("#footer_brand_profile", "#brand_profile_area");
        bindToggle("#footer_quick_links_enabled", "#quick_links_area");
        bindToggle("#footer_custom_column", "#custom_column_area");
        bindToggle("#footer_contact_info", "#contact_info_area");
    });

    function bindToggle(checkboxSelector, targetSelector) {
        $(checkboxSelector).on("change", function() {
            $(targetSelector).toggleClass("hide", !$(this).is(":checked"));
        });
    }
</script>