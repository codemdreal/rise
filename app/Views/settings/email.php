<div id="page-content" class="page-wrapper clearfix">
    <div class="row">
        <div class="col-sm-3 col-lg-2">
            <?php
            $tab_view['active_tab'] = "email";
            echo view("settings/tabs", $tab_view);
            ?>
        </div>

        <div class="col-sm-9 col-lg-10">
            <?php echo form_open(get_uri("settings/save_email_settings"), array("id" => "email-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>
            <div class="card">
                <div class="card-header">
                    <h4><?php echo app_lang("email_settings"); ?></h4>
                </div>
                <div class="card-body">

                    <div class="form-group">
                        <div class="row">
                            <label for="email_protocol" class=" col-md-2"><?php echo app_lang('email_protocol'); ?></label>
                            <div class=" col-md-10">
                                <?php
                                echo form_dropdown(
                                    "email_protocol",
                                    get_email_protocols_dropdown("default"),
                                    get_setting('email_protocol'),
                                    "class='select2 mini' id='email-protocol'"
                                );
                                ?>
                            </div>
                        </div>
                    </div>

                    <?php echo view("settings/email_sending_fields", array("setting_prefix" => "", "context" => "default")); ?>

                </div>
                <div class="card-footer">
                    <button id="save-button" data-email-protocols="mail,smtp,plugin" type="submit" class="btn btn-primary"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save'); ?></button>
                    <button id="save-and-authorize-button" data-email-protocols="microsoft_outlook,gmail_smtp" type="submit" class="btn btn-primary ml5"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save_and_authorize'); ?></button>
                </div>
            </div>
            <?php echo form_close(); ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {

        $("#email-settings-form").appForm({
            isModal: false,
            onSubmit: function() {
                appLoader.show();
            },
            onSuccess: function(result) {
                appLoader.hide();
                appAlert.success(result.message, {
                    duration: 10000
                });

                //for microsoft outlook and gmail, redirect to authorization
                var authorizeUrl = getEmailAuthorizeUrl($("#email-protocol").val(), "");
                if (authorizeUrl) {
                    window.location.href = authorizeUrl;
                }
            },
            onError: function(result) {
                appLoader.hide();
                appAlert.error(result.message);
            }
        });

        $("#email-settings-form .select2").select2();

        // Get initial protocol or fallback to mail
        var initialProtocol = "<?php echo get_setting('email_protocol'); ?>";
        if (!initialProtocol) {
            initialProtocol = "mail";
        }

        showEmailProtocolFields($("#email-settings-form"), initialProtocol);

        $("#email-protocol").select2().on("change", function() {
            showEmailProtocolFields($("#email-settings-form"), $(this).val());
        });
    });
</script>