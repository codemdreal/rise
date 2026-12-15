<?php echo form_open(get_uri("settings/save_ticket_settings"), array("id" => "ticket-settings-form", "class" => "general-form dashed-row", "role" => "form")); ?>
<div class="mb0">

    <div class="card-body">
        <div class="form-group form-switch">
            <div class="row">
                <label for="show_recent_ticket_comments_at_the_top" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('show_most_recent_ticket_comments_at_the_top'); ?></label>
                <div class="col-md-4 col-sm-4 col-xs-12">
                    <?php
                    echo form_checkbox("show_recent_ticket_comments_at_the_top", "1", get_setting("show_recent_ticket_comments_at_the_top") ? true : false, "id='show_recent_ticket_comments_at_the_top' class='form-check-input ml15'");
                    ?>
                </div>
            </div>
        </div>
        <div class="form-group">
            <div class="row">
                <label for="ticket_comments_default_view" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('expanded_messages'); ?></label>
                <div class="col-md-4 col-sm-4 col-xs-12">
                    <?php
                    echo form_dropdown("ticket_comments_default_view", array(
                        "" => app_lang("all"),
                        "last_message" => app_lang("last_message"),
                        "last_received_messages" => app_lang("last_received_messages")
                    ), get_setting("ticket_comments_default_view"), "class='select2' id='ticket_comments_default_view'");
                    ?>
                </div>
            </div>
        </div>
        <div class="form-group form-switch">
            <div class="row">
                <label for="project_reference_in_tickets" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('project_reference_in_tickets'); ?></label>
                <div class="col-md-4 col-sm-4 col-xs-12">
                    <?php
                    echo form_checkbox("project_reference_in_tickets", "1", get_setting("project_reference_in_tickets") ? true : false, "id='project_reference_in_tickets' class='form-check-input ml15'");
                    ?>
                </div>
            </div>
        </div>
        <div class="form-group">
            <div class="row">
                <label for="ticket_prefix" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('ticket_prefix'); ?></label>
                <div class="col-md-4 col-sm-4 col-xs-12">
                    <?php
                    echo form_input(array(
                        "id" => "ticket_prefix",
                        "name" => "ticket_prefix",
                        "value" => get_setting("ticket_prefix"),
                        "class" => "form-control",
                        "placeholder" => app_lang('ticket_prefix')
                    ));
                    ?>
                </div>
            </div>
        </div>
        <div class="form-group">
            <div class="row">
                <label for="auto_close_ticket_after" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('auto_close_ticket_after'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('cron_job_required'); ?>"><i data-feather='help-circle' class="icon-16"></i></span></label>
                <div class="col-md-4 col-sm-4 col-xs-12">

                    <?php
                    echo form_input(array(
                        "id" => "auto_close_ticket_after",
                        "name" => "auto_close_ticket_after",
                        "type" => "number",
                        "value" => get_setting("auto_close_ticket_after"),
                        "class" => "form-control mini float-start",
                        "min" => 0
                    ));
                    ?>
                    <label class="mt5 ml10 float-start"><?php echo app_lang('days'); ?></label>
                </div>
            </div>
        </div>
        <div class="form-group form-switch">
            <div class="row">
                <label for="auto_reply_to_tickets" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('auto_reply_to_tickets'); ?></label>
                <div class="col-md-4 col-sm-4 col-xs-12">
                    <?php
                    echo form_checkbox("auto_reply_to_tickets", "1", get_setting("auto_reply_to_tickets") ? true : false, "id='auto_reply_to_tickets' class='form-check-input ml15'");
                    ?>
                </div>
                <div class="ms-auto col-md-8 mt15 <?php echo get_setting('auto_reply_to_tickets') ? "" : "hide"; ?>" id="auto_reply_to_tickets_message">
                    <?php
                    echo form_textarea(array(
                        "id" => "auto_reply_to_tickets_message",
                        "name" => "auto_reply_to_tickets_message",
                        "value" => get_setting("auto_reply_to_tickets_message"),
                        "class" => "form-control",
                        "placeholder" => app_lang('write_a_comment'),
                        "data-rich-text-editor" => true,
                        "data-rule-required" => true,
                        "data-msg-required" => app_lang("field_required"),
                    ));
                    ?>
                </div>
            </div>
        </div>
        <div class="form-group form-switch">
            <div class="row">
                <label for="enable_embedded_form_to_get_tickets" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('enable_embedded_form_to_get_tickets'); ?></label>
                <div class="col-md-4 col-sm-4 col-xs-12">
                    <?php
                    echo form_checkbox("enable_embedded_form_to_get_tickets", "1", get_setting("enable_embedded_form_to_get_tickets") ? true : false, "id='enable_embedded_form_to_get_tickets' class='form-check-input ml15'");
                    ?>
                    <span class="ml10 <?php echo get_setting('enable_embedded_form_to_get_tickets') ? "" : "hide"; ?>" id="external_form_embedded_url">
                        <?php echo modal_anchor(get_uri("external_tickets/embedded_code_modal_form"), "<i data-feather='code' class='icon-16'></i>", array("title" => app_lang('embed'), "class" => "edit external-tickets-embedded-code")) ?>
                    </span>
                </div>
            </div>
        </div>

        <div id="ticket-embedded-form-options" class="<?php echo get_setting('enable_embedded_form_to_get_tickets') ? "" : "hide"; ?>">
            <div class="form-group">
                <div class="row">
                    <label for="hidden_fields_on_ticket_embedded_form" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('hide_fields_on_ticket_embedded_form'); ?></label>
                    <div class="col-md-8 col-sm-8 col-xs-12">
                        <?php
                        echo form_input(array(
                            "id" => "hidden_fields_on_ticket_embedded_form",
                            "name" => "hidden_fields_on_ticket_embedded_form",
                            "value" => implode(",", get_ticket_embedded_form_hidden_fields()),
                            "class" => "form-control",
                            "placeholder" => app_lang('hide_fields_on_ticket_embedded_form')
                        ));
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="ticket_type_of_ticket_embedded_form" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('default_ticket_type'); ?></label>
                    <div class="col-md-8 col-sm-8 col-xs-12">
                        <?php
                        echo form_dropdown("ticket_type_of_ticket_embedded_form", $ticket_types_dropdown, get_setting("ticket_type_of_ticket_embedded_form"), "class='select2' id='ticket_type_of_ticket_embedded_form'");
                        ?>
                    </div>
                </div>
            </div>

            <div class="form-group">
                <div class="row">
                    <label for="success_message_of_ticket_embedded_form" class="col-md-4 col-sm-4 col-xs-12"><?php echo app_lang('success_message'); ?></label>
                    <div class="col-md-8 col-sm-8 col-xs-12">
                        <?php
                        echo form_textarea(array(
                            "id" => "success_message_of_ticket_embedded_form",
                            "name" => "success_message_of_ticket_embedded_form",
                            "value" => get_setting("success_message_of_ticket_embedded_form"),
                            "class" => "form-control",
                            "placeholder" => app_lang('ticket_submission_message')
                        ));
                        ?>
                        <div class="text-off mt10"><i data-feather="info" class="icon-16"></i> <?php echo app_lang('ticket_form_shortcode_help_message'); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="form-group form-switch">
            <div class="row">
                <label for="ask_for_confirmation_before_ticket_reply" class="col-md-4"><?php echo app_lang('ask_for_confirmation_before_ticket_reply'); ?></label>
                <div class="col-md-8">
                    <?php
                    echo form_checkbox("ask_for_confirmation_before_ticket_reply", "1", get_setting("ask_for_confirmation_before_ticket_reply") ? true : false, "id='ask_for_confirmation_before_ticket_reply' class='form-check-input ml15'");
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group form-switch">
            <div class="row">
                <label for="enable_ticket_live_updates_via_pusher" class="col-md-4"><?php echo app_lang('enable_ticket_live_updates_via_pusher'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('enable_ticket_live_updates_via_pusher_help_message'); ?>"><i data-feather="help-circle" class="icon-16"></i></span></label>
                <div class="col-md-8">
                    <?php
                    echo form_checkbox("enable_ticket_live_updates_via_pusher", "1", get_setting("enable_ticket_live_updates_via_pusher") ? true : false, "id='enable_ticket_live_updates_via_pusher' class='form-check-input ml15'");
                    ?>
                </div>
            </div>
        </div>

        <div class="form-group form-switch">
            <div class="row">
                <label for="allow_code_files_in_tickets" class="col-md-4"><?php echo app_lang('allow_code_files_in_tickets'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('allow_code_files_in_tickets_help_message'); ?>"><i data-feather="help-circle" class="icon-16"></i></span></label>
                <div class="col-md-8">
                    <?php
                    echo form_checkbox("allow_code_files_in_tickets", "1", get_setting("allow_code_files_in_tickets") ? true : false, "id='allow_code_files_in_tickets' class='form-check-input ml15'");
                    ?>
                </div>
            </div>
        </div>

    </div>

    <div class="card-footer">
        <button type="submit" class="btn btn-primary"><span data-feather='check-circle' class="icon-16"></span> <?php echo app_lang('save'); ?></button>
    </div>

</div>
<?php echo form_close(); ?>

<script type="text/javascript">
    $(document).ready(function() {
        $("#ticket-settings-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });
            }
        });

        //show/hide auto reply to new tickets message area
        $("#auto_reply_to_tickets").click(function() {
            if ($(this).is(":checked")) {
                $("#auto_reply_to_tickets_message").removeClass("hide");
            } else {
                $("#auto_reply_to_tickets_message").addClass("hide");
            }
        });

        //show/hide external tickets area
        $("#enable_embedded_form_to_get_tickets").click(function() {
            if ($(this).is(":checked")) {
                $("#external_form_embedded_url").removeClass("hide");
                $("#ticket-embedded-form-options").removeClass("hide");
            } else {
                $("#external_form_embedded_url").addClass("hide");
                $("#ticket-embedded-form-options").addClass("hide");
            }
        });

        $("#hidden_fields_on_ticket_embedded_form").select2({
            multiple: true,
            data: <?php echo $ticket_embedded_form_hidden_fields_dropdown; ?>
        });

        $("#ticket_type_of_ticket_embedded_form").select2();
        $("#ticket_comments_default_view").select2();

        $('[data-bs-toggle="tooltip"]').tooltip();

    });
</script>