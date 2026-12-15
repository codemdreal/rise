<?php
$login_user_id = isset($login_user->id) ? $login_user->id : null;

if ($login_user_id) {
    $pusher_enabled = \App\Libraries\Live_events::is_pusher_active(); //beams only with pusher as the push service
    $pusher_beams_instance_id = get_setting("pusher_beams_instance_id");
    $disable_push_notification = get_setting("user_" . $login_user_id . "_disable_push_notification");
    $pusher_beams_started = get_cookie("pusher_beams_user_started_" . $login_user_id); //set by js after the device is registered
    $web_notification_enabled = isset($login_user->enable_web_notification) ? $login_user->enable_web_notification : false;

    $pusher_beams_enabled = false;
    $lets_start_pusher_beams = false;
    $lets_stop_pusher_beams = false;

    if ($pusher_enabled && $pusher_beams_instance_id) {
        $pusher_beams_enabled = true;
    }

    if ($pusher_beams_enabled && $web_notification_enabled && !$pusher_beams_started && !$disable_push_notification) {
        $lets_start_pusher_beams = true;
    } else if ($pusher_beams_enabled && $pusher_beams_started && $disable_push_notification) {
        $lets_stop_pusher_beams = true;
    }

    if ($lets_start_pusher_beams || $lets_stop_pusher_beams) {
        load_js(array(
            "assets/js/push_notification/pusher/pusher.beams.min.js" //it's only needed for register push notification
        ));
    }
?>
    <script type='text/javascript'>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', function() {
                //service worker for app
                navigator.serviceWorker.register("<?php echo get_uri('pwa/service_worker'); ?>", {
                    scope: '/'
                }).then(registration => {

                    //built-in web push (subscribes when the notifications are allowed; needs the active worker)
                    navigator.serviceWorker.ready.then(readyRegistration => WebPushHelper.init(readyRegistration));

                    <?php if ($lets_start_pusher_beams || $lets_stop_pusher_beams) { ?>

                        var beamsClient = new PusherPushNotifications.Client({
                            instanceId: <?php echo json_encode((string) $pusher_beams_instance_id); ?>,
                            serviceWorkerRegistration: registration
                        });

                        <?php if ($lets_start_pusher_beams) { ?>
                            //authenticated users: only this user's devices get the user's notifications (token from notifications/beams_auth)
                            var beamsUserId = "user_<?php echo (int) $login_user_id; ?>";
                            beamsClient.start()
                                .then(() => beamsClient.getUserId())
                                .then(userId => (userId && userId !== beamsUserId) ? beamsClient.stop().then(() => beamsClient.start()) : null) //another user signed in on this browser before
                                .then(() => beamsClient.clearDeviceInterests()) //old public interests
                                .then(() => beamsClient.getUserId())
                                .then(userId => userId === beamsUserId ? null : beamsClient.setUserId(beamsUserId, new PusherPushNotifications.TokenProvider({url: AppHelper.settings.beamsAuthUrl})))
                                .then(() => {
                                    setCookie("pusher_beams_user_started_" + AppHelper.userId, "1", 1 / 24); //check again after an hour
                                    console.log("Pusher Beams started successfully!");
                                })
                                .catch(error => {
                                    console.log("Pusher Beams start failed: " + error);
                                });
                        <?php } ?>

                        <?php if ($lets_stop_pusher_beams) { ?>
                            beamsClient.stop()
                                .then(() => {
                                    setCookie("pusher_beams_user_started_" + AppHelper.userId, "", -1);
                                    console.log("Pusher Beams stopped successfully!");
                                })
                                .catch(error => {
                                    console.log("Pusher Beams stop failed: " + error);
                                });
                        <?php } ?>

                    <?php } ?>

                }).catch(error => {
                    console.log("Service Worker registration failed: " + error);
                });

                navigator.serviceWorker.addEventListener('message', function(event) {
                    if (!event.data) {
                        return;
                    }

                    if (event.data.type === 'NOTIFICATION_CLICKED') {
                        var data = event.data.data || {};
                        var clickedData = data.rise ? data.rise : ((data.pusher && data.pusher.customerPayload && data.pusher.customerPayload.data) ? data.pusher.customerPayload.data : null);
                        if (clickedData) {
                            NotificationHelper.handleNotificationClick(clickedData);
                        }
                    } else if (event.data.type === 'RISE_PUSH') {
                        NotificationHelper.handleWebPushMessage(event.data.data, event.data.shown);
                    }
                });
            });

        }
    </script>
<?php
}
?>