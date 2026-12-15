<!-- cart totals in the order summary of the checkout page, reloaded after an item is deleted -->
<div class="store-checkout-totals">
    <div class="store-checkout-total-row">
        <span><?php echo app_lang("sub_total"); ?></span>
        <span><?php echo to_currency($order_total_summary->order_subtotal); ?></span>
    </div>

    <?php if ($order_total_summary->tax) { ?>
        <div class="store-checkout-total-row">
            <span><?php echo $order_total_summary->tax_name; ?></span>
            <span><?php echo to_currency($order_total_summary->tax); ?></span>
        </div>
    <?php } ?>
    <?php if ($order_total_summary->tax2) { ?>
        <div class="store-checkout-total-row">
            <span><?php echo $order_total_summary->tax_name2; ?></span>
            <span><?php echo to_currency($order_total_summary->tax2); ?></span>
        </div>
    <?php } ?>

    <div class="store-checkout-total-row store-checkout-grand-total">
        <span><?php echo app_lang("total"); ?></span>
        <span><?php echo to_currency($order_total_summary->order_total); ?></span>
    </div>
</div>

<?php if (!empty($show_recurring_items_note)) { ?>
    <div class="store-checkout-note"><i data-feather="refresh-cw" class="icon-14"></i> <?php echo app_lang("recurring_items_in_order_message"); ?></div>
<?php } ?>
