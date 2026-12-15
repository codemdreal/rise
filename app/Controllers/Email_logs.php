<?php

namespace App\Controllers;

//every email sent by send_app_mail(), only for admins (Reports > Email log)
class Email_logs extends Security_Controller {

    private $Email_logs_model;

    function __construct() {
        parent::__construct();
        $this->access_only_admin();
        $this->check_module_availability("module_email_log");
        $this->Email_logs_model = model("App\Models\Email_logs_model");
    }

    function index() {
        $contexts_dropdown = array(array("id" => "", "text" => "- " . app_lang("related_to") . " -"));
        foreach ($this->Email_logs_model->get_contexts() as $context) {
            $contexts_dropdown[] = array("id" => $context->context, "text" => $this->_get_context_title($context->context));
        }

        $view_data["contexts_dropdown"] = json_encode($contexts_dropdown);
        return $this->template->rander("email_logs/index", $view_data);
    }

    function list_data() {
        $options = array(
            "status" => $this->_get_clean_key($this->request->getPost("status")),
            "context" => $this->_get_clean_key($this->request->getPost("context")),
            "start_date" => $this->_get_clean_date($this->request->getPost("start_date")),
            "end_date" => $this->_get_clean_date($this->request->getPost("end_date"))
        );

        $all_options = append_server_side_filtering_commmon_params($options);
        $result = $this->Email_logs_model->get_details($all_options);

        if (get_array_value($all_options, "server_side")) {
            $list_data = get_array_value($result, "data");
        } else {
            $list_data = $result->getResult();
            $result = array();
        }

        $result_data = array();
        foreach ($list_data as $data) {
            $result_data[] = $this->_make_row($data);
        }

        $result["data"] = $result_data;
        echo json_encode($result);
    }

    function view() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $model_info = $this->Email_logs_model->get_details(array("id" => $this->request->getPost("id")))->getRow();
        if (!$model_info) {
            show_404();
        }

