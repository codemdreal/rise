<?php
//payment of an order paid without invoice (the provider of the payment method sends the invoice)
$card_class = isset($card_class) ? $card_class : "";
?>
<div class="card <?php echo $card_class; ?>">
    <div class="card-header fw-bold">
        <i data-feather="credit-card" class="icon-16"></i> &nbsp;<?php echo app_lang("payment"); ?>
    </div>
    <div class="card-body">
        <ul class="list-group info-list">
            <li class="list-group-item">
                <span title="<?php echo app_lang("amount"); ?>"><i data-feather="check-circle" class="icon-16 mr5"></i> <?php echo app_lang("paid") . ": " . to_currency($order_info->paid_amount, $order_info->currency_symbol); ?></span>
            </li>
            <?php if ($order_info->payment_method_title) { ?>
                <li class="list-group-item">
                    <span title="<?php echo app_lang("payment_method"); ?>"><i data-feather="credit-card" class="icon-16 mr5"></i> <?php echo esc($order_info->payment_method_title); ?></span>
                </li>
            <?php } ?>
            <li class="list-group-item">
                <span title="<?php echo app_lang("payment_date"); ?>"><i data-feather="calendar" class="icon-16 mr5"></i> <?php echo format_to_datetime($order_info->paid_at); ?></span>
            </li>
            <?php if ($order_info->transaction_id) { ?>
                <li class="list-group-item">
                    <span class="text-break" title="<?php echo app_lang("transaction_id"); ?>"><i data-feather="hash" class="icon-16 mr5"></i> <?php echo esc($order_info->transaction_id); ?></span>
                </li>
            <?php } ?>
            <li class="list-group-item text-off">
                <i data-feather="info" class="icon-16 mr5"></i> <?php echo app_lang("invoice_sent_by_payment_provider"); ?>
            </li>
        </ul>
        <?php
        //plugins can add more, ex: a link to download the invoice from the provider
        app_hooks()->do_action("app_hook_order_payment_info_extension", array("order_info" => $order_info));
        ?>
    </div>
</div>
