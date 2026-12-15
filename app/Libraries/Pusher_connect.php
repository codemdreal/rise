<?php

namespace App\Libraries;

/*
 * Pusher Channels (realtime events) and Pusher Beams (browser/device push notifications).
 *
 * Every channel is private ("private-..."), so the browser has to be authorized by Notifications::pusher_auth
 * before it can subscribe: nobody can listen to another user's events with the public app key.
 * Beams uses authenticated users ("user_<id>", token from Notifications::beams_auth) instead of public interests.
 */

class Pusher_connect {

    const CHANNELS_PER_REQUEST = 100; //pusher limit
    const BEAMS_USERS_PER_REQUEST = 1000; //beams limit

    private $channel_instance = null;

    public function __construct() {
        $this->_init_channel_instance();
    }

    public function is_channel_ready() {
        return $this->channel_instance ? true : false;
    }

    //chat via pusher = realtime chat events instead of polling
    static function is_chat_enabled() {
        return get_setting("enable_chat_via_pusher") && Live_events::is_pusher_active() ? true : false;
    }

    static function get_user_channel($user_id) {
        return "private-user_" . $user_id . "_channel";
    }

    static function get_typing_channel($user_id, $message_id) {
        return "private-user_" . $user_id . "_message_id_" . $message_id . "_channel";
    }

    //the user's own channels only: user channel + typing channels of the user's conversations ($can_access_message($message_id))
    static function can_access_channel($channel, $user_id, $can_access_message) {
        if ($channel === self::get_user_channel($user_id)) {
            return true;
        }

        if (preg_match('/^private-user_' . preg_quote((string) $user_id, '/') . '_message_id_(\d+)_channel$/', $channel, $matches)) {
            return $can_access_message($matches[1]) ? true : false;
        }

        return false;
    }

    //signature for the browser (pusher-js private channel authorization)
    public function authorize_channel($channel, $socket_id) {
        if (!$this->channel_instance) {
            return false;
        }

        try {
            return $this->channel_instance->authorizeChannel($channel, $socket_id);
        } catch (\Exception $ex) {
            return false; //invalid channel/socket id
        }
    }

    //$channels = channel name or array of channel names
    public function trigger_channel_event($channels, $event, $data) {
        if (!$this->channel_instance) {
            return false;
        }

        $channels = array_values(array_unique(is_array($channels) ? $channels : array($channels)));
        if (!count($channels)) {
            return false;
        }

        try {
            foreach (array_chunk($channels, self::CHANNELS_PER_REQUEST) as $channels_chunk) {
                $this->channel_instance->trigger($channels_chunk, $event, $data);
            }
            return true;
        } catch (\Exception $ex) {
            //wrong credentials or pusher is unreachable; never break the action which sends the event
            log_message('error', '[Pusher] ' . $ex->getMessage());
            return false;
        }
    }

    private function _get_beams_instance_id() {
        $instance_id = get_setting("pusher_beams_instance_id");
        return preg_match('/^[a-zA-Z0-9-]+$/', (string) $instance_id) ? $instance_id : "";
    }

    static function get_beams_user_id($user_id) {
        return "user_" . $user_id;
    }

    //token for Beams authenticated users (JWT HS256 signed with the primary key)
    public function get_beams_token($user_id) {
        $instance_id = $this->_get_beams_instance_id();
        $primary_key = get_setting("pusher_beams_primary_key");
        if (!$instance_id || !$primary_key) {
            return false;
        }

        $encode = function ($value) {
            return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        };

        $header = $encode(json_encode(array("alg" => "HS256", "typ" => "JWT")));
        $payload = $encode(json_encode(array(
            "sub" => self::get_beams_user_id($user_id),
            "exp" => time() + 24 * 60 * 60,
            "iss" => "https://" . $instance_id . ".pushnotifications.pusher.com"
        )));

        return $header . "." . $payload . "." . $encode(hash_hmac("sha256", $header . "." . $payload, $primary_key, true));
    }

    //$user_ids = array of user ids
    public function trigger_beams_event($user_ids, $notification_data) {
        $instance_id = $this->_get_beams_instance_id();
        $primary_key = get_setting("pusher_beams_primary_key");
        if (!$instance_id || !$primary_key || !$user_ids) {
            return false;
        }

        $url = "https://" . $instance_id . ".pushnotifications.pusher.com/publish_api/v1/instances/" . $instance_id . "/publishes/users";

        $headers = [
            "Content-Type: application/json",
            "Authorization: Bearer " . $primary_key
        ];

        $notification_title = get_array_value($notification_data, "title");
        $notification_message = get_array_value($notification_data, "message");
        $notification_icon = get_array_value($notification_data, "icon");

        $notification_id = get_array_value($notification_data, "notification_id");
        $url_attributes = get_array_value($notification_data, "url_attributes");

        $data = [
            "web" => [
                "notification" => [
                    "title" => $notification_title,
                    "body" => $notification_message,
                    "icon" => $notification_icon,
                    "hide_notification_if_site_has_focus" => true
                ],
                "data" => [
                    "notification_id" => $notification_id,
                    "url_attributes" => $url_attributes
                ]
            ],
            "fcm" => [
                "notification" => [
                    "title" => $notification_title,
                    "body"  => $notification_message,
                    "icon"  => $notification_icon,
                ],
                "data" => [
                    "notification_id" => $notification_id,
                    "url_attributes"  => $url_attributes
                ]
            ],
            "apns" => [
                "aps" => [
                    "alert" => [
                        "title" => $notification_title,
                        "body"  => $notification_message,
                    ],
                    "sound" => "default"
                ],
                "data" => [
                    "notification_id" => $notification_id,
                    "url_attributes"  => $url_attributes
                ]
            ]
        ];

        $beams_user_ids = array();
        foreach (array_unique($user_ids) as $user_id) {
            $beams_user_ids[] = self::get_beams_user_id($user_id);
        }

        $success = true;
        foreach (array_chunk($beams_user_ids, self::BEAMS_USERS_PER_REQUEST) as $users_chunk) {
            $data["users"] = $users_chunk;

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
            curl_setopt($ch, CURLOPT_TIMEOUT, 10);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if (curl_errno($ch)) {
                log_message('error', '[Pusher Beams] ' . curl_error($ch));
                $success = false;
            } else if ($http_code < 200 || $http_code >= 300) {
                log_message('error', '[Pusher Beams] HTTP ' . $http_code . ': ' . mb_substr((string) $response, 0, 500));
                $success = false;
            }
        }

        return $success;
    }

    private function _init_channel_instance() {
        if ($this->channel_instance) {
            return $this->channel_instance;
        }

        $pusher_app_id = get_setting("pusher_app_id");
        $pusher_key = get_setting("pusher_key");
        $pusher_secret = get_setting("pusher_secret");
        $pusher_cluster = get_setting("pusher_cluster");

        if ($pusher_app_id && $pusher_key && $pusher_secret && $pusher_cluster) {
            require_once(APPPATH . "ThirdParty/Pusher/vendor/autoload.php");

            $pusher = new \Pusher\Pusher(
                $pusher_key,
                $pusher_secret,
                $pusher_app_id,
                array(
                    'cluster' => $pusher_cluster,
                    'useTLS' => true,
                    'timeout' => 10
                )
            );
            $this->channel_instance = $pusher;
            return $pusher;
        }
    }
}
