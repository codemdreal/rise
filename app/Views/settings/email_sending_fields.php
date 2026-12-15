<?php
/*
 * shared email sending fields of Settings > Email and Settings > Tickets > Email settings
 * $setting_prefix: "" (default) or "ticket_"
 * $context: default/tickets
 * $label_column / $field_column: bootstrap columns of the rows
 * each area has data-email-protocols (comma separated, "plugin" = any plugin protocol), the js shows it only for those protocols
 */
$setting_prefix = isset($setting_prefix) ? $setting_prefix : "";
$context = isset($context) ? $context : "default";
$label_column = isset($label_column) ? $label_column : "col-md-2";
$field_column = isset($field_column) ? $field_column : "col-md-10";

//one input row
$email_setting_row = function ($field, $label, $is_secret = false) use ($setting_prefix, $label_column, $field_column) {
    $field_name = $setting_prefix . $field;
    $field_data = array(
        "id" => $field_name,
        "name" => $field_name,
        "value" => $is_secret ? (get_setting($field_name) ? "******" : "") : get_setting($field_name),
        "class" => "form-control",
        "placeholder" => app_lang($label),
        "data-rule-required" => true,
        "data-msg-required" => app_lang("field_required"),
    );

    $input = $field === "email_smtp_pass" ? form_password($field_data) : form_input($field_data);
    return "<div class='form-group keep-border'><div class='row'><label for='$field_name' class='$label_column'>" . app_lang($label) . "</label><div class='$field_column'>$input</div></div></div>";
};

//oauth providers (credentials, authorized redirect uri)
$oauth_providers = array(
    "microsoft_outlook" => array(
        "field" => "outlook_smtp",
        "console" => anchor("https://portal.azure.com/", "Microsoft Azure Portal", array("target" => "_blank")),
        "redirect_uri" => get_uri("microsoft_api/save_" . $setting_prefix . "outlook_smtp_access_token")
    ),
    "gmail_smtp" => array(
        "field" => "gmail_smtp",
        "console" => anchor("https://console.developers.google.com", "Google API Console", array("target" => "_blank")),
        "redirect_uri" => get_uri("google_api/save_" . $setting_prefix . "gmail_smtp_access_token")
    )
);
?>

<div data-email-protocols="mail,smtp,plugin">
    <?php
    echo $email_setting_row("email_sent_from_name", "email_sent_from_name");
    echo $email_setting_row("email_sent_from_address", "email_sent_from_address");
    ?>
</div>

<div data-email-protocols="smtp">
    <?php
    echo $email_setting_row("email_smtp_host", "email_smtp_host");
    echo $email_setting_row("email_smtp_user", "email_smtp_user");
    echo $email_setting_row("email_smtp_pass", "email_smtp_password", true);
    echo $email_setting_row("email_smtp_port", "email_smtp_port");
    ?>

    <div class="form-group keep-border">
        <div class="row">
            <label for="<?php echo $setting_prefix; ?>email_smtp_security_type" class="<?php echo $label_column; ?>"><?php echo app_lang('security_type'); ?></label>
            <div class="<?php echo $field_column; ?>">
                <?php
                echo form_dropdown(
                    $setting_prefix . "email_smtp_security_type",
                    array(
                        "none" => "-",
                        "tls" => "TLS",
                        "ssl" => "SSL"
                    ),
                    get_setting($setting_prefix . 'email_smtp_security_type'),
                    "class='select2 mini' id='" . $setting_prefix . "email_smtp_security_type'"
                );
                ?>
            </div>
        </div>
    </div>
</div>

<?php foreach ($oauth_providers as $protocol => $provider) { ?>
    <div data-email-protocols="<?php echo $protocol; ?>">
        <div class="form-group keep-border">
            <div class="row">
                <label class="col-md-12"><?php echo app_lang("get_your_app_credentials_from_here") . " " . $provider["console"]; ?></label>
            </div>
        </div>

        <?php
        echo $email_setting_row($provider["field"] . "_client_id", "google_client_id");
        echo $email_setting_row($provider["field"] . "_client_secret", "google_client_secret", true);
        ?>

        <div class="form-group keep-border">
            <div class="row">
                <label class="<?php echo $label_column; ?>"><i data-feather="alert-triangle" class="icon-16 text-warning"></i> <?php echo app_lang('remember_to_add_this_url_in_authorized_redirect_uri'); ?></label>
                <div class="<?php echo $field_column; ?>">
                    <pre class="mt5"><?php echo $provider["redirect_uri"]; ?></pre>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<div class="form-group" data-email-protocols="microsoft_outlook,gmail_smtp">
    <div class="row">
        <label class="<?php echo $label_column; ?>"><?php echo app_lang('status'); ?></label>
        <div class="<?php echo $field_column; ?>">
            <?php if (get_setting($setting_prefix . "smtp_authorized")) { ?>
                <span class="ml5 badge bg-success"><?php echo app_lang("authorized"); ?></span>
            <?php } else { ?>
                <span class="ml5 badge" style="background:#F9A52D;"><?php echo app_lang("unauthorized"); ?></span>
            <?php } ?>
        </div>
    </div>
</div>

<?php
//plugins can add the fields of their protocols here, wrap them by <div data-email-protocols="your_protocol"> and use <div class="form-group keep-border"> rows
app_hooks()->do_action("app_hook_email_settings_extension", array("context" => $context, "setting_prefix" => $setting_prefix));
?>

<div class="form-group">
    <div class="row">
        <label for="<?php echo $setting_prefix; ?>send_test_mail_to" class="<?php echo $label_column; ?>"><?php echo app_lang('send_test_mail_to'); ?>
            <span class="help" data-container="body" data-bs-toggle="tooltip" title="Keep it blank if you are not interested to send test mail"><i data-feather="help-circle" class="icon-16"></i></span>
        </label>
        <div class="<?php echo $field_column; ?>">
            <?php
            echo form_input(array(
                "id" => $setting_prefix . "send_test_mail_to",
                "name" => "send_test_mail_to",
                "value" => "",
                "class" => "form-control",
                "placeholder" => "youremail@address.com",
                "data-rule-email" => true,
                "data-msg-email" => app_lang("enter_valid_email")
            ));
            ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    //show the areas of the selected protocol only
    function showEmailProtocolFields($form, protocol) {
        var coreProtocols = <?php echo json_encode(get_core_email_protocols()); ?>;
        var isPluginProtocol = protocol && protocol !== "default" && coreProtocols.indexOf(protocol) === -1; //"default" = use the default email settings (ticket tab)

        $form.find("[data-email-protocols]").each(function() {
            var protocols = ($(this).attr("data-email-protocols") || "").split(",");
            var show = protocols.indexOf(protocol) > -1 || (isPluginProtocol && protocols.indexOf("plugin") > -1);
            $(this).toggleClass("hide", !show);
        });
    }

    //the oauth protocols have to be authorized after saving
    function getEmailAuthorizeUrl(protocol, settingPrefix) {
        if (protocol === "microsoft_outlook") {
            return "<?php echo get_uri("microsoft_api/authorize_"); ?>" + settingPrefix + "outlook_smtp";
        } else if (protocol === "gmail_smtp") {
            return "<?php echo get_uri("google_api/authorize_"); ?>" + settingPrefix + "gmail_smtp";
        }

        //a plugin protocol can be authorized after saving too: <div data-email-protocols="your_protocol" data-setting-prefix="" data-authorize-url="...">
        return $("[data-email-protocols='" + protocol + "'][data-setting-prefix='" + settingPrefix + "'][data-authorize-url]").attr("data-authorize-url") || "";
    }
</script>
