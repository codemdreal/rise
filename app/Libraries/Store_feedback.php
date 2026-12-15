<?php

namespace App\Libraries;

/**
 * Comments and reviews of store items (shown on the item details page).
 *
 * Comments: any signed in user who can open the store starts a thread or writes in a thread, everyone who can see the store reads them.
 * Reviews: one per client per item, only for clients with a delivered order of the item, the team writes one reply.
 * Plugins decide who can review with the app_filter_store_item_review_permission filter (ex: an active license).
 *
 * Notifications are core events (notifications_helper::get_notification_config): the notification keeps context
 * (store_item_comment | store_item_review) + context_id, the terms store_item_managers / store_item_comment_participants /
 * store_item_reviewer are resolved here, the email templates have the same names as the events.
 */
class Store_feedback {

    const MAX_TEXT_LENGTH = 5000;

    //features work only with the item details page
    private static function _is_available() {
        return get_setting("module_order") && get_setting("store_item_view") === "page";
    }

    public static function comments_enabled() {
        return self::_is_available() && get_setting("enable_store_item_comments");
    }

    public static function reviews_enabled() {
        return self::_is_available() && get_setting("enable_store_item_reviews");
    }

    /* users */

    private static function _get_permissions($user) {
        $permissions = isset($user->permissions) ? $user->permissions : array();
        if (is_string($permissions)) {
            $permissions = @unserialize($permissions);
        }

        return is_array($permissions) ? $permissions : array();
    }

    //team members who manage the store: admins and members with the order permission
    public static function is_manager($user) {
        if (!($user && isset($user->user_type) && $user->user_type === "staff")) {
            return false;
        }

        return $user->is_admin || get_array_value(self::_get_permissions($user), "order") === "all";
    }

    //the user (login user or a user row with permissions/client_permissions) can open the store
    public static function can_access_store($user) {
        if (!get_setting("module_order") || !$user || !isset($user->user_type)) {
            return false;
        }

        if ($user->user_type === "staff") {
            return self::is_manager($user);
        }

        return get_setting("client_can_access_store") && can_client_access(isset($user->client_permissions) ? $user->client_permissions : "", "store", false);
    }

    //team members reply in any comment thread, clients only in the threads they started
    public static function can_reply_to_comment($thread, $user) {
        if (!($thread && $user && isset($user->id) && $user->id)) {
            return false;
        }

        return $user->user_type === "staff" || $thread->created_by == $user->id;
    }