        $view_data["model_info"] = $model_info;
        $view_data["context_html"] = $this->_get_context_html($model_info);
        $view_data["sender_html"] = $this->_get_sender_html($model_info);
        $view_data["template_title"] = $model_info->template_name ? $this->_get_context_title($model_info->template_name) : "";
        $view_data["status_label"] = $this->_get_status_label($model_info->status);
        $view_data["attachments"] = $model_info->attachments ? json_decode($model_info->attachments, true) : array();
        return $this->template->view("email_logs/view", $view_data);
    }

    //permanent delete, single (id) or batch (ids = 1-2-3)
    function delete() {
        $ids = $this->request->getPost("ids");
        if ($ids) {
            validate_list_of_numbers($ids);
            $ids = preg_split("/[,-]/", $ids);
        } else {
            $this->validate_submitted_data(array(
                "id" => "required|numeric"
            ));
            $ids = array($this->request->getPost("id"));
        }

        if (count($ids) > 1000 || !$this->Email_logs_model->delete_logs($ids)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        echo json_encode(array("success" => true, "message" => app_lang("record_deleted")));
    }

    private function _make_row($data) {
        $subject = modal_anchor(get_uri("email_logs/view"), esc($data->subject ? $data->subject : "-"), array("title" => app_lang("details"), "data-post-id" => $data->id, "data-id" => $data->id, "class" => "text-break js-selection-id"));

        return array(
            $data->created_at,
            format_to_datetime($data->created_at),
            esc($data->to_email),
            $subject,
            $this->_get_context_html($data, false),
            $this->_get_status_label($data->status),
            modal_anchor(get_uri("email_logs/view"), "<i data-feather='eye' class='icon-16'></i>", array("title" => app_lang("details"), "data-post-id" => $data->id, "class" => "edit"))
            . js_anchor("<i data-feather='x' class='icon-16'></i>", array("title" => app_lang("delete"), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("email_logs/delete"), "data-action" => "delete-confirmation"))
        );
    }

    private function _get_status_label($status) {
        $class = "bg-warning";
        if ($status === "sent") {
            $class = "bg-success";
        } else if ($status === "failed") {
            $class = "bg-danger";
        }

        return "<span class='badge $class'>" . app_lang($status === "sent" || $status === "failed" ? $status : "pending") . "</span>";
    }

    //language text of a key (context, template name), readable key when it's missing
    private function _get_context_title($context) {
        $context = (string) $context;
        if (!$context) {
            return "-";
        }

        $title = app_lang($context);
        return $title === "default_lang.$context" ? ucfirst(str_replace("_", " ", $context)) : $title;
    }

    //context title with a link to the record when it's known
    private function _get_context_html($data, $with_details = true) {
        $title = esc($this->_get_context_title($data->context));
        if (!$data->context) {
            return $title;
        }

        $context_id = (int) $data->context_id;
        $url = "";
        if ($context_id) {
            $urls = array(
                "invoice" => "invoices/view/",
                "estimate" => "estimates/view/",
                "contract" => "contracts/view/",
                "proposal" => "proposals/view/",
                "client" => "clients/view/",
                "client_contact" => "clients/contact_profile/",
                "client_signup" => "clients/contact_profile/",
                "team_member" => "team_members/view/",
                "ticket" => "tickets/view/"
            );

            $path = get_array_value($urls, $data->context);
            if ($path) {
                $url = get_uri($path . $context_id);
            }

            //plugins can link their own contexts
            $url = app_hooks()->apply_filters("app_filter_email_log_context_url", $url, array("context" => $data->context, "context_id" => $context_id));
            $url = is_string($url) && preg_match('/^https?:\/\//i', $url) ? $url : "";
        }

        $html = $title . ($context_id ? " #" . $context_id : "");
        if ($url) {
            $html = anchor($url, $html, array("target" => "_blank"));
        } else if ($data->context === "notification" && $data->notification_event) {
            //notification settings, searched by this event
            $html = anchor(get_uri("settings/notifications?search=" . rawurlencode(app_lang($data->notification_event))), $html, array("target" => "_blank", "title" => app_lang("notification_settings")));
        }

        if ($with_details && $data->context === "notification" && $context_id) {
            $notification = $this->Notifications_model->get_email_notification($context_id);
            if ($notification && $notification->event) {
                $event_title = $notification->user_name . " " . sprintf(app_lang("notification_" . $notification->event), $notification->to_user_name);
                $html .= "<div class='text-off'>" . esc(trim($event_title)) . "</div>";
            }
        }

        return $html;
    }

    //the user who sent the email (or made the notification), else visitor/system
    private function _get_sender_html($data) {
        $user_id = (int) $data->created_by;
        $user_name = $data->created_by_user_name;
        $user_type = $data->created_by_user_type;
        if (!$user_id && $data->context === "notification" && $data->notification_user_id) {
            $user_id = (int) $data->notification_user_id;
            $user_name = $data->notification_user_name;
            $user_type = $data->notification_user_type;
        }

        $user_name = trim((string) $user_name);
        if ($user_id && $user_name) {
            $path = $user_type === "client" ? "clients/contact_profile/" : "team_members/view/";
            return anchor(get_uri($path . $user_id), esc($user_name), array("target" => "_blank"));
        }

        //no signed in user: sent on a visitor's request (sign up, password reset) or by the system (cron, webhooks)
        $visitor_contexts = array("reset_password", "verify_email", "client_signup");
        return "<span class='text-off'>" . app_lang(in_array($data->context, $visitor_contexts) ? "visitor" : "system") . "</span>";
    }

    private function _get_clean_date($value) {
        $value = is_string($value) ? trim($value) : "";
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) ? $value : "";
    }

    private function _get_clean_key($value) {
        $value = is_string($value) ? trim($value) : "";
        return preg_match('/^[a-z][a-z0-9_]{0,99}$/', $value) ? $value : "";
    }

}

/* End of file Email_logs.php */
/* Location: ./app/Controllers/Email_logs.php */
