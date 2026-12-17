<?php
/*
Plugin Name: Resend Mail
Plugin URL: https://intern.digi5.net/settings/email
Description: Adds Resend as an email protocol in Settings > Email (and Settings > Tickets > Email settings). Paste a Resend API key, set Resend-only sender details, and every CRM mail (invitations, notifications, leave, invoices, tickets) is sent through the Resend API. The SMTP settings stay saved, so switching back to SMTP works any time.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/
if (!class_exists('ResendMail\\Libraries\\Resend_mailer', false)) {
    require_once __DIR__ . '/Libraries/Resend_mailer.php';
}
register_installation_hook("ResendMail", function () {});
register_activation_hook("ResendMail", function () {});
register_deactivation_hook("ResendMail", function () {});
register_uninstallation_hook("ResendMail", function () {});

// "Resend" in the Email protocol dropdown of both email settings screens.
app_hooks()->add_filter('app_filter_email_protocols', function ($protocols) {
    $protocols["resend"] = "Resend";
    return $protocols;
});

// Resend fields under the protocol dropdown, shown only when Resend is selected.
// The API key is a password field and is never printed back (****** when saved).
app_hooks()->add_action('app_hook_email_settings_extension', function ($data) {
    $prefix = isset($data["setting_prefix"]) ? $data["setting_prefix"] : "";
    $label_column = $prefix === "ticket_" ? "col-md-3" : "col-md-2";
    $field_column = $prefix === "ticket_" ? "col-md-9" : "col-md-10";

    $row = function ($field, $label, $value, $is_password = false, $help = "") use ($prefix, $label_column, $field_column) {
        $name = $prefix . $field;
        $input = $is_password
            ? form_password(array("id" => $name, "name" => $name, "value" => $value, "class" => "form-control", "autocomplete" => "new-password", "placeholder" => "re_..."))
            : form_input(array("id" => $name, "name" => $name, "value" => $value, "class" => "form-control"));
        $help_html = $help ? "<div class='text-muted mt5'>" . $help . "</div>" : "";
        return "<div class='form-group keep-border'><div class='row'>"
            . "<label for='$name' class='$label_column'>" . app_lang($label) . "</label>"
            . "<div class='$field_column'>$input$help_html</div></div></div>";
    };

    echo "<div data-email-protocols='resend'>";
    echo "<div class='form-group keep-border'><div class='row'><label class='col-md-12'>"
        . app_lang("resend_get_api_key") . " "
        . anchor("https://resend.com/api-keys", "resend.com/api-keys", array("target" => "_blank"))
        . "</label></div></div>";
    echo $row("resend_api_key", "resend_api_key", get_setting($prefix . "resend_api_key") ? "******" : "", true, app_lang("resend_api_key_help"));
    echo $row("resend_from_name", "resend_from_name", get_setting($prefix . "resend_from_name"), false, app_lang("resend_sender_help"));
    echo $row("resend_from_address", "resend_from_address", get_setting($prefix . "resend_from_address"));
    echo $row("resend_reply_to", "resend_reply_to", get_setting($prefix . "resend_reply_to"));
    echo "</div>";
});

// Save the Resend fields with the email settings. The API key is encrypted at rest;
// ****** keeps the saved key, an empty field clears it.
app_hooks()->add_action('app_hook_email_settings_save_data', function ($data) {
    $prefix = isset($data["setting_prefix"]) ? $data["setting_prefix"] : "";
    $request = \Config\Services::request();
    $settings_model = model("App\\Models\\Settings_model");

    foreach (array("resend_from_name", "resend_from_address", "resend_reply_to") as $field) {
        $value = trim((string) $request->getPost($prefix . $field));
        $value = remove_quotations($value);
        $settings_model->save_setting($prefix . $field, $value);
        config('Rise')->app_settings_array[$prefix . $field] = $value;
    }

    $api_key = trim((string) $request->getPost($prefix . "resend_api_key"));
    if ($api_key !== "******") {
        $value = $api_key ? encrypt_secret_value($api_key) : "";
        $settings_model->save_setting($prefix . "resend_api_key", $value);
        config('Rise')->app_settings_array[$prefix . "resend_api_key"] = $value;
    }
});

// Send through Resend when it is the selected protocol. All CRM mail goes through
// send_app_mail(), so invitations, notifications, leave, invoices and tickets are covered.
app_hooks()->add_filter('app_filter_send_app_mail', function ($result, $data) {
    if (!isset($data["protocol"]) || $data["protocol"] !== "resend") {
        return $result;
    }
    $error = "";
    $mailer = new \ResendMail\Libraries\Resend_mailer();
    return $mailer->send($data["to"], $data["subject"], $data["message"], $data["options"], $data["email_settings"], $error);
});