    public static function get_manager_user_ids() {
        $db = db_connect('default');
        $users_table = $db->prefixTable('users');
        $roles_table = $db->prefixTable('roles');

        $user_ids = array();
        $users = $db->query("SELECT $users_table.id, $users_table.is_admin, $users_table.user_type, $roles_table.permissions
            FROM $users_table
            LEFT JOIN $roles_table ON $roles_table.id=$users_table.role_id AND $roles_table.deleted=0
            WHERE $users_table.deleted=0 AND $users_table.status='active' AND $users_table.user_type='staff'")->getResult();

        foreach ($users as $user) {
            if (self::is_manager($user)) {
                $user_ids[] = $user->id;
            }
        }

        return $user_ids;
    }

    /* items */

    //item which can be seen in the store by the login user/visitor, or null
    public static function get_visible_item($item_id, $login_user = null) {
        $Items_model = model("App\Models\Items_model");
        $item_info = $item_id ? $Items_model->get_one($item_id) : null;
        if (!($item_info && $item_info->id && !$item_info->deleted)) {
            return null;
        }

        $is_staff = $login_user && isset($login_user->user_type) && $login_user->user_type === "staff";
        if (!$is_staff && !$item_info->show_in_client_portal) {
            return null;
        }

        return $item_info;
    }

    //$item: item row or id
    public static function get_item_url($item, $anchor = "") {
        return Store_manager::get_item_url($item, $anchor);
    }

    //plain text from the users, saved with clean_data() and shown with this
    public static function get_text_html($text) {
        return custom_nl2br(link_it($text));
    }

    public static function prepare_text($text) {
        $text = is_string($text) ? trim($text) : "";
        return mb_substr($text, 0, self::MAX_TEXT_LENGTH);
    }

    /* reviews */

    //delivered orders of the client which have the item, without the order lines closed by plugins (ex: a refunded item)
    public static function get_delivered_order_ids($client_id, $item_id, $exclude_order_item_id = 0) {
        if (!$client_id || !$item_id) {
            return array();
        }

        $db = db_connect('default');
        $orders_table = $db->prefixTable('orders');
        $order_items_table = $db->prefixTable('order_items');
        $client_id = (int) $client_id;
        $item_id = (int) $item_id;
        $exclude_order_item_id = (int) $exclude_order_item_id;

        $order_items = $db->query("SELECT $order_items_table.*
            FROM $order_items_table
            INNER JOIN $orders_table ON $orders_table.id=$order_items_table.order_id AND $orders_table.deleted=0 AND $orders_table.client_id=$client_id AND $orders_table.delivered_at IS NOT NULL
            WHERE $order_items_table.deleted=0 AND $order_items_table.item_id=$item_id AND $order_items_table.id!=$exclude_order_item_id
            ORDER BY $order_items_table.order_id DESC")->getResult();

        $order_ids = array();
        foreach ($order_items as $order_item) {
            if (Store_manager::is_order_item_delivery_available($order_item)) {
                $order_ids[(int) $order_item->order_id] = (int) $order_item->order_id;
            }
        }

        return array_values($order_ids);
    }

    /*
     * Deletes the client's review of the item of a refunded order line.
     * Plugins call it after the refund: \App\Libraries\Store_feedback::delete_review_of_order_item($order_item_id);
     * The review stays when the client has another delivered order line of the item.
     * Returns the number of deleted reviews.
     */
    public static function delete_review_of_order_item($order_item_id) {
        $order_item_info = model("App\Models\Order_items_model")->get_one((int) $order_item_id);
        if (!($order_item_info->id && $order_item_info->item_id && $order_item_info->order_id)) {
            return 0;
        }

        $order_info = model("App\Models\Orders_model")->get_one($order_item_info->order_id);
        if (!($order_info->id && $order_info->client_id)) {
            return 0;
        }

        if (count(self::get_delivered_order_ids($order_info->client_id, $order_item_info->item_id, $order_item_info->id))) {
            return 0;
        }

        $reviews_model = model("App\Models\Store_item_reviews_model");
        $reviews = $reviews_model->get_all_where(array("item_id" => $order_item_info->item_id, "client_id" => $order_info->client_id, "deleted" => 0))->getResult();

        $deleted = 0;
        foreach ($reviews as $review) {
            if ($reviews_model->delete($review->id)) {
                $deleted++;
            }
        }

        return $deleted;
    }

    /*
     * Can the login user write (or edit) a review of the item?
     * Returns array("allowed" => bool, "message" => "", "order_id" => 0)
     *
     * Default: client contacts who can open the store and whose client has a delivered order of the item.
     * Plugins can change it with the app_filter_store_item_review_permission filter, ex: allow only an active license:
     * app_hooks()->add_filter('app_filter_store_item_review_permission', function ($permission, $context) {
     *     //$context: item_info, user (login user), client_id, delivered_order_ids, review_info (the existing review or null)
     *     if ($permission["allowed"] && !my_plugin_has_active_license($context["client_id"], $context["item_info"]->id)) {
     *         $permission = array("allowed" => false, "message" => "Your license has expired.");
     *     }
     *     return $permission;
     * }, 10, 2);
     */
    public static function get_review_permission($item_info, $login_user, $review_info = null) {
        if (!($login_user && isset($login_user->user_type) && $login_user->user_type === "client" && $login_user->client_id)) {
            return array("allowed" => false, "message" => app_lang("store_review_only_clients_message"), "order_id" => 0);
        }

        if (!self::can_access_store($login_user)) {
            return array("allowed" => false, "message" => app_lang("access_denied"), "order_id" => 0);
        }

        $delivered_order_ids = self::get_delivered_order_ids($login_user->client_id, $item_info->id);
        $permission = array(
            "allowed" => count($delivered_order_ids) ? true : false,
            "message" => count($delivered_order_ids) ? "" : app_lang("store_review_only_buyers_message"),
            "order_id" => count($delivered_order_ids) ? $delivered_order_ids[0] : 0
        );

        try {
            $result = app_hooks()->apply_filters("app_filter_store_item_review_permission", $permission, array(
                "item_info" => $item_info,
                "user" => $login_user,
                "client_id" => $login_user->client_id,
                "delivered_order_ids" => $delivered_order_ids,
                "review_info" => $review_info
            ));
        } catch (\Throwable $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
            $result = array("allowed" => false, "message" => app_lang("error_occurred"));
        }

        if (!is_array($result)) {
            $result = array("allowed" => $result ? true : false);
        }

        $allowed = get_array_value($result, "allowed") ? true : false;
        $message = get_array_value($result, "message");
        return array(
            "allowed" => $allowed,
            "message" => $allowed ? "" : ($message && is_string($message) ? $message : app_lang("store_review_only_buyers_message")),
            "order_id" => (int) get_array_value($result, "order_id")
        );
    }

    public static function get_review_count_text($count) {
        return $count == 1 ? app_lang("store_one_review") : sprintf(app_lang("store_reviews_count"), $count);
    }

    public static function get_stars_html($rating, $extra_class = "") {
        $rating = max(0, min(5, (float) $rating));
        $html = "<span class='store-rating-stars $extra_class' title='" . $rating . "/5'>";
        for ($i = 1; $i <= 5; $i++) {
            $class = $rating >= $i ? "filled" : ($rating >= $i - 0.5 ? "half" : "");
            $html .= "<i data-feather='star' class='icon-14 $class'></i>";
        }

        return $html . "</span>";
    }

    /*
     * notifications
     * log_notification("store_item_comment_created", array("context" => "store_item_comment", "context_id" => $comment_id));
     */

    const NOTIFICATION_EVENTS = array("store_item_comment_created", "store_item_comment_replied", "store_item_review_submitted", "store_item_review_replied");
    const NOTIFICATION_CONTEXTS = array("store_item_comment", "store_item_review");

    public static function is_notification_event($event) {
        return in_array($event, self::NOTIFICATION_EVENTS);
    }

    //comment or review of the notification (or of a context + id), with the item id
    public static function get_context_info($context, $context_id) {
        $context_id = (int) $context_id;
        if (!$context_id) {
            return null;
        }

        if ($context === "store_item_comment") {
            $info = model("App\Models\Store_item_comments_model")->get_one($context_id);
        } else if ($context === "store_item_review") {
            $info = model("App\Models\Store_item_reviews_model")->get_one($context_id);
        } else {
            return null;
        }

        return $info && $info->id ? $info : null;
    }

    private static function _get_notification_context_info($notification) {
        $context = isset($notification->context) ? $notification->context : "";
        $context_id = isset($notification->context_id) ? $notification->context_id : 0;
        return self::get_context_info($context, $context_id);
    }

    private static function _get_notification_anchor($notification, $info) {
        if ($notification->context === "store_item_comment") {
            return "comment-" . ($info->parent_id ? $info->parent_id : $info->id);
        }

        return "review-" . $info->id;
    }

    //notification link
    public static function get_notification_info($notification) {
        $info = self::_get_notification_context_info($notification);
        if (!$info) {
            return array("url" => get_uri("store"));
        }

        return array("url" => self::get_item_url($info->item_id, self::_get_notification_anchor($notification, $info)));
    }

    private static function _get_snippet($text, $length = 150) {
        $text = trim(strip_tags((string) $text));
        return mb_strlen($text) > $length ? mb_substr($text, 0, $length) . "..." : $text;
    }

    private static function _get_item_title($item_id) {
        $item_info = $item_id ? model("App\Models\Items_model")->get_one($item_id) : null;
        return $item_info && $item_info->id ? $item_info->title : "";
    }

    //text under the notification (web list, slack)
    public static function get_notification_description($notification, $for_slack = false) {
        if (!self::is_notification_event($notification->event)) {
            return "";
        }

        $info = self::_get_notification_context_info($notification);
        if (!$info) {
            return "";
        }

        if ($notification->context === "store_item_comment") {
            $text = $info->description;
        } else {
            $text = $notification->event === "store_item_review_replied" ? $info->reply : ($info->rating . "/5 " . $info->review);
        }

        $title = self::_get_item_title($info->item_id);
        $text = self::_get_snippet($text);
        if ($for_slack) {
            return $title . ($text ? ": " . $text : "");
        }

        return "<div>" . app_lang("item") . ": " . esc($title) . "</div>" . ($text ? "<div>" . esc($text) . "</div>" : "");
    }

    //variables of the email templates
    public static function get_email_parser_data($notification) {
        $info = self::_get_notification_context_info($notification);
        $data = array(
            "USER_NAME" => isset($notification->user_name) ? $notification->user_name : "",
            "ITEM_TITLE" => "",
            "ITEM_URL" => get_uri("store"),
            "COMMENT_CONTENT" => "",
            "REVIEW_RATING" => "",
            "REVIEW_CONTENT" => "",
            "REPLY_CONTENT" => ""
        );

        if (!$info) {
            return $data;
        }

        $data["ITEM_TITLE"] = self::_get_item_title($info->item_id);
        $data["ITEM_URL"] = get_array_value(self::get_notification_info($notification), "url");

        if ($notification->context === "store_item_comment") {
            $data["COMMENT_CONTENT"] = self::get_text_html($info->description);
        } else {
            $data["REVIEW_RATING"] = $info->rating . "/5";
            $data["REVIEW_CONTENT"] = self::get_text_html($info->review);
            $data["REPLY_CONTENT"] = self::get_text_html($info->reply);
        }

        return $data;
    }

    //user ids of the store notification terms
    public static function get_notification_term_user_ids($notify_to_terms, $context, $context_id) {
        $user_ids = array();
        if (in_array("store_item_managers", $notify_to_terms)) {
            $user_ids = array_merge($user_ids, self::get_manager_user_ids());
        }

        $info = self::get_context_info($context, $context_id);
        if ($info && $context === "store_item_comment" && in_array("store_item_comment_participants", $notify_to_terms)) {
            $thread_id = $info->parent_id ? $info->parent_id : $info->id;
            $comments_model = model("App\Models\Store_item_comments_model");
            $participant_ids = $comments_model->get_participant_ids($thread_id);

            //a hidden thread is seen only by its writer and the managers
            $thread_info = $info->parent_id ? $comments_model->get_one($thread_id) : $info;
            if ($thread_info->hidden) {
                $allowed_ids = array_merge(array($thread_info->created_by), self::get_manager_user_ids());
                $participant_ids = array_intersect($participant_ids, $allowed_ids);
            }

            $user_ids = array_merge($user_ids, $participant_ids);
        }

        if ($info && $context === "store_item_review" && in_array("store_item_reviewer", $notify_to_terms)) {
            $user_ids[] = $info->created_by;
        }

        return array_values(array_unique(array_filter(array_map("intval", $user_ids))));
    }
}
