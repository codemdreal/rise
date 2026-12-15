<?php

namespace App\Controllers;

use App\Libraries\Store_feedback;

//comment threads of store items, shown on the item details page
class Store_comments extends Security_Controller {

    private $Store_item_comments_model;
    private $threads_per_page = 10;

    function __construct() {
        parent::__construct(false);

        if (isset($this->login_user->id)) {
            $this->init_permission_checker("order");
        }

        $this->Store_item_comments_model = model("App\Models\Store_item_comments_model");
    }

    private function _get_login_user() {
        return isset($this->login_user->id) ? $this->login_user : null;
    }

    private function _get_item($item_id) {
        if (!Store_feedback::comments_enabled()) {
            show_404();
        }

        $this->check_access_to_store();

        $item_info = Store_feedback::get_visible_item($item_id, $this->_get_login_user());
        if (!$item_info) {
            show_404();
        }

        return $item_info;
    }

    private function _get_view_options($item_info) {
        $login_user = $this->_get_login_user();
        return array(
            "item_info" => $item_info,
            "can_comment" => $login_user ? true : false,
            "can_manage" => Store_feedback::is_manager($login_user),
            "login_user_id" => $login_user ? $login_user->id : 0
        );
    }

    //managers see the hidden comments, others only their own hidden comments
    private function _get_visibility_options() {
        $login_user = $this->_get_login_user();
        return array(
            "show_hidden" => Store_feedback::is_manager($login_user),
            "visible_to_user_id" => $login_user ? $login_user->id : 0
        );
    }

    private function _count_comments($item_id) {
        $visibility = $this->_get_visibility_options();
        return $this->Store_item_comments_model->count_comments($item_id, $visibility["visible_to_user_id"], $visibility["show_hidden"]);
    }

    //thread html after a change, with the response
    private function _echo_thread_response($item_info, $thread_id, $extra_response = array()) {
        $view_data = $this->_get_view_options($item_info);
        $view_data = array_merge($view_data, $this->_get_threads($item_info->id, 0, $thread_id));
        $view_data["thread"] = get_array_value($view_data["threads"], 0);

        echo json_encode(array_merge(array(
            "success" => true,
            "thread_id" => $thread_id,
            "data" => $view_data["thread"] ? $this->template->view("items/comments/thread", $view_data) : "",
            "comments_count" => $this->_count_comments($item_info->id)
        ), $extra_response));
    }

    //threads with their messages
    private function _get_threads($item_id, $offset = 0, $thread_id = 0) {
        $visibility = $this->_get_visibility_options();
        $options = array("item_id" => $item_id, "parent_id" => 0, "newest_first" => true, "limit" => $this->threads_per_page, "offset" => $offset);
        if ($thread_id) {
            $options = array("id" => $thread_id, "item_id" => $item_id, "parent_id" => 0, "limit" => 1);
        }
        $options = array_merge($options, $visibility);

        $result = $this->Store_item_comments_model->get_details($options);
        $threads = $result["data"];

        $messages = array();
        $thread_ids = array_map(function ($thread) {
            return $thread->id;
        }, $threads);

        if ($thread_ids) {
            foreach ($this->Store_item_comments_model->get_details(array_merge(array("parent_ids" => implode(",", $thread_ids)), $visibility))->getResult() as $message) {
                $messages[$message->parent_id][] = $message;
            }
        }

        return array("threads" => $threads, "messages" => $messages, "total" => $result["total"]);
    }

    //comments tab of the item details page
    function index($item_id = 0) {
        validate_numeric_value($item_id);
        $item_info = $this->_get_item($item_id);

        $view_data = $this->_get_view_options($item_info);
        $view_data = array_merge($view_data, $this->_get_threads($item_info->id));
        $view_data["next_offset"] = $this->threads_per_page;
        $view_data["comments_count"] = $this->_count_comments($item_info->id);

        return $this->template->view("items/comments/index", $view_data);
    }

    //load more threads
    function threads($item_id = 0, $offset = 0) {
        validate_numeric_value($item_id);
        validate_numeric_value($offset);
        $item_info = $this->_get_item($item_id);

        $view_data = $this->_get_view_options($item_info);
        $view_data = array_merge($view_data, $this->_get_threads($item_info->id, $offset));
        $view_data["next_offset"] = $offset + $this->threads_per_page;

        return $this->template->view("items/comments/threads", $view_data);
    }

