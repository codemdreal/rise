<?php

namespace App\Controllers;

use App\Libraries\Live_events;
use App\Libraries\Web_push;

/*
 * Live updates without a 3rd party service (see Libraries/Live_events.php, Libraries/Web_push.php).
 *
 * check(): the only polling request of the app. One tab per browser calls it (assets/js/notification_handler.js → LiveUpdates),
 * with an adaptive interval. It's a cheap indexed query; the counts are calculated only when something changed or when asked.
 */

class Live_updates extends Security_Controller {

    const EVENTS_PER_REQUEST = 100;

    function __construct() {
        parent::__construct(false); //json for signed out users, no redirect
    }

    private function _is_signed_in() {
        return isset($this->login_user->id) && $this->login_user->id;
    }

    function check() {
        if (!$this->_is_signed_in()) {
            echo json_encode(array("success" => false, "signed_out" => true));
            return;
        }

        session_write_close(); //don't block the other requests of the user

        $Live_events_model = model("App\Models\Live_events_model");
        $user_id = (int) $this->login_user->id;
        $last_id = (int) $this->request->getPost("last_id"); //-1: the first check (start from now)
        $requested_counts = array_intersect(explode(",", (string) $this->request->getPost("counts")), array("web", "message"));
        $counts_to_calculate = array_flip($requested_counts);

        $response = array("success" => true, "events" => array());

        if ($last_id < 0) {
            //first check of the page: start from now, load all counts
            $response["last_id"] = $Live_events_model->get_last_id();
            $counts_to_calculate = array("web" => true, "message" => true);
        } else {
            $rows = $Live_events_model->get_user_events($user_id, $last_id, self::EVENTS_PER_REQUEST + 1);
            if (count($rows) > self::EVENTS_PER_REQUEST) {
                $rows = array_slice($rows, 0, self::EVENTS_PER_REQUEST);
                $response["more"] = true; //check again soon
            }

            foreach ($rows as $row) {
                $last_id = max($last_id, (int) $row->id);
                $data = json_decode((string) $row->data, true);
                $response["events"][] = array(
                    "id" => (int) $row->id,
                    "event" => $row->event,
                    "data" => is_array($data) ? $data : new \stdClass()
                );

                if ($row->event === Live_events::NOTIFICATION) {
                    $counts_to_calculate["web"] = true;
                } else if ($row->event === Live_events::CHAT || $row->event === Live_events::AI_CHAT) {
                    $counts_to_calculate["message"] = true;
                }
            }

            $response["last_id"] = $last_id;
        }

        $response["counts"] = $this->_get_counts($counts_to_calculate);

        //online status (chat, active members): at most once a minute
        $this->Users_model->update_last_online($user_id, 60);

        echo json_encode($response);
    }

    private function _get_counts($counts_to_calculate) {
        $counts = new \stdClass();

        if (isset($counts_to_calculate["web"]) && $this->login_user->enable_web_notification) {
            $counts->web = (int) $this->Notifications_model->count_notifications($this->login_user->id, $this->login_user->notification_checked_at);
        }

        if (isset($counts_to_calculate["message"]) && get_setting("module_message") && can_access_messages_module()) {
            $active_message_id = $this->request->getPost("active_message_id");
            $active_message_id = is_numeric($active_message_id) ? (int) $active_message_id : 0;
            $counts->message = (int) $this->Messages_model->count_notifications($this->login_user->id, $this->login_user->message_checked_at, $active_message_id, $this->get_allowed_user_ids());
        }

        return $counts;
    }

    /* web push subscriptions of the browser */

    function save_push_subscription() {
        if (!$this->_is_signed_in() || !Web_push::is_enabled()) {
            echo json_encode(array("success" => false));
            return;
        }

        $endpoint = (string) $this->request->getPost("endpoint");
        $p256dh = (string) $this->request->getPost("p256dh");
        $auth = (string) $this->request->getPost("auth");

        if (!Web_push::is_valid_endpoint($endpoint) || !Web_push::is_valid_subscription_keys($p256dh, $auth)) {
            echo json_encode(array("success" => false));
            return;
        }

        $user_agent = (string) $this->request->getUserAgent();
        model("App\Models\Push_subscriptions_model")->save_subscription($this->login_user->id, $endpoint, $p256dh, $auth, $user_agent);
        echo json_encode(array("success" => true));
    }

    function delete_push_subscription() {
        if (!$this->_is_signed_in()) {
            echo json_encode(array("success" => false));
            return;
        }

        $endpoint = (string) $this->request->getPost("endpoint");
        if ($endpoint) {
            model("App\Models\Push_subscriptions_model")->delete_subscription($endpoint, $this->login_user->id);
        }
        echo json_encode(array("success" => true));
    }
}
