<?php
//notification fields of the my preferences page (team members and client contacts)
$user_id = $login_user->id;
$notification_sound_volume = (int) get_setting('user_' . $user_id . '_notification_sound_volume');
?>
<div class="form-group">
    <div class="row">
        <label for="notification_sound_volume" class=" col-md-2"><?php echo app_lang('notification_sound_volume'); ?></label>
        <div class=" col-md-10">
            <div class="volume-control" id="notification-sound-volume-control">
                <button type="button" class="volume-control-icon" id="notification-sound-preview" title="<?php echo app_lang('notification_sound_volume'); ?>">
                    <i data-feather="volume-x" class="icon-16 volume-icon-off"></i>
                    <i data-feather="volume-1" class="icon-16 volume-icon-low"></i>
                    <i data-feather="volume-2" class="icon-16 volume-icon-high"></i>
                </button>
                <input type="range" name="notification_sound_volume" id="notification_sound_volume" class="volume-range" min="0" max="9" step="1" value="<?php echo $notification_sound_volume; ?>" />
                <span class="volume-control-value" id="notification-sound-volume-value"><?php echo $notification_sound_volume; ?></span>
            </div>
        </div>
    </div>
</div>

<div class="form-group form-switch">
    <div class="row">
        <label for="enable_web_notification" class=" col-md-2 col-xs-8 col-sm-4"><?php echo app_lang('enable_web_notification'); ?></label>
        <div class=" col-md-10 col-xs-4 col-sm-8">
            <?php
            echo form_checkbox("enable_web_notification", "1", $user_info->enable_web_notification ? true : false, "id='enable_web_notification' class='form-check-input'");
            ?>
        </div>
    </div>
</div>

<div class="form-group form-switch <?php echo \App\Libraries\Live_events::is_push_available() && $user_info->enable_web_notification ? '' : 'hide'; ?>" id="disable-push-notification-area">
    <div class="row">
        <label for="disable_push_notification" class="col-md-2 col-xs-8 col-sm-4"><?php echo app_lang('disable_push_notification'); ?></label>
        <div class="col-md-10 col-xs-4 col-sm-8">
            <?php
            echo form_checkbox("disable_push_notification", "1", get_setting('user_' . $user_id . '_disable_push_notification') ? true : false, "id='disable_push_notification' class='form-check-input'");
            ?>
        </div>
    </div>
</div>

<div class="form-group form-switch">
    <div class="row">
        <label for="enable_email_notification" class=" col-md-2 col-xs-8 col-sm-4"><?php echo app_lang('enable_email_notification'); ?></label>
        <div class=" col-md-10 col-xs-4 col-sm-8">
            <?php
            echo form_checkbox("enable_email_notification", "1", $user_info->enable_email_notification ? true : false, "id='enable_email_notification' class='form-check-input'");
            ?>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function () {
        var $volumeControl = $("#notification-sound-volume-control"),
                $volume = $("#notification_sound_volume"),
                previewPlayer = null;

        function updateVolumeControl() {
            var value = parseInt($volume.val(), 10) || 0,
                    level = value === 0 ? "off" : (value < 5 ? "low" : "high");

            $volumeControl.attr("data-level", level);
            $volumeControl.css("--volume-fill", (value / 9 * 100) + "%");
            $("#notification-sound-volume-value").text(value);
        }

        function playPreview() {
            var value = parseInt($volume.val(), 10) || 0;
            if (!value || !AppHelper.notificationSoundSrc) {
                return;
            }

            if (!previewPlayer) {
                previewPlayer = new Audio(AppHelper.notificationSoundSrc);
            }

            previewPlayer.pause();
            previewPlayer.currentTime = 0;
            previewPlayer.volume = Number("0." + value);
            previewPlayer.play().catch(function () {});
        }

        updateVolumeControl();
        $volume.on("input", updateVolumeControl);
        $volume.on("change", playPreview);
        $("#notification-sound-preview").on("click", playPreview);

        $("#enable_web_notification").on("change", function () {
            if ($(this).is(":checked")) {
<?php if (\App\Libraries\Live_events::is_push_available()) { ?>
                    $("#disable-push-notification-area").removeClass("hide");
<?php } ?>
            } else {
                $("#disable-push-notification-area").addClass("hide");
            }
        });
    });
</script>
