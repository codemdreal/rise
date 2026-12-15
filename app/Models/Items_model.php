<?php

namespace App\Models;

class Items_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'items';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $items_table = $this->db->prefixTable('items');
        $order_items_table = $this->db->prefixTable('order_items');
        $item_categories_table = $this->db->prefixTable('item_categories');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $items_table.id=$id";
        }

        //only these items, in the given order (store featured items)
        $item_ids = get_array_value($options, "item_ids");
        $item_ids_list = "";
        if (is_array($item_ids)) {
            $item_ids_list = implode(",", array_filter(array_map("intval", $item_ids)));
            $where .= " AND $items_table.id IN(" . ($item_ids_list ? $item_ids_list : "0") . ")";
        }

        $search = $this->_get_clean_text_value($options, "search", true);
        if ($search) {
            $where .= " AND ($items_table.title LIKE '%$search%' ESCAPE '!' OR $items_table.description LIKE '%$search%' ESCAPE '!')";
        }

        $show_in_client_portal = $this->_get_clean_value($options, "show_in_client_portal");
        if ($show_in_client_portal) {
            $where .= " AND $items_table.show_in_client_portal=1";
        }

        //available in the store (client portal) or not, for the staff items list
        $store_status = $this->_get_clean_value($options, "store_status");
        if ($store_status === "available") {
            $where .= " AND $items_table.show_in_client_portal=1";
        } else if ($store_status === "not_available") {
            $where .= " AND $items_table.show_in_client_portal=0";
        }

        $category_id = $this->_get_clean_value($options, "category_id");
        if ($category_id) {
            $where .= " AND $items_table.category_id=$category_id";
        }

        $extra_select = "";
        $login_user_id = $this->_get_clean_value($options, "login_user_id");
        $created_by_hash = $this->_get_clean_value($options, "created_by_hash");
        if ($login_user_id || $created_by_hash) {

            $extra_where = "";
            if ($login_user_id) {
                $extra_where = " AND $order_items_table.created_by=$login_user_id ";
            } else if ($created_by_hash) {
                $extra_where = " AND $order_items_table.created_by=0 AND $order_items_table.created_by_hash='$created_by_hash' ";
            }

            if ($login_user_id && $created_by_hash) {
                $extra_where = " AND ($order_items_table.created_by=$login_user_id OR ($order_items_table.created_by=0 AND $order_items_table.created_by_hash='$created_by_hash')) ";
            }

            $extra_select = ", (SELECT COUNT($order_items_table.id) FROM $order_items_table WHERE $order_items_table.deleted=0 AND $order_items_table.order_id=0 AND $order_items_table.item_id=$items_table.id $extra_where ) AS added_to_cart";
        }

        //average rating and number of reviews (store grid)
        if (get_array_value($options, "with_review_summary")) {
            $reviews_table = $this->db->prefixTable('store_item_reviews');
            $extra_select .= ", (SELECT AVG($reviews_table.rating) FROM $reviews_table WHERE $reviews_table.deleted=0 AND $reviews_table.item_id=$items_table.id) AS review_average";
            $extra_select .= ", (SELECT COUNT($reviews_table.id) FROM $reviews_table WHERE $reviews_table.deleted=0 AND $reviews_table.item_id=$items_table.id) AS review_count";
        }

        //sold quantity of the item in released (paid and delivered) orders (store)
        if (get_array_value($options, "with_sales_count")) {
            $extra_select .= ", (" . $this->_get_sales_count_query($items_table . ".id") . ") AS sales_count";
        }

        //store wishlist: number of users who marked the item (managers) and if this user marked it (client contacts)
        $wishlist_table = $this->db->prefixTable('store_item_wishlist');
        if (get_array_value($options, "with_wishlist_count")) {
            $extra_select .= ", (SELECT COUNT($wishlist_table.id) FROM $wishlist_table WHERE $wishlist_table.item_id=$items_table.id) AS wishlist_count";
        }

        $wishlist_user_id = $this->_get_clean_value($options, "wishlist_user_id");
        if ($wishlist_user_id) {
            $extra_select .= ", (SELECT COUNT($wishlist_table.id) FROM $wishlist_table WHERE $wishlist_table.item_id=$items_table.id AND $wishlist_table.user_id=$wishlist_user_id) AS is_wishlisted";
        }

        $limit_query = "";
        $limit = $this->_get_clean_value($options, "limit");
        if ($limit) {
            $offset = $this->_get_clean_value($options, "offset");
            $limit_query = "LIMIT $offset, $limit";
        }

        //prepare custom fild binding query
        $custom_fields = get_array_value($options, "custom_fields");
        $custom_field_filter = get_array_value($options, "custom_field_filter");
        $custom_field_query_info = $this->prepare_custom_field_query_string("items", $custom_fields, $items_table, $custom_field_filter);
        $select_custom_fieds = get_array_value($custom_field_query_info, "select_string");
        $join_custom_fieds = get_array_value($custom_field_query_info, "join_string");
        $custom_fields_where = get_array_value($custom_field_query_info, "where_string");

        //store page sections: categories by their sort value, items without a (live) category at the end
        $order_by = "$items_table.title ASC";
        if (get_array_value($options, "group_by_category")) {
            $extra_select .= ", IF($item_categories_table.deleted=0, $items_table.category_id, 0) AS group_category_id";
            $order_by = "($item_categories_table.id IS NULL OR $item_categories_table.deleted=1) ASC, $item_categories_table.sort ASC, $item_categories_table.title ASC, $item_categories_table.id ASC, $order_by";
        } else if ($item_ids_list) {
            $order_by = "FIELD($items_table.id, $item_ids_list)";
        }

        $sql = "SELECT $items_table.*, $item_categories_table.title as category_title $extra_select $select_custom_fieds
        FROM $items_table
        LEFT JOIN $item_categories_table ON $item_categories_table.id= $items_table.category_id
        $join_custom_fieds
        WHERE $items_table.deleted=0 $where $custom_fields_where
        ORDER BY $order_by
        $limit_query";

        return $this->db->query($sql);
    }

    function get_sales_count($item_id) {
        $item_id = (int) $item_id;
        $row = $this->db->query("SELECT (" . $this->_get_sales_count_query($item_id) . ") AS sales_count")->getRow();
        return $row ? (int) round($row->sales_count) : 0;
    }

    //$item_id_sql is a clean number or a column name
    private function _get_sales_count_query($item_id_sql) {
        $order_items_table = $this->db->prefixTable('order_items');
        $orders_table = $this->db->prefixTable('orders');

        return "SELECT IFNULL(SUM($order_items_table.quantity), 0) FROM $order_items_table
            INNER JOIN $orders_table ON $orders_table.id=$order_items_table.order_id
            WHERE $order_items_table.deleted=0 AND $order_items_table.item_id=$item_id_sql AND $orders_table.deleted=0 AND $orders_table.delivered_at IS NOT NULL";
    }
}
