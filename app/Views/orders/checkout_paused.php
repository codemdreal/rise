<?php

use App\Libraries\Store_manager;

/*
 * shown instead of the checkout/payment page to clients and visitors while the checkout is paused (store settings)
 */
$paused_until = Store_manager::get_checkout_paused_until();
$seconds_left = $paused_until ? max(0, strtotime($paused_until) - strtotime(get_current_utc_time())) : 0;
?>
<div id="page-content" class="page-wrapper clearfix">
    <div class="store-checkout-page">
        <div class="card store-checkout-paused">
            <div class="store-checkout-paused-icon">
                <i data-feather="tool" class="icon-32"></i>
            </div>

            <h1 class="store-checkout-paused-title"><?php echo app_lang("store_checkout_paused_title"); ?></h1>
            <div class="store-checkout-paused-message"><?php echo nl2br(esc(Store_manager::get_checkout_paused_message())); ?></div>

            <?php if ($paused_until) { ?>
                <div class="store-checkout-paused-time">
                    <i data-feather="clock" class="icon-16"></i>
                    <span>
                        <?php echo app_lang("store_checkout_expected_back_at"); ?>
                        <b><?php echo format_to_datetime($paused_until); ?></b>
                        <span id="store-checkout-paused-countdown" class="text-off" data-seconds="<?php echo $seconds_left; ?>"></span>
                    </span>
                </div>
            <?php } ?>

            <div class="store-checkout-paused-note"><?php echo app_lang("store_checkout_paused_cart_note"); ?></div>

            <div class="store-checkout-paused-buttons">
                <?php echo anchor(get_uri("store"), "<i data-feather='arrow-left' class='icon-16'></i> " . app_lang("back_to_store"), array("class" => "btn btn-default")); ?>
                <?php echo anchor(get_uri("store/process_order"), "<i data-feather='refresh-cw' class='icon-16'></i> " . app_lang("store_checkout_try_again"), array("class" => "btn btn-primary")); ?>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var $countdown = $("#store-checkout-paused-countdown");
        if (!$countdown.length) {
            return;
        }

        var endsAt = Date.now() + ($countdown.data("seconds") * 1000);

        var showTimeLeft = function () {
            var minutes = Math.ceil((endsAt - Date.now()) / 60000);
            if (minutes <= 0) {
                $countdown.text("");
                return;
            }

            var hours = Math.floor(minutes / 60),
                    timeLeft = (hours ? hours + "<?php echo app_lang("store_checkout_hours_short"); ?> " : "") + (minutes % 60) + "<?php echo app_lang("store_checkout_minutes_short"); ?>";

            $countdown.text("(" + "<?php echo app_lang("store_checkout_time_left"); ?>".replace("%s", timeLeft) + ")");
            setTimeout(showTimeLeft, 30000);
        };

        showTimeLeft();
    });
</script>
