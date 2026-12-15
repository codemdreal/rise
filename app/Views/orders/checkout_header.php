<?php
/*
 * header of the store checkout page (store/process_order): back link, title and the steps.
 * The payment step is shown only when the order is paid online first, it starts from the "Confirm and pay" buttons of this page.
 * Optional vars (ex: a payment gateway page of a plugin): $active_step (cart|details|payment), $back_url, $back_text, $title.
 */
$active_step = isset($active_step) && in_array($active_step, array("cart", "details", "payment")) ? $active_step : "details";
$is_staff = isset($login_user->user_type) && $login_user->user_type === "staff";
$has_payment_step = !$is_staff && (get_setting("payment_flow") || $active_step === "payment");

$steps = array("cart" => app_lang("cart"), "details" => app_lang("order_details"));
if ($has_payment_step) {
    $steps["payment"] = app_lang("payment");
}

$step_keys = array_keys($steps);
$active_index = array_search($active_step, $step_keys);
?>

<div class="store-checkout-header">
    <div>
        <?php echo anchor(isset($back_url) && $back_url ? $back_url : get_uri("store"), "<i data-feather='arrow-left' class='icon-16'></i> " . (isset($back_text) && $back_text ? $back_text : app_lang("back_to_store")), array("class" => "store-checkout-back")); ?>
        <h1 class="store-checkout-title"><?php echo isset($title) && $title ? $title : app_lang("checkout"); ?></h1>
    </div>

    <?php if (!$is_staff) { ?>
        <ol class="store-checkout-steps">
            <?php
            foreach ($step_keys as $index => $step_key) {
                $step_class = $index < $active_index ? "done" : ($index === $active_index ? "active" : "");
                ?>
                <li class="<?php echo $step_class; ?>">
                    <span class="store-checkout-step-number"><?php echo $index < $active_index ? "<i data-feather='check' class='icon-14'></i>" : ($index + 1); ?></span>
                    <span class="store-checkout-step-title"><?php echo $steps[$step_key]; ?></span>
                </li>
            <?php } ?>
        </ol>
    <?php } ?>
</div>
