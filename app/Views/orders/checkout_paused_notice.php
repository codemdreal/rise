<?php

use App\Libraries\Store_manager;

/*
 * slim notice on the store pages while the checkout is paused (store settings).
 * Clients and visitors: they can't place orders now. Staff: they still can, the notice tells them clients can't.
 */
if (!Store_manager::is_checkout_paused_for_clients()) {
    return;
}

$is_staff = isset($login_user->user_type) && $login_user->user_type === "staff";
$paused_until = Store_manager::get_checkout_paused_until();
$until_text = $paused_until ? " " . app_lang("store_checkout_expected_back_at") . " <b>" . format_to_datetime($paused_until) . "</b>." : "";
?>
<div class="store-checkout-paused-notice">
    <i data-feather="tool" class="icon-16"></i>
    <div>
        <?php
        if ($is_staff) {
            echo app_lang("store_checkout_paused_staff_notice") . $until_text . " " . anchor(get_uri("settings/store"), app_lang("store_settings"));
        } else {
            echo "<b>" . app_lang("store_checkout_paused_title") . "</b> " . nl2br(esc(Store_manager::get_checkout_paused_message())) . $until_text;
        }
        ?>
    </div>
</div>
