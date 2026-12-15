<?php echo form_open(get_uri("settings/save_ticket_email_settings"), array("id" => "ticket-email-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>
<div class="mb0">
    <div class="card-body">

        <div class="form-group">
            <div class="row">
                <div class="col-md-12">
                    <i data-feather='info' class="icon-16"></i> <?php echo app_lang("ticket_email_settings_help_message"); ?>
                </div>
            </div>
        </div>

        <div class="form-group">
            <div class="row">
                <label for="ticket-email-protocol" class="col-md-3"><?php echo app_lang('email_protocol'); ?></label>
                <div class="col-md-9">
                    <?php
                    $email_protocols = array("" => app_lang("use_default_email_settings")) + get_email_protocols_dropdown("tickets");
                    echo form_dropdown(
                        "ticket_email_protocol",
                        $email_protocols,
                        get_setting('ticket_email_protocol'),
                        "class='select2' id='ticket-email-protocol'"
                    );
                    ?>
                </div>
            </div>
        </div>

        <?php echo view("settings/email_sending_fields", array("setting_prefix" => "ticket_", "context" => "tickets", "label_column" => "col-md-3", "field_column" => "col-md-9")); ?>
    </div>

    <div class="card-footer">
        <button type="submit" data-email-protocols="default,mail,smtp,plugin" class="btn btn-primary"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save'); ?></button>
        <button type="submit" data-email-protocols="microsoft_outlook,gmail_smtp" class="btn btn-primary"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save_and_authorize'); ?></button>
    </div>
</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        var $form = $("#ticket-email-settings-form"),
            $protocol = $("#ticket-email-protocol");

        $form.appForm({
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
                var authorizeUrl = getEmailAuthorizeUrl($protocol.val(), "ticket_");
                if (authorizeUrl) {
                    window.location.href = authorizeUrl;
                }
            },
            onError: function(result) {
                appLoader.hide();
                appAlert.error(result.message);
            }
        });

        $form.find(".select2").select2();
        $form.find('[data-bs-toggle="tooltip"]').tooltip();

        //"" = use the default email settings, show only the test mail field and the save button
        showEmailProtocolFields($form, $protocol.val() || "default");

        $protocol.on("change", function() {
            showEmailProtocolFields($form, $(this).val() || "default");
        });
    });
</script>
