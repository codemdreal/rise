<!-- cart panel totals, reloaded after a quantity change or delete -->
<div class="rise-cart-totals">
    <div class="rise-cart-total-row">
        <span><?php echo app_lang("sub_total"); ?></span>
        <span><?php echo to_currency($order_total_summary->order_subtotal); ?></span>
    </div>

    <?php if ($order_total_summary->tax) { ?>
        <div class="rise-cart-total-row">
            <span><?php echo $order_total_summary->tax_name; ?></span>
            <span><?php echo to_currency($order_total_summary->tax); ?></span>
        </div>
    <?php } ?>
    <?php if ($order_total_summary->tax2) { ?>
        <div class="rise-cart-total-row">
            <span><?php echo $order_total_summary->tax_name2; ?></span>
            <span><?php echo to_currency($order_total_summary->tax2); ?></span>
        </div>
    <?php } ?>

    <div class="rise-cart-total-row rise-cart-grand-total">
        <span><?php echo app_lang("total"); ?></span>
        <span class="cart-total-value" data-value="<?php echo $order_total_summary->order_total; ?>"><?php echo to_currency($order_total_summary->order_total); ?></span>
    </div>
</div>
