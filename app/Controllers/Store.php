<?php

namespace App\Controllers;

use App\Libraries\ReCAPTCHA;
use App\Libraries\Request_limiter;
use App\Libraries\Dropdown_list;
use App\Libraries\Store_manager;
use App\Libraries\Payment_processor;
use App\Libraries\Payment_registry;

class Store extends Security_Controller {

    function __construct() {
        parent::__construct(false);

        if (isset($this->login_user->id)) {
            $this->init_permission_checker("order");

            //items added before signing in stay in the cart
            Store_manager::claim_guest_cart_items($this->login_user->id, Store_manager::get_cart_cookie_hash());
        }
    }

    function index($offset = 0, $limit = 20, $category_id = 0, $search = "") {
        validate_numeric_value($offset);
        validate_numeric_value($limit);
        validate_numeric_value($category_id);
        $this->check_access_to_store();

        $options = array("login_user_id" => (isset($this->login_user->id) ? $this->login_user->id : 0), "created_by_hash" => $this->get_cookie_hash());

        $item_search = $this->request->getPost("item_search");
        if ($item_search) {
            $search = $this->request->getPost("search");
            $category_id = $this->request->getPost("category_id") ? $this->request->getPost("category_id") : 0;
        }

        if ($search) {
            $options["search"] = $search;
        }

        if ($category_id) {
            $options["category_id"] = $category_id;
        }

        if (!isset($this->login_user->id) || $this->login_user->user_type == "client") {
            $options["show_in_client_portal"] = 1; //show all items on admin side only
        }

        //get all rows
        $all_items = $this->Items_model->get_details($options)->resultID->num_rows;

        $options["offset"] = $offset;
        $options["limit"] = $limit;
        $options["with_review_summary"] = \App\Libraries\Store_feedback::reviews_enabled();
        $options["with_sales_count"] = Store_manager::is_sales_count_enabled();
        $options["group_by_category"] = Store_manager::is_grouped_by_category();
        $options = array_merge($options, Store_manager::get_wishlist_query_options());

        //load more: the category of the last loaded item, so its section title isn't repeated
        $view_data["previous_category_id"] = null;
        if ($options["group_by_category"] && $offset) {
            $previous_item = $this->Items_model->get_details(array_merge($options, array("offset" => $offset - 1, "limit" => 1, "with_review_summary" => false, "with_sales_count" => false, "with_wishlist_count" => false, "wishlist_user_id" => 0)))->getRow();
            $view_data["previous_category_id"] = $previous_item ? $previous_item->group_category_id : null;
        }

        $view_data["items"] = $this->Items_model->get_details($options)->getResult();
        $view_data["result_remaining"] = $all_items - $limit - $offset;
        $view_data["next_page_offset"] = $offset + $limit;

        $view_data["search"] = clean_data($search);
        $view_data["category_id"] = $category_id;

        if (isset($this->login_user->client_id)) {
            $view_data["client_info"] = $this->Clients_model->get_one($this->login_user->client_id);
        }

        $view_data['categories_dropdown'] = $this->_get_categories_dropdown();

        $view_data["featured_items"] = array();
        if (!$offset && !$item_search && !$search && !$category_id) {
            $view_data["featured_items"] = $this->_get_featured_items($options);
        }

        $view_data["cart_items_count"] = count($this->_get_cart_items());

        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;
        }

