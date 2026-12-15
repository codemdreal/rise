<?php
/*
Plugin Name: Social Login
Plugin URL: https://intern.digi5.net/social_login_settings
Description: Login with Google and Login with Facebook on the sign-in page (OAuth2 authorization code flow). Only existing active accounts with a matching verified email are signed in, unless the admin enables auto-creating new users. Admin settings under Settings > Plugins > Social Login.
Version: 1.1.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/

// The plugin namespace is only autoloaded once the plugin is ACTIVATED
// (app/Config/Autoload.php), so during install/activate/uninstall the
// Store class is not autoloadable yet and the hooks would fatal — which
// leaves the Plugins page spinner running forever. Load explicitly.
if (!class_exists('SocialLogin\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/SocialAuth.php';
    require_once __DIR__ . '/Libraries/Store.php';
}

register_installation_hook("SocialLogin", function () {
    (new \SocialLogin\Libraries\Store())->install();
});

register_activation_hook("SocialLogin", function () {
    // Idempotent: also covers installs where the plugin files were copied
    // in manually instead of uploaded through the plugin installer.
    (new \SocialLogin\Libraries\Store())->install();
});

register_deactivation_hook("SocialLogin", function () {
    // Keep settings/links on deactivation; uninstall removes them.
});

register_uninstallation_hook("SocialLogin", function () {
    (new \SocialLogin\Libraries\Store())->uninstall();
});

// Settings sidebar entry (admin settings menu). The name is a language
// key, translated in Language/<locale>/custom_lang.php.
app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "social_login", "url" => "social_login_settings");
    return $settings_menu;
});

// OAuth callbacks arrive as cross-site GET redirects from Google/Facebook.
app_hooks()->add_filter('app_filter_app_csrf_exclude_uris', function ($uris) {
    $uris[] = "social_login/google/callback";
    $uris[] = "social_login/facebook/callback";
    return $uris;
});

// "Login with Google / Facebook" buttons under the sign-in form.
// A provider's button only appears when it is enabled and configured.
// Wrapped so a storage problem can never break the sign-in page.
app_hooks()->add_action('app_hook_signin_extension', function () {
    try {
        $store = new \SocialLogin\Libraries\Store();
        $google = $store->providerReady('google');
        $facebook = $store->providerReady('facebook');
    } catch (\Throwable $e) {
        return;
    }
    if (!$google && !$facebook) {
        return;
    }
    $redirect = isset($_REQUEST['redirect']) ? (string) $_REQUEST['redirect'] : '';
    $query = $redirect !== '' ? '?redirect=' . urlencode($redirect) : '';
    $googleIcon = '<svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.1H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.3 6.1 29.3 4 24 4 13 4 4 13 4 24s9 20 20 20 20-9 20-20c0-1.3-.1-2.6-.4-3.9z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 8 3l5.7-5.7C34.3 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-8l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.1H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C36.9 39.2 44 34 44 24c0-1.3-.1-2.6-.4-3.9z"/></svg>';
    $facebookIcon = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#ffffff" d="M13.5 21v-7h2.4l.4-3h-2.8V9.1c0-.9.3-1.5 1.6-1.5h1.3V4.9c-.3 0-1.1-.1-2-.1-2 0-3.4 1.2-3.4 3.5V11H8.5v3H11v7h2.5z"/></svg>';
    echo '<div style="margin-top:20px">';
    echo '<div style="display:flex;align-items:center;gap:10px;color:#80868b;font-size:13px;margin-bottom:12px">'
        . '<span style="flex:1;border-top:1px solid #dadce0"></span>or<span style="flex:1;border-top:1px solid #dadce0"></span></div>';
    if ($google) {
        echo '<a href="' . htmlspecialchars(get_uri('social_login/google') . $query, ENT_QUOTES, 'UTF-8') . '" '
            . 'style="display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:11px 16px;margin-bottom:10px;'
            . 'background:#ffffff;color:#1f1f1f;border:1px solid #dadce0;border-radius:6px;font-size:15px;font-weight:500;text-decoration:none">'
            . $googleIcon . 'Login with Google</a>';
    }
    if ($facebook) {
        echo '<a href="' . htmlspecialchars(get_uri('social_login/facebook') . $query, ENT_QUOTES, 'UTF-8') . '" '
            . 'style="display:flex;align-items:center;justify-content:center;gap:10px;width:100%;padding:11px 16px;margin-bottom:10px;'
            . 'background:#1877f2;color:#ffffff;border:1px solid #1877f2;border-radius:6px;font-size:15px;font-weight:500;text-decoration:none">'
            . $facebookIcon . 'Login with Facebook</a>';
    }
    echo '</div>';
});

// Second-step gate: after invitation signup / password signin, a user with
// no connected Google/Facebook account is sent to /social_login/connect
// before reaching the app. Runs in Security_Controller's constructor via
// app_hook_before_app_access, so it covers the dashboard redirect after
// signup+signin without any core change. Exempt: the connect flow itself,
// social login/settings (admin must always reach settings to turn this
// off), sign-out, non-GET and AJAX requests (never break API calls).
app_hooks()->add_action('app_hook_before_app_access', function ($data) {
    try {
        $userId = isset($data['login_user_id']) ? (int) $data['login_user_id'] : 0;
        if (!$userId || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            return; // AJAX
        }
        $uri = function_exists('uri_string') ? trim((string) uri_string(), '/') : '';
        foreach (array('social_login', 'social_login_settings', 'signin/sign_out', 'sign_out') as $exempt) {
            if ($uri === $exempt || strpos($uri, $exempt . '/') === 0) {
                return;
            }
        }
        $store = new \SocialLogin\Libraries\Store();
        if (!\SocialLogin\Libraries\SocialAuth::needsConnect(
            $store->requireConnect(), $store->readyProviders(), $store->linkedProviders($userId)
        )) {
            return;
        }
        header('Location: ' . get_uri('social_login/connect'));
        exit;
    } catch (\Throwable $e) {
        return; // never lock the app out on a storage problem
    }
});

// "Connected accounts" link in My preferences (staff + client contacts).
foreach (array('app_hook_team_members_my_preferences_extension', 'app_hook_clients_my_preferences_extension') as $hook) {
    app_hooks()->add_action($hook, function () {
        echo '<div style="margin-top:14px"><a href="' . htmlspecialchars(get_uri('social_login/connect'), ENT_QUOTES, 'UTF-8')
            . '">' . htmlspecialchars(app_lang('connect_your_account') !== 'default_lang.connect_your_account' ? app_lang('connect_your_account') : 'Connect your account (Google / Facebook)', ENT_QUOTES, 'UTF-8') . '</a></div>';
    });
}
