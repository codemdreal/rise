<?php

namespace App\Controllers;

use App\Libraries\Store_feedback;

//reviews of store items: one per client per item (by buyers), one reply of the team
class Store_reviews extends Security_Controller {

    private $Store_item_reviews_model;
    private $reviews_per_page = 10;

    function __construct() {
        parent::__construct(false);

        if (isset($this->login_user->id)) {
            $this->init_permission_checker("order");
        }

        $this->Store_item_reviews_model = model("App\Models\Store_item_reviews_model");
    }

    private function _get_login_user() {
        return isset($this->login_user->id) ? $this->login_user : null;
    }

    private function _get_item($item_id) {
        if (!Store_feedback::reviews_enabled()) {
            show_404();
        }

        $this->check_access_to_store();

        $item_info = Store_feedback::get_visible_item($item_id, $this->_get_login_user());
        if (!$item_info) {
            show_404();
        }

        return $item_info;
    }

    //review of the login user's client for the item
    private function _get_own_review($item_id) {
        $login_user = $this->_get_login_user();
        if (!($login_user && $login_user->user_type === "client" && $login_user->client_id)) {
            return null;
        }

        return $this->Store_item_reviews_model->get_details(array("item_id" => $item_id, "client_id" => $login_user->client_id))->getRow();
    }

    private function _get_list_data($item_info, $offset = 0) {
        $result = $this->Store_item_reviews_model->get_details(array("item_id" => $item_info->id, "limit" => $this->reviews_per_page, "offset" => $offset));
        return array(
            "item_info" => $item_info,
            "reviews" => $result["data"],
            "total" => $result["total"],
            "next_offset" => $offset + $this->reviews_per_page,
            "can_manage" => Store_feedback::is_manager($this->_get_login_user())
        );
    }

    //reviews tab of the item details page
    function index($item_id = 0) {
        validate_numeric_value($item_id);
        $item_info = $this->_get_item($item_id);

        $view_data = $this->_get_list_data($item_info);
        $view_data["summary"] = $this->Store_item_reviews_model->get_summary($item_info->id);

        $own_review = $this->_get_own_review($item_info->id);
        $view_data["own_review"] = $own_review;
        $view_data["can_edit_own_review"] = $own_review ? ($own_review->created_by == $this->login_user->id) : false;
        $view_data["review_permission"] = ($own_review && !$view_data["can_edit_own_review"]) ? array("allowed" => false, "message" => "") : Store_feedback::get_review_permission($item_info, $this->_get_login_user(), $own_review);

        return $this->template->view("items/reviews/index", $view_data);
    }

    //load more reviews
    function reviews($item_id = 0, $offset = 0) {
        validate_numeric_value($item_id);
        validate_numeric_value($offset);
        $item_info = $this->_get_item($item_id);

        return $this->template->view("items/reviews/reviews", $this->_get_list_data($item_info, $offset));
    }

    //clients write or edit their review
    function save() {
        $this->validate_submitted_data(array(
            "item_id" => "required|numeric",
            "rating" => "required|numeric"
        ));

        $item_info = $this->_get_item($this->request->getPost("item_id"));

        $rating = (int) $this->request->getPost("rating");
        if ($rating < 1 || $rating > 5) {
            echo json_encode(array("success" => false, "message" => app_lang("store_review_rating_required")));
            return;
        }

        $own_review = $this->_get_own_review($item_info->id);
        if ($own_review && $own_review->created_by != $this->login_user->id) {
            echo json_encode(array("success" => false, "message" => app_lang("store_review_already_submitted_by_client")));
            return;
        }

        $permission = Store_feedback::get_review_permission($item_info, $this->_get_login_user(), $own_review);
        if (!$permission["allowed"]) {
            echo json_encode(array("success" => false, "message" => $permission["message"]));
            return;
        }

        $data = array(
            "rating" => $rating,
            "review" => Store_feedback::prepare_text($this->request->getPost("review"))
        );

        if ($own_review) {
            $data["updated_at"] = get_current_utc_time();
        } else {
            $data["item_id"] = $item_info->id;
            $data["client_id"] = $this->login_user->client_id;
            $data["order_id"] = $permission["order_id"];
            $data["created_by"] = $this->login_user->id;
            $data["created_at"] = get_current_utc_time();
        }

        $data = clean_data($data);
        $review_id = $this->Store_item_reviews_model->ci_save($data, $own_review ? $own_review->id : 0);
        if (!$review_id) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        echo json_encode(array("success" => true, "id" => $review_id, "message" => app_lang("record_saved")));

        //after the response, log_notification() clears the output in direct notification mode
        log_notification("store_item_review_submitted", array("context" => "store_item_review", "context_id" => $review_id));
    }

    //team members reply to a review, an empty reply removes it
    function save_reply() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $review_info = $this->Store_item_reviews_model->get_one($this->request->getPost("id"));
        if (!($review_info->id && !$review_info->deleted)) {
            show_404();
        }

        $item_info = $this->_get_item($review_info->item_id);
        if (!Store_feedback::is_manager($this->_get_login_user())) {
            app_redirect("forbidden");
        }

        $reply = clean_data(Store_feedback::prepare_text($this->request->getPost("reply")));
        $data = array(
            "reply" => $reply ? $reply : NULL,
            "replied_by" => $reply ? $this->login_user->id : 0,
            "replied_at" => $reply ? get_current_utc_time() : NULL
        );

        if (!$this->Store_item_reviews_model->ci_save($data, $review_info->id)) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $view_data = $this->_get_list_data($item_info);
        $view_data["review"] = $this->Store_item_reviews_model->get_details(array("id" => $review_info->id))->getRow();
        echo json_encode(array("success" => true, "id" => $review_info->id, "data" => $this->template->view("items/reviews/review", $view_data), "message" => app_lang("record_saved")));

        //after the response, log_notification() clears the output in direct notification mode
        if ($reply && $reply !== $review_info->reply) {
            log_notification("store_item_review_replied", array("context" => "store_item_review", "context_id" => $review_info->id));
        }
    }

    //team members delete a review
    function delete() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $review_info = $this->Store_item_reviews_model->get_one($this->request->getPost("id"));
        if (!($review_info->id && !$review_info->deleted)) {
            show_404();
        }

        $this->_get_item($review_info->item_id);
        if (!Store_feedback::is_manager($this->_get_login_user())) {
            app_redirect("forbidden");
        }

        if ($this->Store_item_reviews_model->delete($review_info->id)) {
            echo json_encode(array("success" => true));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("record_cannot_be_deleted")));
        }
    }
}
