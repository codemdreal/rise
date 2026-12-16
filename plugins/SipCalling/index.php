<?php
/*
Plugin Name: SIP Calling
Plugin URL: https://intern.digi5.net/sip_calling_settings
Description: Custom SIP trunk calling inside the CRM. Admin connects a SIP trunk (host, port, username, password, caller ID, transport, codecs, WebSocket endpoint), sets who can call per role or per user, and permitted team members get a browser softphone with a full dial pad, click-to-call from client/lead pages, incoming call answer/reject, and a call log with notes.
Version: 1.0.0
Requires at least: 3.0
Author: DIGI5 LTD
Author URL: https://digi5.net
*/
if (!class_exists('SipCalling\\Libraries\\Store', false)) {
    require_once __DIR__ . '/Libraries/Store.php';
}
register_installation_hook("SipCalling", function () { (new \SipCalling\Libraries\Store())->install(); });
register_activation_hook("SipCalling", function () { (new \SipCalling\Libraries\Store())->install(); });
register_deactivation_hook("SipCalling", function () {});
register_uninstallation_hook("SipCalling", function () { (new \SipCalling\Libraries\Store())->uninstall(); });

/** Current staff user + calling permission, or null. Never throws. */
function sip_calling_current_caller() {
    static $cached = false, $result = null;
    if ($cached) return $result;
    $cached = true;
    try {
        $store = new \SipCalling\Libraries\Store();
        if (!$store->enabled()) return null;
        $users = model("App\\Models\\Users_model", false);
        $uid = $users->login_user_id();
        if (!$uid) return null;
        $access = $users->get_access_info($uid);
        if (!$access || $access->user_type !== 'staff') return null;
        if (!$store->canCall($uid, $access)) return null;
        return $result = array($uid, $access, $store);
    } catch (\Throwable $e) { return null; }
}

app_hooks()->add_filter('app_filter_admin_settings_menu', function ($settings_menu) {
    $settings_menu["plugins"][] = array("name" => "sip_calling", "url" => "sip_calling_settings");
    return $settings_menu;
});

// "Calling" in the staff left menu for permitted users.
app_hooks()->add_filter('app_filter_staff_left_menu', function ($sidebar_menu) {
    if (sip_calling_current_caller()) {
        $sidebar_menu["sip_calling"] = array("name" => "calling", "url" => "sip_calling", "class" => "phone-call",
            "sub_pages" => array("sip_calling", "sip_calling_settings"));
    }
    return $sidebar_menu;
});

// Role permission: "Can use calling (SIP softphone)".
app_hooks()->add_action('app_hook_role_permissions_extension', function () {
    $checked = false;
    try {
        $uri = function_exists('uri_string') ? uri_string() : '';
        if (preg_match('#roles/permissions/(\d+)#', (string) $uri, $m)) {
            $db = db_connect('default');
            $row = $db->table($db->getPrefix() . 'roles')->where('id', (int) $m[1])->get()->getRow();
            if ($row && $row->permissions) {
                $p = @unserialize($row->permissions);
                $checked = is_array($p) && !empty($p['can_use_calling']);
            }
        }
    } catch (\Throwable $e) {}
    $label = 'Can use calling (SIP softphone)';
    if (function_exists('app_lang')) { $v = app_lang('can_use_calling'); if ($v && $v !== 'default_lang.can_use_calling') $label = $v; }
    echo '<li><span data-feather="phone-call" class="icon-14 ml-20"></span><h5>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . ':</h5>'
        . '<div><input type="checkbox" class="form-check-input" id="can_use_calling" name="can_use_calling" value="1"'
        . ($checked ? ' checked' : '') . '> <label for="can_use_calling">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</label></div></li>';
});
app_hooks()->add_filter('app_filter_role_permissions_save_data', function ($permissions) {
    $permissions['can_use_calling'] = !empty($_POST['can_use_calling']) ? '1' : '';
    return $permissions;
});

// Click-to-call tab on client and lead details.
app_hooks()->add_filter('app_filter_client_details_ajax_tab', function ($tabs, $client_id) {
    if (sip_calling_current_caller()) {
        $tabs[] = array('title' => app_lang('calling'), 'url' => get_uri('sip_calling/client_tab/' . (int) $client_id), 'target' => 'client-sip-calling');
    }
    return $tabs;
});
app_hooks()->add_filter('app_filter_lead_details_ajax_tab', function ($tabs, $lead_id) {
    if (sip_calling_current_caller()) {
        $tabs[] = array('title' => app_lang('calling'), 'url' => get_uri('sip_calling/lead_tab/' . (int) $lead_id), 'target' => 'lead-sip-calling');
    }
    return $tabs;
});

// Global softphone (dial pad, incoming popup) on every CRM page for permitted users.
app_hooks()->add_action('app_hook_layout_main_view_extension', function () {
    if (!sip_calling_current_caller()) return;
    echo view('SipCalling\Views\softphone');
});