    //start a thread, write in a thread, or edit an own comment (id)
    function save() {
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "item_id" => "required|numeric",
            "thread_id" => "numeric",
            "description" => "required"
        ));

        $item_info = $this->_get_item($this->request->getPost("item_id"));
        if (!$this->_get_login_user()) {
            app_redirect("forbidden");
        }

        $description = Store_feedback::prepare_text($this->request->getPost("description"));
        if (!$description) {
            echo json_encode(array("success" => false, "message" => app_lang("field_required")));
            return;
        }

        $id = (int) $this->request->getPost("id");
        if ($id) {
            $this->_update_comment($item_info, $id, $description);
            return;
        }

        $thread_id = (int) $this->request->getPost("thread_id");
        if ($thread_id) {
            //the thread must be visible to the user (a hidden thread: only its writer and the managers)
            $thread_info = $this->Store_item_comments_model->get_details(array_merge(array("id" => $thread_id, "item_id" => $item_info->id, "parent_id" => 0), $this->_get_visibility_options()))->getRow();
            if (!$thread_info) {
                echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
                return;
            }

            if (!Store_feedback::can_reply_to_comment($thread_info, $this->login_user)) {
                app_redirect("forbidden");
            }
        }

        $data = array(
            "item_id" => $item_info->id,
            "parent_id" => $thread_id,
            "description" => $description,
            "created_by" => $this->login_user->id,
            "created_at" => get_current_utc_time()
        );
        $data = clean_data($data);

        $comment_id = $this->Store_item_comments_model->ci_save($data);
        if (!$comment_id) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $this->_echo_thread_response($item_info, $thread_id ? $thread_id : $comment_id, array(
            "is_new_thread" => $data["parent_id"] ? false : true,
            "message" => app_lang("comment_submited")
        ));

        //after the response, log_notification() clears the output in direct notification mode
        log_notification($data["parent_id"] ? "store_item_comment_replied" : "store_item_comment_created", array("context" => "store_item_comment", "context_id" => $comment_id));
    }

    //the writer edits the comment (ex: after a manager hid it and asked for a change); it stays hidden until a manager shows it
    private function _update_comment($item_info, $id, $description) {
        $comment_info = $this->Store_item_comments_model->get_one($id);
        if (!($comment_info->id && !$comment_info->deleted && $comment_info->item_id == $item_info->id && $comment_info->created_by == $this->login_user->id)) {
            app_redirect("forbidden");
        }

        $data = clean_data(array("description" => $description));
        if (!$this->Store_item_comments_model->ci_save($data, $comment_info->id)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $this->_echo_thread_response($item_info, $comment_info->parent_id ? $comment_info->parent_id : $comment_info->id, array("message" => app_lang("record_saved")));
    }

    //team members who manage the store hide a comment from the public (the writer and the managers still see it) or show it again
    function toggle_hidden() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $comment_info = $this->Store_item_comments_model->get_one($this->request->getPost("id"));
        if (!($comment_info->id && !$comment_info->deleted)) {
            show_404();
        }

        $item_info = $this->_get_item($comment_info->item_id);
        if (!Store_feedback::is_manager($this->_get_login_user())) {
            app_redirect("forbidden");
        }

        $data = array("hidden" => $comment_info->hidden ? 0 : 1);
        $this->Store_item_comments_model->ci_save($data, $comment_info->id);
        $this->_echo_thread_response($item_info, $comment_info->parent_id ? $comment_info->parent_id : $comment_info->id, array("message" => app_lang("record_saved")));
    }

    //team members who manage the store delete a thread (with its messages) or a message
    function delete() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $comment_info = $this->Store_item_comments_model->get_one($this->request->getPost("id"));
        if (!($comment_info->id && !$comment_info->deleted)) {
            show_404();
        }

        $this->_get_item($comment_info->item_id);
        if (!Store_feedback::is_manager($this->_get_login_user())) {
            app_redirect("forbidden");
        }

        if ($this->Store_item_comments_model->delete_comment($comment_info->id)) {
            echo json_encode(array("success" => true, "is_thread" => $comment_info->parent_id ? false : true));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("record_cannot_be_deleted")));
        }
    }
}
