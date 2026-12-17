<?php
/*
Plugin Name: Passkey
Plugin URL: https://intern.digi5.net/passkey_settings
Description: Passkey (WebAuthn) registration and passwordless sign-in with fingerprint, face, or device PIN. Users manage passkeys from My preferences; admin settings under Settings > Plugins > Passkey.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/
if (!class_exists('Passkey\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/WebAuthn.php';
    require_once __DIR__ . '/Libraries/Store.php';
}
register_installation_hook("Passkey", function () { (new \Passkey\Libraries\Store())->install(); });
register_activation_hook("Passkey", function () { (new \Passkey\Libraries\Store())->install(); });
register_deactivation_hook("Passkey", function () {});
register_uninstallation_hook("Passkey", function () { (new \Passkey\Libraries\Store())->uninstall(); });

app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "passkey", "url" => "passkey_settings");
    return $settings_menu;
});

// "Sign in with a passkey" button under the sign-in form.
app_hooks()->add_action('app_hook_signin_extension', function () {
    try {
        $store = new \Passkey\Libraries\Store();
        if (!$store->enabled()) return;
    } catch (\Throwable $e) { return; }
    $base = rtrim(get_uri('passkey'), '/');
    $redirect = isset($_REQUEST['redirect']) ? (string) $_REQUEST['redirect'] : '';
    echo '<div style="margin-top:14px"><button type="button" id="pk-signin-btn" '
        . 'style="display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:11px 16px;'
        . 'background:#101828;color:#ffffff;border:1px solid #101828;border-radius:6px;font-size:15px;font-weight:600;cursor:pointer">'
        . '<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;flex:none"><circle cx="8" cy="15" r="4"/><path d="m10.9 12.1 8.6-8.6"/><path d="m18 5 2 2"/><path d="m15 8 2 2"/></svg> Sign in with a passkey</button></div>';
    echo view('Passkey\Views\passkey_js');
    echo '<script>document.getElementById("pk-signin-btn").addEventListener("click",function(){'
        . 'var btn=this;btn.disabled=true;'
        . 'PasskeyUI.login(' . json_encode($base) . ',' . json_encode($redirect) . ')'
        . '.then(function(r){window.location.href=r.redirect;})'
        . '.catch(function(e){btn.disabled=false;PasskeyUI.toast(e.name==="NotAllowedError"?"Passkey sign-in was cancelled.":e.message,false);});'
        . '});</script>';
});

// "Passkeys" link in My preferences (staff + client contacts).
foreach (array('app_hook_team_members_my_preferences_extension', 'app_hook_clients_my_preferences_extension') as $hook) {
    app_hooks()->add_action($hook, function () {
        $label = 'Passkeys';
        if (function_exists('app_lang')) { $v = app_lang('passkeys'); if ($v && $v !== 'default_lang.passkeys') $label = $v; }
        echo '<div style="margin-top:14px"><a href="' . htmlspecialchars(get_uri('passkey/manage'), ENT_QUOTES, 'UTF-8') . '"><svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-3px;flex:none"><circle cx="8" cy="15" r="4"/><path d="m10.9 12.1 8.6-8.6"/><path d="m18 5 2 2"/><path d="m15 8 2 2"/></svg> '
            . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</a></div>';
    });
}
