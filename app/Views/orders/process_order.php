<?php
$is_staff = isset($login_user->user_type) && $login_user->user_type === "staff";
$note_enabled = \App\Libraries\Store_manager::is_order_note_enabled(isset($login_user) ? $login_user : null);
//signed in clients have nothing to fill here when the note is disabled and there are no custom fields
$show_details_card = $is_staff || !isset($login_user->id) || $note_enabled || !empty($custom_fields);

$submit_btn_text = app_lang('place_order');
//payment first: clients get one "Confirm and pay" button per online payment method instead, the payment starts from here
$is_payment_first_client = isset($login_user->user_type) && $login_user->user_type == "client" && get_setting("payment_flow") === "payment_order_invoice";
$pay_methods = isset($checkout_payment_methods) ? $checkout_payment_methods : array();
if (get_setting("payment_flow")) {
    if (isset($login_user->id) && $login_user->user_type == "client") {
        $submit_btn_text = app_lang('submit_order');
    } else if (!isset($login_user->id)) {
        $submit_btn_text = app_lang('save_and_continue_to_login_for_payment');
    }
}
?>
<div id="page-content" class="page-wrapper clearfix">
    <div class="store-checkout-page process-order-preview" id="process-order-preview">

        <?php echo view("orders/checkout_header", array("active_step" => "details")); ?>

        <?php echo view("orders/checkout_paused_notice"); ?>

        <?php echo form_open(get_uri("store/place_order"), array("id" => "place-order-form", "class" => "general-form", "role" => "form")); ?>

        <div class="store-checkout-layout">
            <div class="store-checkout-main">

                <div class="card store-checkout-card">
                    <div class="store-checkout-card-header">
                        <div>
                            <h4><?php echo app_lang("items"); ?></h4>
                            <div class="text-off font-13"><?php echo app_lang("process_order_info_message"); ?></div>
                        </div>
                        <?php
                        //clients add items from the store only
                        if ($is_staff) {
                            echo modal_anchor(get_uri("store/item_modal_form"), "<i data-feather='plus-circle' class='icon-16'></i> " . app_lang('add_item'), array("class" => "btn btn-default add-item-btn", "title" => app_lang('add_item')));
                        }
                        ?>
                    </div>
                    <div class="table-responsive store-checkout-items">
                        <table id="order-item-table" class="display mt0" width="100%">
                        </table>
                    </div>
                </div>

                <?php if ($show_details_card) { ?>
                <div class="card store-checkout-card">
                    <div class="store-checkout-card-header">
                        <h4><?php echo app_lang($is_staff ? "details" : "your_details"); ?></h4>
                    </div>
                    <div class="store-checkout-card-body">

                        <?php if ($is_staff && count($companies_dropdown) > 1) { ?>
                            <div class="form-group">
                                <label for="company_id"><?php echo app_lang('company'); ?></label>
                                <?php
                                echo form_input(array(
                                    "id" => "company_id",
                                    "name" => "company_id",
                                    "value" => get_default_company_id(),
                                    "class" => "form-control",
                                    "placeholder" => app_lang('company')
                                ));
                                ?>
                            </div>
                        <?php } ?>

                        <?php if (isset($clients_dropdown) && $clients_dropdown) { ?>
                            <div class="form-group">
                                <label for="client_id"><?php echo app_lang('client'); ?></label>
                                <?php
                                echo form_input(array(
                                    "id" => "client_id",
                                    "name" => "client_id",
                                    "value" => "",
                                    "class" => "form-control validate-hidden",
                                    "placeholder" => app_lang('client'),
                                    "data-rule-required" => true,
                                    "data-msg-required" => app_lang("field_required"),
                                ));
                                ?>
                            </div>
                        <?php } ?>

                        <?php if (!isset($login_user->id)) { ?>
                            <div class="client-info-section">
                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="first_name"><?php echo app_lang('first_name'); ?></label>
                                        <?php
                                        echo form_input(array(
                                            "id" => "first_name",
                                            "name" => "first_name",
                                            "class" => "form-control",
                                            "placeholder" => app_lang('first_name'),
                                            "data-rule-required" => true,
                                            "data-msg-required" => app_lang("field_required"),
                                        ));
                                        ?>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="last_name"><?php echo app_lang('last_name'); ?></label>
                                        <?php
                                        echo form_input(array(
                                            "id" => "last_name",
                                            "name" => "last_name",
                                            "class" => "form-control",
                                            "placeholder" => app_lang('last_name'),
                                            "data-rule-required" => true,
                                            "data-msg-required" => app_lang("field_required"),
                                        ));
                                        ?>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label><?php echo app_lang('type'); ?></label>
                                    <div>
                                        <?php
                                        echo form_radio(array(
                                            "id" => "type_organization",
                                            "name" => "account_type",
                                            "class" => "form-check-input account-type",
                                            "data-msg-required" => app_lang("field_required"),
                                        ), "organization", true);
                                        ?>
                                        <label for="type_organization" class="mr15"><?php echo app_lang('organization'); ?></label>
                                        <?php
                                        echo form_radio(array(
                                            "id" => "type_person",
                                            "name" => "account_type",
                                            "class" => "form-check-input account-type",
                                            "data-msg-required" => app_lang("field_required"),
                                        ), "person", false);
                                        ?>
                                        <label for="type_person"><?php echo app_lang('individual'); ?></label>
                                    </div>
                                </div>

                                <div class="form-group company-name-section">
                                    <label for="company_name"><?php echo app_lang('company_name'); ?></label>
                                    <?php
                                    echo form_input(array(
                                        "id" => "company_name",
                                        "name" => "company_name",
                                        "class" => "form-control",
                                        "placeholder" => app_lang('company_name'),
                                        "data-rule-required" => true,
                                        "data-msg-required" => app_lang("field_required"),
                                    ));
                                    ?>
                                </div>

                                <div class="form-group">
                                    <label for="email"><?php echo app_lang('email'); ?></label>
                                    <?php
                                    echo form_input(array(
                                        "id" => "email",
                                        "name" => "email",
                                        "class" => "form-control",
                                        "data-rule-email" => true,
                                        "data-msg-email" => app_lang("enter_valid_email"),
                                        "data-rule-required" => true,
                                        "data-msg-required" => app_lang("field_required"),
                                        "placeholder" => app_lang('email'),
                                    ));
                                    ?>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 form-group">
                                        <label for="password"><?php echo app_lang('password'); ?></label>
                                        <?php
                                        echo form_password(array(
                                            "id" => "password",
                                            "name" => "password",
                                            "class" => "form-control",
                                            "data-rule-required" => true,
                                            "data-msg-required" => app_lang("field_required"),
                                            "data-rule-minlength" => 6,
                                            "data-msg-minlength" => app_lang("enter_minimum_6_characters"),
                                            "autocomplete" => "off",
                                            "style" => "z-index:auto;",
                                            "placeholder" => app_lang('password'),
                                        ));
                                        ?>
                                    </div>
                                    <div class="col-md-6 form-group">
                                        <label for="retype_password"><?php echo app_lang('retype_password'); ?></label>
                                        <?php
                                        echo form_password(array(
                                            "id" => "retype_password",
                                            "name" => "retype_password",
                                            "class" => "form-control",
                                            "autocomplete" => "off",
                                            "style" => "z-index:auto;",
                                            "data-rule-equalTo" => "#password",
                                            "data-msg-equalTo" => app_lang("enter_same_value"),
                                            "placeholder" => app_lang('retype_password'),
                                        ));
                                        ?>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>

                        <?php if ($note_enabled) { ?>
                        <div class="form-group">
                            <label for="order_note"><?php echo isset($login_user->id) ? app_lang('note') : app_lang("order") . " " . strtolower(app_lang('note')); ?></label>
                            <?php
                            echo form_textarea(array(
                                "id" => "order_note",
                                "name" => "order_note",
                                "class" => "form-control",
                                "placeholder" => isset($login_user->id) ? app_lang('note') : app_lang("order") . " " . strtolower(app_lang('note')),
                                "data-rich-text-editor" => true
                            ));
                            ?>
                        </div>
                        <?php } ?>

                        <?php
                        if (isset($custom_fields)) {
                            echo view("custom_fields/form/prepare_context_fields", array("custom_fields" => $custom_fields, "label_column" => "col-md-12", "field_column" => " col-md-12"));
                        }
                        ?>

                        <?php if (!isset($login_user->id)) { ?>
                            <?php if (get_setting("enable_gdpr") && get_setting("show_terms_and_conditions_in_client_signup_page") && get_setting("gdpr_terms_and_conditions_link")) { ?>
                                <div class="form-group">
                                    <label for="i_accept_the_terms_and_conditions">
                                        <?php
                                        echo form_checkbox("i_accept_the_terms_and_conditions", "1", false, "id='i_accept_the_terms_and_conditions' class='float-start form-check-input' data-rule-required='true' data-msg-required='" . app_lang("field_required") . "'");
                                        ?>
                                        <span class="ml10"><?php echo app_lang('i_accept_the_terms_and_conditions') . " " . anchor(get_setting("gdpr_terms_and_conditions_link"), app_lang("gdpr_terms_and_conditions") . ".", array("target" => "_blank")); ?> </span>
                                    </label>
                                </div>
                            <?php } ?>

                            <div class="form-group">
                                <?php echo view("signin/re_captcha"); ?>
                            </div>
                        <?php } ?>
                    </div>

                    <?php if ($note_enabled) { ?>
                    <!-- attachments: the upload button finds the preview inside the same .post-dropzone -->
                    <div id="order-dropzone" class="post-dropzone store-checkout-attachments">
                        <?php echo view("includes/dropzone_preview"); ?>
                        <?php if (isset($login_user->id) && $login_user->id) { ?>
                            <div class="store-checkout-card-footer clearfix">
                                <?php echo view("includes/upload_button"); ?>
                            </div>
                        <?php } ?>
                    </div>
                    <?php } ?>
                </div>
                <?php } ?>
            </div>

            <aside class="store-checkout-aside">
                <div class="card store-checkout-card store-checkout-summary">
                    <div class="store-checkout-card-header">
                        <h4><?php echo app_lang("order_summary"); ?></h4>
                    </div>
                    <div class="store-checkout-card-body">
                        <div id="order-total-section">
                            <?php echo view("orders/processing_order_total_section"); ?>
                        </div>

                        <input type="hidden" name="payment_method_id" id="checkout-payment-method-id" value="" />
                        <?php
                        foreach ($pay_methods as $index => $pay_method) {
                            $pay_btn_text = count($pay_methods) === 1 ? app_lang("confirm_and_pay") : sprintf(app_lang("confirm_and_pay_with"), get_array_value($pay_method, "title"));
                            echo "<button type='submit' data-payment-method-id='" . get_array_value($pay_method, "id") . "' class='btn btn-primary " . ($index ? "mt10" : "mt20") . " w-100 store-checkout-submit store-checkout-pay-btn spinning-btn'><span data-feather='lock' class='icon-16'></span> " . esc($pay_btn_text) . "</button>";
                        }
                        ?>
                        <?php if (!$is_payment_first_client) { ?>
                            <button type="submit" class="btn btn-primary mt20 w-100 store-checkout-submit"><span data-feather="check-circle" class="icon-16"></span> <?php echo $submit_btn_text; ?></button>
                        <?php } else if (!$pay_methods) { ?>
                            <div class="store-checkout-note"><i data-feather="alert-circle" class="icon-14"></i> <?php echo app_lang("no_online_payment_method_available"); ?></div>
                        <?php } ?>
                        <?php echo anchor(get_uri("store"), "<i data-feather='search' class='icon-16'></i> " . app_lang('find_more_items'), array("class" => "btn btn-default w-100 mt10 find-more-items-btn")); ?>
                    </div>
                </div>
            </aside>
        </div>

        <?php echo form_close(); ?>
    </div>

    <?php echo view("invoices/payments/redirect_to_gateway_script"); ?>

    <script type="text/javascript">
        $(document).ready(function() {

            //"Confirm and pay with X" posts the payment method, the other submit button doesn't
            $("#place-order-form .store-checkout-submit").on("click", function() {
                $("#checkout-payment-method-id").val($(this).attr("data-payment-method-id") || "");
                $("#place-order-form .store-checkout-submit").removeClass("clicked");
                $(this).addClass("clicked");
            });

            $("#place-order-form").appForm({
                isModal: false,
                onSubmit: function() {
                    appLoader.show();
                    $("#place-order-form").find('[type="submit"]').attr('disabled', 'disabled');
                    $("#place-order-form .store-checkout-pay-btn.clicked").addClass("spinning");
                },
                onError: function() {
                    appLoader.hide();
                    $("#place-order-form .store-checkout-pay-btn").removeClass("spinning");
                    $("#place-order-form").find('[type="submit"]').removeAttr('disabled');
                    return true;
                },
                onSuccess: function(result) {
                    if (redirectToPaymentGateway(result)) {
                        return; //keep the loader until the gateway page opens
                    }

                    appLoader.hide();

                    if (result.redirect_to) {
                        window.location = result.redirect_to;
                    } else {
                        $("#process-order-preview").html("");
                        appAlert.success(result.message, {
                            container: "#process-order-preview",
                            animate: false
                        });
                        $('.scrollable-page').scrollTop(0); //scroll to top
                    }
                }
            });

            <?php if (isset($clients_dropdown) && $clients_dropdown) { ?>
                $("#client_id").appDropdown({
                    list_data: <?php echo $clients_dropdown; ?>
                });
            <?php } ?>



            $("#order-item-table").appTable({
                source: '<?php echo_uri("store/item_list_data_of_login_user") ?>',
                order: [
                    [0, "asc"]
                ],
                hideTools: true,
                displayLength: 100,
                stateSave: false, //a saved state could show the hidden rate column again
                columns: [{
                        visible: false,
                        searchable: false
                    },
                    {
                        title: "<?php echo app_lang("item") ?> ",
                        sortable: false,
                        "class": "all"
                    },
                    {
                        title: "<?php echo app_lang("quantity") ?>",
                        "class": "text-right w15p",
                        sortable: false
                    },
                    {
                        //the unit price is shown under the item title
                        visible: false,
                        searchable: false
                    },
                    {
                        title: "<?php echo app_lang("total") ?>",
                        "class": "text-right w15p all",
                        sortable: false
                    },
                    {
                        title: '<i data-feather="menu" class="icon-16"></i>',
                        "class": "text-center option w100",
                        sortable: false
                    }
                ],

                onInitComplete: function() {
                    //apply sortable
                    $("#order-item-table").find("tbody").attr("id", "order-item-table-sortable");
                    var $selector = $("#order-item-table-sortable");

                    Sortable.create($selector[0], {
                        animation: 150,
                        handle: ".move-icon",
                        chosenClass: "sortable-chosen",
                        ghostClass: "sortable-ghost",
                        onUpdate: function(e) {
                            appLoader.show();
                            //prepare sort indexes 
                            var data = "";
                            $.each($selector.find(".item-row"), function(index, ele) {
                                if (data) {
                                    data += ",";
                                }

                                data += $(ele).attr("data-id") + "-" + index;
                            });

                            //update sort indexes
                            appAjaxRequest({
                                url: '<?php echo_uri("store/update_item_sort_values") ?>',
                                type: "POST",
                                data: {
                                    sort_values: data
                                },
                                success: function() {
                                    appLoader.hide();
                                }
                            });
                        }
                    });
                },

                onDeleteSuccess: function(result) {
                    $("#order-total-section").html(result.order_total_view);
                    feather.replace();
                },
                onUndoSuccess: function(result) {
                    $("#order-total-section").html(result.order_total_view);
                    feather.replace();
                }
            });

            $("#company_id").select2({
                data: <?php echo json_encode($companies_dropdown); ?>
            });

            $('.account-type').click(function() {
                var inputValue = $(this).attr("value");
                if (inputValue === "person") {
                    $(".company-name-section").addClass("hide");
                } else {
                    $(".company-name-section").removeClass("hide");
                }
            });
        });
    </script>

</div>