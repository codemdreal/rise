<?php

namespace App\Libraries;


/*
 * Live updates for open pages, without any 3rd party service.
 *
 * Live_events::send($user_ids, $event, $data) saves one short lived row per user in `live_events`.
 * The browser polls them with one light request (Live_updates::check, one tab per browser, adaptive interval)
 * and Web Push (Libraries/Web_push.php) wakes the pages right away when a notification is sent.
 * When Pusher is the push service, the same event is also sent to the user's private Pusher channel.
 *
 * Send ids (not content) whenever possible: the pages load the content through their normal access-checked endpoints.
 */

class Live_events {

    const NOTIFICATION = "notification";
    const CHAT = "chat";
    const AI_CHAT = "ai_chat";
    const TICKET = "ticket";

    const MAX_DATA_LENGTH = 4000;

    public static $last_pusher_result = false; //result of the last send to pusher (settings test button)
    const KEEP_MINUTES = 60;

    //event => pusher event name (other events: "rise-<event>-event")
    const PUSHER_EVENTS = array(
        self::NOTIFICATION => "rise-pusher-event",
        self::CHAT => "rise-chat-event",
        self::AI_CHAT => "rise-ai-chat-event",
        self::TICKET => "rise-ticket-event"
    );

    //web_push (default, built-in) or pusher (when it's enabled on Settings > Integration > Pusher)
    static function get_push_service() {
        return self::is_pusher_active() ? "pusher" : "web_push";
    }

    //setting enable_push_notification = "Enable Pusher" (name kept for old installs)
    static function is_pusher_active() {
        return get_setting("enable_push_notification") && get_setting("pusher_app_id") && get_setting("pusher_key") && get_setting("pusher_secret") && get_setting("pusher_cluster") ? true : false;
    }

    //push notifications to the browsers/devices are possible (user preference "Disable push notification")
    static function is_push_available() {
        return self::is_pusher_active() || Web_push::is_enabled();
    }

    static function is_valid_event_name($event) {
        return is_string($event) && preg_match('/^[a-z][a-z0-9_]{0,49}$/', $event);
    }

    //$user_ids = array or csv of user ids, $data = small array (ids)
    static function send($user_ids, $event, $data = array(), $exclude_user_id = 0) {
        if (!self::is_valid_event_name($event)) {
            log_message('error', '[Live events] Invalid event name.');
            return false;
        }

        if (!is_array($user_ids)) {
            $user_ids = explode(",", (string) $user_ids);
        }

        $exclude_user_id = (int) $exclude_user_id;
        $valid_user_ids = array();
        foreach ($user_ids as $user_id) {
            $user_id = (int) $user_id;
            if ($user_id > 0 && $user_id !== $exclude_user_id) {
                $valid_user_ids[$user_id] = $user_id;
            }
        }

        if (!$valid_user_ids) {
            return false;
        }

        $json = json_encode($data ? $data : new \stdClass());
        if ($json === false || strlen($json) > self::MAX_DATA_LENGTH) {
            log_message('error', '[Live events] The data of the event ' . $event . ' is too large.');
            return false;
        }

        $saved = false;
        try {
            $rows = array();
            foreach ($valid_user_ids as $user_id) {
                $rows[] = array("user_id" => $user_id, "event" => $event, "data" => $json);
            }

            $live_events_model = model("App\Models\Live_events_model");
            $saved = $live_events_model->insert_events($rows);

            //works without the cron job; the rows are needed only for a few minutes
            if (mt_rand(1, 50) === 1) {
                $live_events_model->delete_old_events(self::KEEP_MINUTES);
            }
        } catch (\Throwable $ex) {
            //never break the action which sends the event
            log_message('error', '[Live events] ' . $ex->getMessage());
        }

        self::$last_pusher_result = self::_send_to_pusher(array_values($valid_user_ids), $event, $data);

        //plugins can pass the event to their own realtime service
        try {
            app_hooks()->do_action('app_hook_live_event_sent', array(
                "user_ids" => array_values($valid_user_ids),
                "event" => $event,
                "data" => $data
            ));
        } catch (\Throwable $ex) {
            log_message('error', '[Live events] ' . $ex->getMessage());
        }

        return $saved;
    }

    private static function _send_to_pusher($user_ids, $event, $data) {
        if (!self::is_pusher_active()) {
            return false;
        }

        //chat events go to pusher only with "chat via pusher" (else the poller loads them)
        if (($event === self::CHAT || $event === self::AI_CHAT) && !Pusher_connect::is_chat_enabled()) {
            return false;
        }

        try {
            $pusher_connect = new Pusher_connect();
            if (!$pusher_connect->is_channel_ready()) {
                return false;
            }

            $channels = array();
            foreach ($user_ids as $user_id) {
                $channels[] = Pusher_connect::get_user_channel($user_id);
            }

            $pusher_event = get_array_value(self::PUSHER_EVENTS, $event);
            if (!$pusher_event) {
                $pusher_event = "rise-" . $event . "-event";
            }

            return $pusher_connect->trigger_channel_event($channels, $pusher_event, $data);
        } catch (\Throwable $ex) {
            log_message('error', '[Live events] ' . $ex->getMessage());
            return false;
        }
    }
}
