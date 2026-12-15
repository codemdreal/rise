<div class="rise-cart-content">
    <div class="rise-cart-header">
        <h4><?php echo app_lang("cart"); ?></h4>
        <?php if ($items) { ?>
            <span class="rise-cart-count" id="cart-items-count"><?php echo count($items); ?></span>
        <?php } ?>
    </div>
    <div class="rise-cart-body">
        <?php if (isset($unpaid_order_invoices) && $unpaid_order_invoices) {
            $unpaid_orders_count = count($unpaid_order_invoices);
            ?>
            <div class="cart-unpaid-orders b-b">
                <a href="#" class="cart-unpaid-orders-toggle d-flex align-items-center p10 pl15 pr15" data-bs-toggle="collapse" data-bs-target="#cart-unpaid-orders-list" aria-expanded="false">
                    <i data-feather="alert-circle" class="icon-16 text-warning flex-shrink-0"></i>
                    <span class="ms-2 me-auto"><?php echo $unpaid_orders_count === 1 ? app_lang("one_order_waiting_for_payment") : sprintf(app_lang("orders_waiting_for_payment"), $unpaid_orders_count); ?></span>
                    <i data-feather="chevron-down" class="icon-16 cart-unpaid-orders-chevron"></i>
                </a>
                <div id="cart-unpaid-orders-list" class="collapse">
                    <?php foreach ($unpaid_order_invoices as $unpaid_invoice) { ?>
                        <div class="d-flex align-items-center pl15 pr15 pb10">
                            <span class="me-auto text-off"><?php echo $unpaid_invoice->order_display_id . " &middot; " . to_currency($unpaid_invoice->invoice_total - $unpaid_invoice->total_paid, $unpaid_invoice->currency_symbol); ?></span>
                            <?php echo anchor(get_uri("invoices/preview/" . $unpaid_invoice->id), app_lang("pay_now"), array("class" => "btn btn-default btn-sm")); ?>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <?php if ($items) {
            foreach ($items as $item) {
                ?>
                <div class='js-item-row float-start message-row cart-item-row clearfix w100p' data-id='<?php echo $item->id; ?>' data-original_item_id="<?php echo $item->item_id; ?>">
                    <?php echo view("items/cart/cart_item_data", array("item" => $item)); ?>
                </div>
            <?php }
        } else { ?>
            <div class="chat-no-messages text-off text-center">
                <i data-feather="shopping-bag" height="4rem" width="4rem"></i><br />
                <?php echo app_lang("no_items_text"); ?>
            </div>
        <?php } ?>
    </div>

    <div class="rise-cart-footer">
        <?php if ($items) { ?>
            <div id="cart-total-section" class="cart-total">
                <?php echo view("items/cart/cart_total_section"); ?>
            </div>
            <?php echo anchor(get_uri("store/process_order"), "<i data-feather='check-circle' class='icon-16'></i> " . app_lang("process_order"), array("class" => "btn btn-primary w-100 rise-cart-button")); ?>
        <?php } else { ?>
            <div class="text-center">
                <?php echo anchor(get_uri("store/process_order"), "<i data-feather='check-circle' class='icon-16'></i> " . app_lang("create_new_order"), array("class" => "btn btn-primary rise-cart-button")); ?>
            </div>
        <?php } ?>
    </div>
</div>
