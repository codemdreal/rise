<div class="details-view-top-button clearfix">
    <?php
    echo view("includes/back_button", array("button_url" => get_uri("orders/index"), "button_text" => app_lang("orders"), "extra_class" => "float-start dark"));
    ?>
</div>

<div class="page-content order-details-view xs-full-width clearfix">
    <div class="container-fluid">
        <div class="row">
            <div class="col-md-12">
                <div id="order-details-top-bar">
                    <?php echo view("orders/order_top_bar"); ?>
                </div>

                <div class="details-view-wrapper d-flex">
                    <div class="w-100">
                        <?php echo view("orders/details"); ?>
                    </div>
                    <div class="flex-shrink-0 details-view-right-section">
                        <div id="order-details-order-info">
                            <?php echo view("orders/order_info"); ?>
                        </div>

                        <?php echo view("orders/order_actions"); ?>

                        <?php echo view("orders/deliverables", array("is_staff_view" => true)); ?>

                        <?php
                        if ($order_info->paid_at) {
                            echo view("orders/order_payment_info");
                        }

                        if ($can_view_invoices && !($order_info->paid_at && !$order_info->invoices)) {
                            echo view("orders/order_invoice_lists");

                            echo view("orders/order_invoice_payment_list");
                        }
                        ?>

                        <?php
                        if (get_setting("module_task")) {
                            echo view("orders/tasks/index");
                        }
                        ?>

                        <?php if (can_access_reminders_module()) { ?>
                            <div class="card reminders-card" id="order-reminders">
                                <div class="card-header fw-bold">
                                    <i data-feather="clock" class="icon-16"></i> &nbsp;<?php echo app_lang("reminders") . " (" . app_lang('private') . ")"; ?>
                                </div>
                                <div class="card-body">
                                    <?php echo view("reminders/reminders_view_data", array("order_id" => $order_info->id, "hide_form" => true, "reminder_view_type" => "order")); ?>
                                </div>
                            </div>
                        <?php } ?>

                        <?php echo view("activity_logs/timeline_section", array("context" => "order", "context_id" => $order_info->id)); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php echo view("orders/update_order_status_script", array("details_view" => true)); ?>

<script type="text/javascript">
    $(document).ready(function() {
        //initialize mobile view layout
        initMobileViewLayout();
    });
</script>