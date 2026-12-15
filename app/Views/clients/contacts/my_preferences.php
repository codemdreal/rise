<div class="tab-content">
    <?php
    $user_id = $login_user->id;
    echo form_open(get_uri("clients/save_my_preferences"), array("id" => "my-preferences-form", "class" => "general-form dashed-row white", "role" => "form"));
    ?>
    <div class="card border-top-0 rounded-top-0">
        <div class=" card-header">
            <h4> <?php echo app_lang('my_preferences'); ?></h4>
        </div>
        <div class="card-body">

            <?php echo view("users/notification_preferences", array("login_user" => $login_user, "user_info" => $user_info)); ?>

            <?php if (count($language_dropdown) && !get_setting("disable_language_selector_for_clients")) { ?>
                <div class="form-group">
                    <div class="row">
                        <label for="personal_language" class=" col-md-2"><?php echo app_lang('language'); ?></label>
                        <div class="col-md-10">
                            <?php
                            echo form_dropdown(
                                "personal_language",
                                $language_dropdown,
                                $login_user->language ? $login_user->language : get_setting("language"),
                                "class='select2 mini'"
                            );
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php if (!get_setting("disable_topbar_menu_customization")) { ?>
                <div class="form-group">
                    <div class="row">
                        <label for="hidden_topbar_menus" class=" col-md-2"><?php echo app_lang('hide_menus_from_topbar'); ?></label>
                        <div class=" col-md-10">
                            <?php
                            echo form_input(array(
                                "id" => "hidden_topbar_menus",
                                "name" => "hidden_topbar_menus",
                                "value" => get_setting('user_' . $user_id . '_hidden_topbar_menus'),
                                "class" => "form-control",
                                "placeholder" => app_lang('hidden_topbar_menus')
                            ));
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <div class="form-group form-switch">
                <div class="row">
                    <label for="disable_keyboard_shortcuts" class=" col-md-2 col-xs-8 col-sm-4"><?php echo app_lang('disable_keyboard_shortcuts'); ?></label>
                    <div class=" col-md-10 col-xs-4 col-sm-8 d-flex align-items-center">
                        <?php
                        echo form_checkbox("disable_keyboard_shortcuts", "1", get_setting('user_' . $user_id . '_disable_keyboard_shortcuts') ? true : false, "id='disable_keyboard_shortcuts' class='form-check-input'");

                        echo modal_anchor(get_uri("clients/keyboard_shortcut_modal_form"), "<i data-feather='info' class='icon-16'></i>", array("class" => "btn btn-default keyboard-shortcut-info-icon ms-3", "title" => app_lang('keyboard_shortcuts_info'), "data-post-user_id" => $login_user->id));
                        ?>
                    </div>
                </div>
            </div>

            <?php
            $client_can_create_reminders = get_setting("client_can_create_reminders");
            if ($client_can_create_reminders == "1") {
            ?>
                <div class="form-group">
                    <div class="row">
                        <label for="reminder_snooze_length" class=" col-md-2"><?php echo app_lang('snooze_length'); ?></label>
                        <div class=" col-md-10">
                            <?php
                            echo form_dropdown(
                                "reminder_snooze_length",
                                array(
                                    "5" => "5 " . app_lang("minutes"),
                                    "10" => "10 " . app_lang("minutes"),
                                    "15" => "15 " . app_lang("minutes"),
                                    "20" => "20 " . app_lang("minutes"),
                                    "30" => "30 " . app_lang("minutes"),
                                ),
                                get_setting('user_' . $user_id . '_reminder_snooze_length'),
                                "class='select2 mini'"
                            );
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php if ($can_access_events) { ?>
                <div class="form-group">
                    <div class="row">
                        <label for="send_early_reminder_of_events_before" class=" col-md-2"><?php echo app_lang('send_early_reminder_of_events_before'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('send_early_reminder_of_events_before_help_message'); ?>"><i data-feather='help-circle' class="icon-16"></i></span></label>
                        <div class=" col-md-10">
                            <?php
                            echo form_dropdown(
                                "send_early_reminder_of_events_before",
                                get_early_reminder_options_dropdown(),
                                isset($reminder_info_of_event->reminder1) ? $reminder_info_of_event->reminder1 : "",
                                "class='select2 mini'"
                            );
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php if (can_access_reminders_module()) { ?>
                <div class="form-group">
                    <div class="row">
                        <label for="send_early_reminder_of_reminders_before" class=" col-md-2"><?php echo app_lang('send_early_reminder_of_reminders_before'); ?> <span class="help" data-bs-toggle="tooltip" title="<?php echo app_lang('send_early_reminder_of_reminders_before_help_message'); ?>"><i data-feather='help-circle' class="icon-16"></i></span></label>
                        <div class=" col-md-10">
                            <?php
                            echo form_dropdown(
                                "send_early_reminder_of_reminders_before",
                                get_early_reminder_options_dropdown(),
                                isset($reminder_info_of_reminder->reminder1) ? $reminder_info_of_reminder->reminder1 : "",
                                "class='select2 mini'"
                            );
                            ?>
                        </div>
                    </div>
                </div>
            <?php } ?>

            <?php app_hooks()->do_action('app_hook_clients_my_preferences_extension'); ?>

        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-primary"><span data-feather="check-circle" class="icon-16"></span> <?php echo app_lang('save'); ?></button>
        </div>
    </div>
    <?php echo form_close(); ?>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        $("#my-preferences-form").appForm({
            isModal: false,
            onSuccess: function(result) {
                appAlert.success(result.message, {
                    duration: 10000
                });
            }
        });

        $("#my-preferences-form .select2").select2();

        $("#hidden_topbar_menus").select2({
            multiple: true,
            data: <?php echo ($hidden_topbar_menus_dropdown); ?>
        });

        $('[data-bs-toggle="tooltip"]').tooltip();
    });
</script>