<?php

namespace App\Controllers;

use App\Libraries\Pusher_connect;

class Notifications extends Security_Controller {

    function __construct() {
        parent::__construct();

        helper('notifications');
    }

    //load notifications view
    function index() {
        $view_data = $this->_prepare_notification_list();
        return $this->template->rander("notifications/index", $view_data);
    }

    function load_more($offset = 0) {
        validate_numeric_value($offset);
        $view_data = $this->_prepare_notification_list($offset);
        return $this->template->view("notifications/list_data", $view_data);
    }

    function count_notifications() {
        $notifiations = $this->Notifications_model->count_notifications($this->login_user->id, $this->login_user->notification_checked_at);
        echo json_encode(array("success" => true, 'total_notifications' => $notifiations));
    }

    function get_notifications() {
        $view_data = $this->_prepare_notification_list();
        $view_data["result_remaining"] = false; //don't show load more option in notification popop
        echo json_encode(array("success" => true, 'notification_list' => $this->template->view("notifications/list", $view_data, true)));
    }

    function update_notification_checking_status() {
        $now = get_current_utc_time();
        $data = array("notification_checked_at" => $now);
        $this->Users_model->ci_save($data, $this->login_user->id);
    }

    function set_notification_status_as_read($notification_id = 0) {
        if ($notification_id) {
            validate_numeric_value($notification_id);
            $this->Notifications_model->set_notification_status_as_read($notification_id, $this->login_user->id);
        } else {
            //mark all notification as read
            $this->Notifications_model->set_notification_status_as_read(0, $this->login_user->id);
            echo json_encode(array("success" => true, 'message' => app_lang('marked_all_notifications_as_read')));
        }
    }

    //pusher-js private channel authorization: only the login user's own channels
    function pusher_auth() {
        $channel = (string) $this->request->getPost("channel_name");
        $socket_id = (string) $this->request->getPost("socket_id");

        $auth = false;
        if (get_setting("enable_push_notification")) {
            $user_id = $this->login_user->id;
            $can_access_message = function ($message_id) use ($user_id) {
                $message_info = $this->Messages_model->get_one($message_id);
                return $message_info->id && !$message_info->deleted && ($message_info->from_user_id == $user_id || $message_info->to_user_id == $user_id);
            };

            if (Pusher_connect::can_access_channel($channel, $user_id, $can_access_message)) {
                $pusher_connect = new Pusher_connect();
                $auth = $pusher_connect->authorize_channel($channel, $socket_id);
            }
        }

        if (!$auth) {
            return $this->response->setStatusCode(403)->setJSON(array("success" => false));
        }

        return $this->response->setContentType("application/json")->setBody($auth);
    }

    //pusher beams token provider (authenticated users): the login user only
    function beams_auth() {
        $token = false;
        if (get_setting("enable_push_notification") && $this->request->getGet("user_id") === Pusher_connect::get_beams_user_id($this->login_user->id)) {
            $pusher_connect = new Pusher_connect();
            $token = $pusher_connect->get_beams_token($this->login_user->id);
        }

        if (!$token) {
            return $this->response->setStatusCode(403)->setJSON(array("success" => false));
        }

        return $this->response->setJSON(array("token" => $token));
    }

    private function _prepare_notification_list($offset = 0) {
        $notifiations = $this->Notifications_model->get_notifications($this->login_user->id, $offset);
        $view_data['notifications'] = $notifiations->result;
        $view_data['found_rows'] = $notifiations->found_rows;
        $next_page_offset = $offset + 20;
        $view_data['next_page_offset'] = $next_page_offset;
        $view_data['result_remaining'] = $notifiations->found_rows > $next_page_offset;
        return $view_data;
    }

}

/* End of file notifications.php */
/* Location: ./app/controllers/Notifications.php */