        if ($offset) { //load more view
            return $this->template->view("items/items_grid_data", $view_data);
        } else if ($item_search) { //search suggestions view
            echo json_encode(array("success" => true, "data" => $this->template->view("items/items_grid_data", $view_data)));
        } else { //default view
            return $this->template->rander("items/grid_view", $view_data);
        }
    }

    //featured items for the top of the store page (store items only, in the order set on the settings page)
    private function _get_featured_items($options) {
        $item_ids = Store_manager::get_featured_item_ids();
        if (!Store_manager::is_featured_items_enabled() || !$item_ids) {
            return array();
        }

        $options = array_merge($options, array("item_ids" => $item_ids, "show_in_client_portal" => 1, "group_by_category" => false));
        unset($options["offset"], $options["limit"], $options["search"], $options["category_id"]);

        return $this->Items_model->get_details($options)->getResult();
    }

    //get categories dropdown
    private function _get_categories_dropdown() {
        $categories = $this->Item_categories_model->get_all_where(array("deleted" => 0), 0, 0, "sort, title")->getResult();

        $categories_dropdown = array(array("id" => "", "text" => "- " . app_lang("category") . " -"));
        foreach ($categories as $category) {
            $categories_dropdown[] = array("id" => $category->id, "text" => $category->title);
        }

        return json_encode($categories_dropdown);
    }

    private $cookie_hash_of_store = "";

    private function get_cookie_hash() {
        if ($this->cookie_hash_of_store) {
            return $this->cookie_hash_of_store; //a new visitor gets one hash per request
        }

        helper('cookie');
        $cookie_hash_of_store = get_cookie("cookie_hash_of_store");
        if (!$cookie_hash_of_store) {
            $cookie_hash_of_store = make_random_string();
            set_cookie("cookie_hash_of_store", $cookie_hash_of_store);
        }

        $this->cookie_hash_of_store = $cookie_hash_of_store;
        return $cookie_hash_of_store;
    }

    //options to find the cart items of the current user/visitor
    private function _get_cart_options() {
        return array(
            "created_by" => (isset($this->login_user->id) ? $this->login_user->id : 0),
            "created_by_hash" => $this->get_cookie_hash(),
            "processing" => true
        );
    }

    private function _get_cart_items() {
        return $this->Order_items_model->get_details($this->_get_cart_options())->getResult();
    }

    function item_view() {
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $this->check_access_to_store();

        $view_data = $this->_get_item_view_data($this->request->getPost('id'));
        return $this->template->view('items/view', $view_data);
    }

    /*
     * item details page, used when the store setting shows the details in a page.
     * url: store/item/<slug>/<id>, the slug is only for reading (a wrong or old one still opens the item), store/item/<id> works too
     */
    function item($slug = "", $id = 0) {
        if (!$id) {
            $id = $slug;
        }

        validate_numeric_value($id);
        $this->check_access_to_store();

        $view_data = $this->_get_item_view_data($id);
        $view_data["media"] = \App\Libraries\Item_media::get_media_list($view_data["model_info"]->files);
        $view_data["item_url"] = Store_manager::get_item_url($view_data["model_info"]);

        $view_data["reviews_enabled"] = \App\Libraries\Store_feedback::reviews_enabled();
        $view_data["comments_enabled"] = \App\Libraries\Store_feedback::comments_enabled();
        $view_data["review_summary"] = $view_data["reviews_enabled"] ? model("App\Models\Store_item_reviews_model")->get_summary($id) : null;
        $view_data["comments_count"] = $view_data["comments_enabled"] ? model("App\Models\Store_item_comments_model")->count_comments($id, isset($this->login_user->id) ? $this->login_user->id : 0, \App\Libraries\Store_feedback::is_manager(isset($this->login_user->id) ? $this->login_user : null)) : 0;
        $view_data["cart_items_count"] = count($this->_get_cart_items());

        //Edit item + Store options buttons: staff who can manage items (invoices, estimates or orders)
        $view_data["can_manage_items"] = isset($this->login_user->id) && $this->login_user->user_type === "staff" && (new \App\Libraries\Permission_manager($this))->can_manage_items();

        $this->_prepare_item_page_seo_data($view_data);

        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;
        }

        return $this->template->rander("items/details", $view_data);
    }

    //page title, meta description, canonical url, open graph tags (includes/meta) and product structured data (items/details)
    private function _prepare_item_page_seo_data(&$view_data) {
        $model_info = $view_data["model_info"];

        $description = $model_info->description ? $model_info->description : $model_info->content;
        $description = trim(preg_replace("/\s+/u", " ", html_entity_decode(strip_tags(str_replace("<", " <", (string) $description)), ENT_QUOTES, "UTF-8")));
        if (mb_strlen($description) > 160) {
            $description = rtrim(mb_substr($description, 0, 157)) . "...";
        }

        $image_urls = array();
        foreach ($view_data["media"] as $media) {
            if ($media["type"] === "image") {
                $image_urls[] = $media["url"];
            }
        }

        $view_data["custom_page_title"] = esc($model_info->title);
        $view_data["page_meta"] = array(
            "description" => $description,
            "canonical_url" => $view_data["item_url"],
            "image" => $image_urls ? $image_urls[0] : "",
            "type" => "product"
        );

        //schema.org product, search engines can show the price and rating
        $structured_data = array(
            "@context" => "https://schema.org",
            "@type" => "Product",
            "name" => html_entity_decode($model_info->title, ENT_QUOTES, "UTF-8"),
            "url" => $view_data["item_url"],
            "sku" => (string) $model_info->id
        );

        if ($description) {
            $structured_data["description"] = $description;
        }

        if ($image_urls) {
            $structured_data["image"] = $image_urls;
        }

        if ($model_info->category_title) {
            $structured_data["category"] = $model_info->category_title;
        }

        $structured_data["offers"] = array(
            "@type" => "Offer",
            "url" => $view_data["item_url"],
            "price" => number_format((float) $model_info->rate, 2, ".", ""),
            "priceCurrency" => get_setting("default_currency"),
            "availability" => "https://schema.org/InStock"
        );

        $review_summary = $view_data["review_summary"];
        if ($review_summary && $review_summary["total"]) {
            $structured_data["aggregateRating"] = array(
                "@type" => "AggregateRating",
                "ratingValue" => number_format((float) $review_summary["average"], 1, ".", ""),
                "reviewCount" => (int) $review_summary["total"]
            );
        }

        $view_data["structured_data"] = $structured_data;
    }

    private function _get_item_view_data($id) {
        $model_info = $id ? $this->Items_model->get_details(array_merge(array("id" => $id, "login_user_id" => (isset($this->login_user->id) ? $this->login_user->id : 0), "created_by_hash" => $this->get_cookie_hash()), Store_manager::get_wishlist_query_options()))->getRow() : null;
        if (!$model_info) {
            show_404();
        }

        $this->check_access_to_this_item($model_info);

        $view_data['model_info'] = $model_info;
        $view_data['checkout_fields'] = Store_manager::get_checkout_fields($model_info);

        if (isset($this->login_user->client_id)) {
            $view_data["client_info"] = $this->Clients_model->get_one($this->login_user->client_id);
        }

        $is_admin = isset($this->login_user->is_admin) ? $this->login_user->is_admin : 0;
        $user_type = isset($this->login_user->user_type) ? $this->login_user->user_type : "client";

        $view_data['custom_fields_list'] = $this->Custom_fields_model->get_combined_details("items", $model_info->id, $is_admin, $user_type)->getResult();

        return $view_data;
    }

    //heart on the store cards: signed in client contacts add/remove the item to their wishlist
    function toggle_wishlist() {
        $this->validate_submitted_data(array(
            "item_id" => "required|numeric"
        ));

        $this->check_access_to_store();
        if (!(Store_manager::is_wishlist_enabled() && isset($this->login_user->id) && $this->login_user->user_type === "client")) {
            app_redirect("forbidden");
        }

        $item_id = $this->request->getPost("item_id");
        $item_info = $this->Items_model->get_one($item_id);
        $this->check_access_to_this_item($item_info);

        $is_wishlisted = model("App\Models\Store_item_wishlist_model")->toggle($item_id, $this->login_user->id, $this->login_user->client_id);

        echo json_encode(array(
            "success" => true,
            "wishlisted" => $is_wishlisted,
            "title" => app_lang($is_wishlisted ? "remove_from_wishlist" : "add_to_wishlist")
        ));
    }

    protected function check_access_to_this_item($item_info) {
        if (!($item_info && $item_info->id) || $item_info->deleted) {
            show_404();
        }

        if (!isset($this->login_user->id) || $this->login_user->user_type == "client") {
            //check if the item has the availability to show on client portal
            if (!$item_info->show_in_client_portal) {
                app_redirect("forbidden");
            }
        }
    }

    function add_item_to_cart() {
        $this->check_access_to_store();

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost("id");
        $item_info = $this->Items_model->get_one($id);
        $this->check_access_to_this_item($item_info);

        //validate the buyer inputs (ex: domain name)
        $checkout_fields = Store_manager::get_checkout_fields($item_info);
        $checkout_field_values = Store_manager::prepare_checkout_field_values($item_info, $this->request->getPost("checkout_field"));
        $error = get_array_value($checkout_field_values, "error");
        if ($error) {
            echo json_encode(array("success" => false, 'message' => $error));
            return false;
        }

        //buy now: add the item to the cart and go to the checkout page
        $buy_now = $this->request->getPost("buy_now") ? true : false;
        $redirect_to = $buy_now ? get_uri("store/process_order") : "";

        if (!$checkout_fields) {
            //items without buyer inputs are added once, adding again increases the quantity
            foreach ($this->_get_cart_items() as $cart_item) {
                if ($cart_item->item_id == $id) {
                    //buy now of an item which is in the cart already just opens the checkout
                    if (!$buy_now) {
                        $quantity = Store_manager::get_valid_quantity($cart_item->quantity + 1, $item_info);
                        $save_data = array("quantity" => $quantity, "total" => $cart_item->rate * $quantity);
                        $this->Order_items_model->ci_save($save_data, $cart_item->id);
                    }
                    echo json_encode(array("success" => true, "can_add_again" => false, "redirect_to" => $redirect_to, 'message' => app_lang('record_saved')));
                    return true;
                }
            }
        }

        $order_item_data = Store_manager::prepare_order_item_data_from_item($item_info, get_array_value($checkout_field_values, "values"));
        $order_item_data["created_by"] = isset($this->login_user->id) ? $this->login_user->id : 0;
        $order_item_data["created_by_hash"] = $this->get_cookie_hash();
        $order_item_data["order_id"] = 0;

        //values are cleaned already, keep the json as it is
        $options = $order_item_data["options"];
        $plugin_data = $order_item_data["plugin_data"];
        unset($order_item_data["options"], $order_item_data["plugin_data"]);
        $order_item_data = clean_data($order_item_data);
        $order_item_data["options"] = $options;
        $order_item_data["plugin_data"] = $plugin_data;

        $save_id = $this->Order_items_model->ci_save($order_item_data);

        if ($save_id) {
            echo json_encode(array("success" => true, "can_add_again" => $checkout_fields ? true : false, "redirect_to" => $redirect_to, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    function count_cart_items() {
        $this->check_access_to_store();

        $cart_items_count = count($this->_get_cart_items());

        if ($cart_items_count) {
            echo json_encode(array("success" => true, "cart_items_count" => $cart_items_count));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('no_record_found')));
        }
    }

    function load_cart_items() {
        $this->check_access_to_store();

        $this->_sync_cart_items_with_library();
        $view_data = get_order_making_data(0, $this->get_cookie_hash());

        $view_data["items"] = $this->_get_cart_items();

        $view_data["unpaid_order_invoices"] = array();
        if (isset($this->login_user->client_id)) {
            $view_data["client_info"] = $this->Clients_model->get_one($this->login_user->client_id);
            $view_data["unpaid_order_invoices"] = $this->Orders_model->get_unpaid_order_invoices_of_client($this->login_user->client_id);
        }

        return $this->template->view("items/cart/cart_items_list", $view_data);
    }

    protected function check_access_to_this_order_item($order_item_info) {
        $is_staff = isset($this->login_user->user_type) && $this->login_user->user_type === "staff";

        if ($order_item_info && $order_item_info->id) {
            //item created
            if (!$order_item_info->order_id) {
                //on processing order, check if the item is created by the login user (or by this browser as a guest)
                $is_own_item = (isset($this->login_user->id) && $order_item_info->created_by && $order_item_info->created_by == $this->login_user->id) || (!$order_item_info->created_by && $order_item_info->created_by_hash === $this->get_cookie_hash());
                if (!$is_own_item) {
                    app_redirect("forbidden");
                }
            } else if (!$is_staff) {
                //order created, now only allowed members can access
                app_redirect("forbidden");
            }
        } else if (!$is_staff) {
            //item isn't created, only allowed member can access
            app_redirect("forbidden");
        }
    }

    function delete_cart_item() {
        $this->check_access_to_store();
        $this->validate_submitted_data(array(
            "id" => "required"
        ));

        $order_item_id = $this->request->getPost("id");
        $order_item_info = $this->Order_items_model->get_one($order_item_id);
        $this->check_access_to_this_order_item($order_item_info);

        if ($this->Order_items_model->delete($order_item_id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_deleted'), "cart_total_view" => $this->_get_cart_total_view()));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
        }
    }

    function change_cart_item_quantity($type = "") {
        $this->check_access_to_store();

        if ($type == "input") {
            $this->validate_submitted_data(array(
                "id" => "required"
            ));
        } else {
            $this->validate_submitted_data(array(
                "id" => "required",
                "action" => "required"
            ));
        }

        $id = $this->request->getPost("id");
        $action = $this->request->getPost("action");

        $item_info = $this->Order_items_model->get_one($id);
        $this->check_access_to_this_order_item($item_info);

        if (!$item_info->id || $item_info->deleted) {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
            exit();
        }

        if ($type == "input") {
            $quantity = unformat_currency($this->request->getPost("item_quantity"));
        } else {
            $quantity = $item_info->quantity;
            if ($action == "plus") {
                //plus quantity
                $quantity = $quantity + 1;
            } else if ($action == "minus" && $quantity > 1) {
                //minus quantity
                //shouldn't be less than one
                $quantity = $quantity - 1;
            }
        }

        $library_item_info = $item_info->item_id ? $this->Items_model->get_one($item_info->item_id) : null;
        $quantity = Store_manager::get_valid_quantity($quantity, $library_item_info);
        if (!$quantity) {
            echo json_encode(array("success" => false, 'message' => app_lang('enter_a_number')));
            exit();
        }

        $data = array(
            "quantity" => $quantity,
            "total" => $item_info->rate * $quantity
        );

        $this->Order_items_model->ci_save($data, $item_info->id);

        $options = array("id" => $id);
        $view_data["item"] = $this->Order_items_model->get_details($options)->getRow();

        if (isset($this->login_user->client_id)) {
            $view_data["client_info"] = $this->Clients_model->get_one($this->login_user->client_id);
        }

        echo json_encode(array("success" => true, 'message' => app_lang('record_saved'), "data" => $this->template->view("items/cart/cart_item_data", $view_data), "cart_total_view" => $this->_get_cart_total_view()));
    }

    private function _get_cart_total_view() {
        $view_data = get_order_making_data(0, $this->get_cookie_hash());
        return $this->template->view('items/cart/cart_total_section', $view_data);
    }

    private function check_accept_order_before_login_permission() {
        if (isset($this->login_user->id)) {
            return true;
        } else {
            if (!(get_setting("module_order") && get_setting("visitors_can_see_store_before_login") && get_setting("accept_order_before_login"))) {
                $this->to_process_redirect_to_signin_page();
            }
        }
    }

    function to_process_redirect_to_signin_page() {
        app_redirect('signin?redirect=' . get_uri("store/process_order"));
    }

    //clients and visitors can't order while the checkout is paused (store settings), staff can
    private function _is_checkout_paused() {
        return Store_manager::is_checkout_paused(isset($this->login_user) ? $this->login_user : null);
    }

    private function _show_checkout_paused_page() {
        $view_data = array();
        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;
        }

        return $this->template->rander("orders/checkout_paused", $view_data);
    }

    function process_order() {
        $this->check_access_to_store();
        if ($this->_is_checkout_paused()) {
            return $this->_show_checkout_paused_page();
        }

        $this->check_accept_order_before_login_permission();

        $this->_sync_cart_items_with_library();
        $view_data = get_order_making_data(0, $this->get_cookie_hash());
        $cart_items = $this->_get_cart_items();
        $view_data["cart_items_count"] = count($cart_items);

        $view_data["show_recurring_items_note"] = $this->_show_recurring_items_note($cart_items);

        $view_data['clients_dropdown'] = "";
        if (isset($this->login_user->user_type) && $this->login_user->user_type == "staff") {
            $dropdown_list = new Dropdown_list($this);
            $view_data['clients_dropdown'] = $dropdown_list->get_clients_id_and_text_dropdown();
        }

        if (isset($this->login_user->id)) {
            $view_data["custom_fields"] = $this->Custom_fields_model->get_combined_details("orders", 0, $this->login_user->is_admin, $this->login_user->user_type)->getResult();
        }

        $view_data['companies_dropdown'] = $this->_get_companies_dropdown();

        //payment first: clients confirm the order and pay on this page
        $view_data["checkout_payment_methods"] = array();
        if (isset($this->login_user->user_type) && $this->login_user->user_type === "client" && get_setting("payment_flow") === "payment_order_invoice") {
            $view_data["checkout_payment_methods"] = $this->_get_checkout_payment_methods($view_data["order_total_summary"]->order_total);
        }

        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;
        }

        return $this->template->rander("orders/process_order", $view_data);
    }

    function item_list_data_of_login_user() {
        $this->check_access_to_store();
        $list_data = $this->_get_cart_items();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_order_item_row($data);
        }

        echo json_encode(array("data" => $result));
    }

    /* load item modal */

    //clients and visitors add items from the store only, the checkout page can't add or edit items
    private function _access_only_staff_to_edit_order_items() {
        if (!(isset($this->login_user->user_type) && $this->login_user->user_type === "staff")) {
            app_redirect("forbidden");
        }
    }

    function item_modal_form() {
        $this->check_access_to_store();
        $this->_access_only_staff_to_edit_order_items();
        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        $id = $this->request->getPost('id');
        $model_info = $this->Order_items_model->get_one($id);
        if ($id) { //check permission only for existing item
            $this->check_access_to_this_order_item($model_info);
        }

        $view_data['model_info'] = $model_info;
        $view_data['order_id'] = clean_key_value($this->request->getPost('order_id'));

        return $this->template->view('orders/item_modal_form', $view_data);
    }

    /* add or edit an order item */

    function save_item() {
        $this->check_access_to_store();
        $this->_access_only_staff_to_edit_order_items();
        $this->validate_submitted_data(array(
            "id" => "numeric",
            "item_id" => "numeric",
            "order_id" => "numeric"
        ));

        $id = $this->request->getPost('id');
        $item_id = $this->request->getPost("item_id");

        $library_item_info = null;
        if ($id) { //item added to order items
            $item_info = $this->Order_items_model->get_one($id);
            $this->check_access_to_this_order_item($item_info);
            if ($item_info->item_id) {
                $library_item_info = $this->Items_model->get_one($item_info->item_id);
            }
        } else if ($item_id) { //item not added to order items yet
            $item_info = $this->Items_model->get_one($item_id);
            $this->check_access_to_this_item($item_info);
            $library_item_info = $item_info;
        } else {
            //team members can add custom items
            $item_info = $this->Order_items_model->get_one(0);
        }

        $quantity = Store_manager::get_valid_quantity(unformat_currency($this->request->getPost('order_item_quantity')), null, true);
        if (!$quantity) {
            echo json_encode(array("success" => false, 'message' => app_lang('enter_a_number')));
            return false;
        }

        $order_item_data = array(
            "description" => $this->request->getPost('order_item_description'),
            "quantity" => $quantity,
            "item_id" => isset($item_info->item_id) ? $item_info->item_id : ($item_id ? $item_id : 0)
        );

        $plugin_data = null;
        if (!$id) {
            $order_item_data["created_by"] = isset($this->login_user->id) ? $this->login_user->id : 0;
            $order_item_data["created_by_hash"] = $this->get_cookie_hash();

            if ($library_item_info && $library_item_info->id) {
                //keep the billing cycle and plugin data of the library item
                $item_defaults = Store_manager::prepare_order_item_data_from_item($library_item_info);
                foreach (array("recurring", "repeat_every", "repeat_type", "no_of_cycles") as $field) {
                    $order_item_data[$field] = $item_defaults[$field];
                }
                $plugin_data = $item_defaults["plugin_data"];
            }
        }

        //team members could change terms
        $rate = unformat_currency($this->request->getPost('order_item_rate'));
        $order_item_data["title"] = $this->request->getPost('order_item_title');
        $order_item_data["unit_type"] = $this->request->getPost('order_unit_type');
        $order_item_data["rate"] = $rate;
        $order_item_data["total"] = $rate * $quantity;

        if ($this->request->getPost('has_delivery_note')) {
            $order_item_data["delivery_note"] = $this->request->getPost('order_item_delivery_note');
        }

        $order_id = $this->request->getPost("order_id");
        if ($order_id) { //order created already, add order id
            $order_item_data["order_id"] = $order_id;
        } else if (!$id) {
            $order_item_data["order_id"] = 0;
        }

        $order_item_data = clean_data($order_item_data);
        if (!is_null($plugin_data)) {
            $order_item_data["plugin_data"] = $plugin_data; //cleaned json
        }

        $order_item_id = $this->Order_items_model->ci_save($order_item_data, $id);
        if ($order_item_id) {

            //check if the add_new_item flag is on, if so, add the item to libary. 
            $add_new_item_to_library = $this->request->getPost('add_new_item_to_library');
            if ($add_new_item_to_library) {
                $library_item_data = array(
                    "title" => $this->request->getPost('order_item_title'),
                    "description" => $this->request->getPost('order_item_description'),
                    "unit_type" => $this->request->getPost('order_unit_type'),
                    "rate" => unformat_currency($this->request->getPost('order_item_rate'))
                );
                $library_item_data = clean_data($library_item_data);

                $this->Items_model->ci_save($library_item_data);
            }

            $options = array("id" => $order_item_id);
            $item_info = $this->Order_items_model->get_details($options)->getRow();

            echo json_encode(array("success" => true, "order_id" => $item_info->order_id, "data" => $this->_make_order_item_row($item_info), "order_total_view" => $this->_get_order_total_view($item_info->order_id), 'id' => $order_item_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    //update the sort value for order item
    function update_item_sort_values($id = 0) {
        $this->check_access_to_store();
        $sort_values = $this->request->getPost("sort_values");
        if ($sort_values) {

            //extract the values from the comma separated string
            $sort_array = explode(",", $sort_values);

            //update the value in db
            foreach ($sort_array as $value) {
                $sort_item = explode("-", $value); //extract id and sort value

                $id = get_array_value($sort_item, 0);
                validate_numeric_value($id);

                $sort = get_array_value($sort_item, 1);
                validate_numeric_value($sort);

                $this->check_access_to_this_order_item($this->Order_items_model->get_one($id));

                $data = array("sort" => $sort);
                $data = clean_data($data);

                $this->Order_items_model->ci_save($data, $id);
            }
        }
    }

    /* delete or undo an order item */

    function delete_item() {
        $this->check_access_to_store();
        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');
        $order_item_info = $this->Order_items_model->get_one($id);
        $this->check_access_to_this_order_item($order_item_info);

        if ($this->request->getPost('undo')) {
            if ($this->Order_items_model->delete($id, true)) {
                $options = array("id" => $id);
                $item_info = $this->Order_items_model->get_details($options)->getRow();
                echo json_encode(array("success" => true, "order_id" => $item_info->order_id, "data" => $this->_make_order_item_row($item_info), "order_total_view" => $this->_get_order_total_view($item_info->order_id), "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        } else {
            if ($this->Order_items_model->delete($id)) {
                $item_info = $this->Order_items_model->get_one($id);
                echo json_encode(array("success" => true, "order_id" => $item_info->order_id, "order_total_view" => $this->_get_order_total_view($item_info->order_id), 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    /* order total section */

    private function _get_order_total_view($order_id = 0) {
        if ($order_id) {
            $view_data["order_total_summary"] = $this->Orders_model->get_order_total_summary($order_id);
            $view_data["order_id"] = $order_id;
            return $this->template->view('orders/order_total_section', $view_data);
        } else {
            $view_data = get_order_making_data(0, $this->get_cookie_hash());
            $view_data["show_recurring_items_note"] = $this->_show_recurring_items_note($this->_get_cart_items());
            return $this->template->view('orders/processing_order_total_section', $view_data);
        }
    }

    //clients pay the first period of recurring cart items now, the next periods come from the subscription
    private function _show_recurring_items_note($cart_items) {
        if (isset($this->login_user->user_type) && $this->login_user->user_type === "staff") {
            return false;
        }

        foreach ($cart_items as $cart_item) {
            if (Store_manager::get_billing_cycle_text($cart_item)) {
                return true;
            }
        }

        return false;
    }

    function place_order() {
        $this->check_access_to_store();
        if ($this->_is_checkout_paused()) {
            echo json_encode(array("success" => false, 'message' => Store_manager::get_checkout_paused_message()));
            exit;
        }

        $this->check_accept_order_before_login_permission();

        $order_items = $this->_get_cart_items();
        if (!$order_items) {
            echo json_encode(array("success" => false, 'message' => app_lang('no_items_text')));
            exit;
        }

        $this->_validate_cart_items_before_order($order_items);
        $order_items = $this->_get_cart_items(); //prices might be updated

        if (isset($this->login_user->id)) {
            if ($this->login_user->user_type == "client") {

                if (get_setting("payment_flow") === "payment_order_invoice") {
                    $this->_process_payment_before_order($order_items);
                }

                $client_id = $this->login_user->client_id;
            } else {
                $client_id = $this->request->getPost("client_id");
                $this->validate_submitted_data(array(
                    "client_id" => "required|numeric"
                ));
            }
            $created_by = $this->login_user->id;
        } else {
            //check if there reCaptcha is enabled
            //if reCaptcha is enabled, check the validation
            $ReCAPTCHA = new ReCAPTCHA();
            $ReCAPTCHA->validate_recaptcha();

            //visitors create an account with the order, limit it per IP address (fake accounts/orders)
            if (!Request_limiter::hit_and_check("store_visitor_order", "ip", Request_limiter::get_ip_address(), 10, 3600)) {
                echo json_encode(array("success" => false, 'message' => Request_limiter::get_blocked_message()));
                exit;
            }

            $client_data = $this->create_new_client();
            $client_id = get_array_value($client_data, "client_id");
            $created_by = get_array_value($client_data, "client_contact_id");
        }

        $note_enabled = Store_manager::is_order_note_enabled($this->login_user);
        $target_path = get_setting("timeline_file_path");
        $files_data = $note_enabled ? move_files_from_temp_dir_to_permanent_dir($target_path, "order") : serialize(array());

        $order_data = array(
            "client_id" => $client_id,
            "order_date" => get_today_date(),
            "note" => $note_enabled ? $this->request->getPost('order_note') : "",
            "created_by" => $created_by,
            "status_id" => $this->Order_status_model->get_first_status(),
            "tax_id" => get_setting('order_tax_id') ? get_setting('order_tax_id') : 0,
            "tax_id2" => get_setting('order_tax_id2') ? get_setting('order_tax_id2') : 0,
            "company_id" => $this->_get_order_company_id(),
            "created_by_hash" => $this->get_cookie_hash()
        );

        $order_data["files"] = $files_data;

        $order_data = array_merge($order_data, get_next_display_id("order"));

        $order_data = clean_data($order_data);

        $order_id = $this->Orders_model->ci_save($order_data);

        if ($order_id) {
            if (isset($this->login_user->id)) {
                //custom fields is only available for logged in users
                save_custom_fields("orders", $order_id, $this->login_user->is_admin, $this->login_user->user_type);
            }

            //save items to this order
            foreach ($order_items as $order_item) {
                $order_item_data = array("order_id" => $order_id);
                $this->Order_items_model->ci_save($order_item_data, $order_item->id);
            }

            $redirect_to = "";
            if (isset($this->login_user->id) && $this->login_user->user_type == "staff") {
                $redirect_to = get_uri("orders/view/$order_id");
            } else {
                if (get_setting("payment_flow") === "order_invoice_payment") {
                    $invoice_info = $this->Invoices_model->get_one_where(array("order_id" => $order_id, "deleted" => 0));
                    if ($invoice_info->id) {
                        $invoice_id = $invoice_info->id;
                    } else { //create invoice
                        $invoice_id = create_invoice_from_order($order_id);
                    }

                    $redirect_to = get_uri("invoices/preview/$invoice_id");
                } else {
                    $redirect_to = get_uri("store/order_preview/$order_id");
                }
            }

            //free orders (ex: free downloads) don't need any payment
            $order_total_summary = $this->Orders_model->get_order_total_summary($order_id);
            if ($order_total_summary->order_total <= 0) {
                \App\Libraries\Activity_log_tracker::run_as_app(function () use ($order_id) {
                    return Store_manager::release_order($order_id);
                });
            }

            //send notification
            log_notification("new_order_received", array("order_id" => $order_id));

            echo json_encode(array("success" => true, "redirect_to" => $redirect_to, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    //only staff choose the company of an order (the field is shown to them only)
    private function _get_order_company_id() {
        $company_id = $this->request->getPost('company_id');
        if (isset($this->login_user->user_type) && $this->login_user->user_type === "staff" && $company_id && is_numeric($company_id)) {
            $company_info = model('App\Models\Company_model')->get_one($company_id);
            if ($company_info && $company_info->id && !$company_info->deleted) {
                return $company_info->id;
            }
        }

        return get_default_company_id();
    }

    //cart items of clients/visitors should be available in the store and use the current price
    private function _validate_cart_items_before_order($order_items) {
        if (isset($this->login_user->user_type) && $this->login_user->user_type === "staff") {
            return true;
        }

        foreach ($order_items as $order_item) {
            $item_info = $this->Items_model->get_one($order_item->item_id);
            if (!$item_info->id || $item_info->deleted || !$item_info->show_in_client_portal) {
                echo json_encode(array("success" => false, 'message' => app_lang("store_item_not_available") . " " . $order_item->title));
                exit;
            }

            $this->_sync_cart_item_with_library_item($order_item, $item_info);
        }
    }

    //cart items keep a copy of the item, update it when the item is changed in the library (price, quantity rule, billing cycle)
    private function _sync_cart_item_with_library_item($order_item, $item_info) {
        $quantity = Store_manager::get_valid_quantity($order_item->quantity, $item_info);
        if (!$quantity) {
            $quantity = 1;
        }

        $item_defaults = Store_manager::prepare_order_item_data_from_item($item_info, Store_manager::get_options_array($order_item->options), $quantity);
        $save_data = array();
        foreach (array("rate", "quantity", "total", "recurring", "repeat_every", "repeat_type", "no_of_cycles", "plugin_data") as $field) {
            if ((string) $order_item->$field !== (string) $item_defaults[$field]) {
                $save_data[$field] = $item_defaults[$field];
            }
        }

        if ($save_data) {
            $this->Order_items_model->ci_save($save_data, $order_item->id);
        }
    }

    private function _sync_cart_items_with_library() {
        if (isset($this->login_user->user_type) && $this->login_user->user_type === "staff") {
            return false;
        }

        foreach ($this->_get_cart_items() as $order_item) {
            if (!$order_item->item_id) {
                continue;
            }

            $item_info = $this->Items_model->get_one($order_item->item_id);
            if ($item_info->id && !$item_info->deleted) {
                $this->_sync_cart_item_with_library_item($order_item, $item_info);
            }
        }
    }

    private function check_access_to_this_order($order_data) {
        //check for valid order
        if (!$order_data) {
            show_404();
        }

        //check for security
        $order_info = get_array_value($order_data, "order_info");
        if (isset($this->login_user->id)) {
            if ($this->login_user->user_type == "client") {
                if ($this->login_user->client_id != $order_info->client_id) {
                    app_redirect("forbidden");
                }
            }
        } else {
            //check with the current hash and order hash
            if ($this->get_cookie_hash() != $order_info->created_by_hash) {
                app_redirect("forbidden");
            }
        }
    }

    function order_preview($order_id = 0) {
        $this->check_access_to_store();

        if (!$order_id) {
            show_404();
        }

        validate_numeric_value($order_id);
        $view_data = get_order_making_data($order_id);
        $this->check_access_to_this_order($view_data);

        $view_data['order_info'] = get_array_value($view_data, "order_info");
        $view_data['order_preview'] = prepare_order_pdf($view_data, "html");
        $view_data['show_close_preview'] = true;
        $view_data['order_id'] = $order_id;
        $view_data['public_user_hash'] = $this->get_cookie_hash();

        $order_info = $view_data['order_info'];
        $view_data['deliverables'] = $order_info->delivered_at ? Store_manager::get_deliverables($order_id) : array();
        $view_data['has_pending_deliverables'] = !$order_info->delivered_at && count(Store_manager::get_deliverables($order_id));

        //invoices and payments of the order are shown only to the users who can view the invoices of this client
        $view_data['can_view_order_invoices'] = isset($this->login_user->id) && $this->can_view_invoices(0, $order_info->client_id);

        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;
        }

        return $this->template->rander("orders/order_preview", $view_data);
    }

    //download a delivery file of a purchased item, available after the order is released
    function download_delivery_file($order_item_id = 0, $file_index = 0) {
        validate_numeric_value($order_item_id);
        validate_numeric_value($file_index);
        $this->check_access_to_store();

        $order_item_info = $this->Order_items_model->get_one($order_item_id);
        if (!($order_item_info->id && $order_item_info->order_id && !$order_item_info->deleted && $order_item_info->item_id)) {
            show_404();
        }

        $order_data = get_order_making_data($order_item_info->order_id);
        $this->check_access_to_this_order($order_data);

        $order_info = get_array_value($order_data, "order_info");
        $is_staff = isset($this->login_user->user_type) && $this->login_user->user_type === "staff";
        if (!$is_staff && !($order_info->delivered_at && Store_manager::is_order_item_delivery_available($order_item_info))) {
            app_redirect("forbidden");
        }

        $item_info = $this->Items_model->get_one($order_item_info->item_id);
        $files = $item_info->delivery_files ? @unserialize($item_info->delivery_files) : array();
        $file = is_array($files) ? get_array_value($files, $file_index) : null;
        if (!$file) {
            show_404();
        }

        //plugins can track the downloads of the buyers (ex: a license is used once its product is downloaded)
        if (!$is_staff) {
            app_hooks()->do_action("app_hook_store_delivery_file_downloaded", array("order_item" => $order_item_info, "order_info" => $order_info, "file" => $file));
        }

        return $this->download_app_files(get_setting("timeline_file_path"), serialize(array($file)));
    }

    //staff with store access check the delivery files of an item without an order (ex: download button of a license plugin on the item page)
    function download_item_delivery_file($item_id = 0, $file_index = 0) {
        validate_numeric_value($item_id);
        validate_numeric_value($file_index);
        $this->check_access_to_store();

        if (!(isset($this->login_user->user_type) && $this->login_user->user_type === "staff")) {
            app_redirect("forbidden");
        }

        $item_info = $this->Items_model->get_one($item_id);
        if (!($item_info->id && !$item_info->deleted)) {
            show_404();
        }

        $files = $item_info->delivery_files ? @unserialize($item_info->delivery_files) : array();
        $file = is_array($files) ? get_array_value($files, $file_index) : null;
        if (!$file) {
            show_404();
        }

        return $this->download_app_files(get_setting("timeline_file_path"), serialize(array($file)));
    }

    private function create_new_client() {
        $this->validate_submitted_data(array(
            "email" => "required|valid_email|max_length[100]",
            "first_name" => "required|max_length[100]",
            "last_name" => "max_length[100]",
            "company_name" => "max_length[150]",
            "password" => "required|min_length[6]"
        ));

        $account_type = $this->request->getPost("account_type");
        if (!in_array($account_type, array("organization", "person"))) {
            $account_type = "person";
        }

        //match with the existing email
        $email = trim($this->request->getPost('email'));
        $user_info = $this->Users_model->get_one_where_bound(array("email" => $email, "deleted" => 0));

        if ($user_info->id) {
            //an user is already exists, ask user to login
            echo json_encode(array("success" => false, 'message' => app_lang("account_already_exists_for_your_mail") . " " . anchor(get_uri("store/to_process_redirect_to_signin_page"), app_lang("signin"))));
            exit();
        }

        $company_name = $this->request->getPost('company_name');

        //check duplicate company name, if found then show an error message
        if (get_setting("disallow_duplicate_client_company_name") == "1" && $this->Clients_model->is_duplicate_company_name($company_name)) {
            echo json_encode(array("success" => false, 'message' => app_lang("account_already_exists_for_your_company_name") . " " . anchor(get_uri("store/to_process_redirect_to_signin_page"), app_lang('signin'), array("class" => "text-white strong"))));
            return false;
        }

        $now = get_current_utc_time();

        //create a new client
        $client_data = array(
            "company_name" => $company_name ? $company_name : $this->request->getPost('first_name') . " " . $this->request->getPost('last_name'),
            "type" => $account_type,
            "created_date" => $now,
            "created_by" => 1, //add default admin
            "owner_id" => 1, //add default admin
        );

        $client_data = clean_data($client_data);
        $client_id = $this->Clients_model->ci_save($client_data);
        if (!$client_id) {
            show_404();
        }

        //client created, now create the client contact
        $first_name = $this->request->getPost('first_name');
        $last_name = $this->request->getPost('last_name');
        $password = $this->request->getPost('password');
        $password = clean_data($password);

        $client_contact_data = array(
            "first_name" => $first_name,
            "last_name" => $last_name,
            "client_id" => $client_id,
            "user_type" => "client",
            "email" => $email,
            "created_at" => $now,
            "is_primary_contact" => 1,
            "password" => password_hash($password, PASSWORD_DEFAULT),
            "client_permissions" => "all"
        );

        $client_contact_data = clean_data($client_contact_data);
        $client_contact_id = $this->Users_model->ci_save($client_contact_data);

        log_notification("client_signup", array("client_id" => $client_id), $client_contact_id);

        //send welcome email
        $email_template = $this->Email_templates_model->get_final_template("new_client_greetings"); //use default template since creating new client

        $parser_data["SIGNATURE"] = $email_template->signature;
        $parser_data["CONTACT_FIRST_NAME"] = get_array_value($client_contact_data, "first_name");
        $parser_data["CONTACT_LAST_NAME"] = get_array_value($client_contact_data, "last_name");

        $Company_model = model('App\Models\Company_model');
        $company_info = $Company_model->get_one_where(array("is_default" => true));
        $parser_data["COMPANY_NAME"] = $company_info->name;

        $parser_data["DASHBOARD_URL"] = base_url();
        $parser_data["LOGO_URL"] = get_logo_url();

        $message = $this->parser->setData($parser_data)->renderString($email_template->message);
        send_app_mail($email, $email_template->subject, $message, array("email_log" => array("context" => "client_contact", "context_id" => $client_contact_id, "template_name" => "new_client_greetings")));

        return array("client_id" => $client_id, "client_contact_id" => $client_contact_id);
    }

    private function _process_payment_before_order($order_items) {
        //the payment starts from the checkout page ("Confirm and pay with X")
        $payment_method_id = (int) $this->request->getPost("payment_method_id");
        if (!$payment_method_id) {
            echo json_encode(array("success" => false, 'message' => app_lang('no_online_payment_method_available')));
            exit;
        }

        // save order info to verification table temporarily
        // check if there is any existing hash for the user
        // if exists, use that instead of creating a new one
        $existing_verification_id = 0;
        $existing_verification_params = array();
        $order_payment_hash = get_setting("user_" . $this->login_user->id . "_order_payment_hash");
        if ($order_payment_hash) {

            $options = array("code" => $order_payment_hash, "type" => "invoice_payment");
            $verification_info = $this->Verification_model->get_details($options)->getRow();
            if ($verification_info && $verification_info->id) {
                $existing_verification_id = $verification_info->id;
                $existing_verification_params = unserialize($verification_info->params);
            }
        }

        $note_enabled = Store_manager::is_order_note_enabled($this->login_user);
        $target_path = get_setting("timeline_file_path");
        $files_data = $note_enabled ? move_files_from_temp_dir_to_permanent_dir($target_path, "order") : serialize(array());
        if ($note_enabled && !unserialize($files_data) && get_array_value($existing_verification_params, "files")) {
            $files_data = get_array_value($existing_verification_params, "files"); //keep the files of previous attempt
        }

        // the cart items stay in the cart until the payment is completed,
        // so the client can go back and change the cart before paying.
        // the snapshot is used to create the order after the payment.
        $order_items_snapshot = array();
        foreach ($order_items as $order_item) {
            $order_items_snapshot[] = array(
                "id" => $order_item->id,
                "title" => $order_item->title,
                "description" => $order_item->description,
                "quantity" => $order_item->quantity,
                "unit_type" => $order_item->unit_type,
                "rate" => $order_item->rate,
                "total" => $order_item->total,
                "item_id" => $order_item->item_id,
                "sort" => $order_item->sort,
                "options" => $order_item->options,
                "recurring" => $order_item->recurring,
                "repeat_every" => $order_item->repeat_every,
                "repeat_type" => $order_item->repeat_type,
                "no_of_cycles" => $order_item->no_of_cycles,
                "plugin_data" => $order_item->plugin_data
            );
        }

        $verification_params = array(
            "order_items" => $order_items_snapshot,
            "order_note" => $note_enabled ? $this->request->getPost('order_note') : "",
            "client_id" => $this->login_user->client_id,
            "client_contact_id" => $this->login_user->id,
            "tax_id" => get_setting('order_tax_id') ? get_setting('order_tax_id') : 0,
            "tax_id2" => get_setting('order_tax_id2') ? get_setting('order_tax_id2') : 0,
            "created_by_hash" => $this->get_cookie_hash(),
            "files" => $files_data
        );

        // save custom fields
        // store the post data to verification params
        $custom_field_values = array();
        $custom_fields = $this->Custom_fields_model->get_combined_details("orders", 0, 0, "client")->getResult();

        foreach ($custom_fields as $field) {
            $field_name = "custom_field_" . $field->id;

            //save only submitted fields
            if (array_key_exists($field_name, $_POST)) {
                $value = $this->request->getPost($field_name);
                $custom_field_values[$field_name] = $value;
            }
        }

        $verification_params['custom_field_values'] = $custom_field_values;

        $verification_data = array(
            "params" => serialize($verification_params)
        );

        if (!$existing_verification_id) {
            $order_payment_hash = make_random_string();
            $verification_data["type"] = "invoice_payment";
            $verification_data["code"] = $order_payment_hash;

            // save the code to settings
            $this->Settings_model->save_setting("user_" . $this->login_user->id . "_order_payment_hash", $order_payment_hash, "user");
        }

        $this->Verification_model->ci_save($verification_data, $existing_verification_id);

        $this->_start_order_payment($order_payment_hash, $payment_method_id);
    }

    private function _start_order_payment($order_payment_hash, $payment_method_id) {
        $Payment_processor = new Payment_processor($this);
        try {
            //returns checkout_url (redirect) or checkout_form (a form to post to the gateway, ex: paytm)
            $result = $Payment_processor->start_online_payment_from_request($this->login_user->id, array(
                "invoice_id" => 0,
                "subscription_id" => 0,
                "verification_code" => $order_payment_hash,
                "payment_method_id" => $payment_method_id
            ));
        } catch (\Exception $ex) {
            log_message("error", "Online payment: " . $ex->getMessage());
            $result = array("success" => false);
        }

        if (get_array_value($result, "success")) {
            unset($result["payment_verification_code"]);
            echo json_encode($result);
        } else {
            echo json_encode(array("success" => false, "message" => get_array_value($result, "message") ? get_array_value($result, "message") : app_lang("error_occurred")));
        }
        exit;
    }

    //online payment methods that can be paid from the checkout page (payment first flow)
    //methods without a gateway (plugin buttons of app_hook_invoice_payment_extension) need a saved order, they are for invoices only
    private function _get_checkout_payment_methods($order_total) {
        $payment_methods = array();
        foreach ($this->Payment_methods_model->get_available_online_payment_methods() as $payment_method) {
            if ($order_total >= get_array_value($payment_method, "minimum_payment_amount") && Payment_registry::get_gateway((object) $payment_method)) {
                $payment_methods[] = $payment_method;
            }
        }

        return $payment_methods;
    }

    //the payment page was merged into the checkout page, old links and gateway returns of older payments come here
    function process_payment() {
        app_redirect("store/process_order");
    }
}

/* End of file Store.php */
/* Location: ./app/Controllers/Store.php */