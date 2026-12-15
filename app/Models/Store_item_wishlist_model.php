<?php

namespace App\Models;

//store items marked with the heart by client contacts, one row per item per user (no soft delete, removing = row deleted)
class Store_item_wishlist_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'store_item_wishlist';
        parent::__construct($this->table);
    }

    function is_wishlisted($item_id, $user_id) {
        $item_id = (int) $item_id;
        $user_id = (int) $user_id;
        if (!$item_id || !$user_id) {
            return false;
        }

        return $this->db->table($this->db->prefixTable('store_item_wishlist'))->where(array("item_id" => $item_id, "user_id" => $user_id))->countAllResults() ? true : false;
    }

    //add or remove the item, returns true when the item is in the wishlist now
    function toggle($item_id, $user_id, $client_id = 0) {
        $item_id = (int) $item_id;
        $user_id = (int) $user_id;
        $builder = $this->db->table($this->db->prefixTable('store_item_wishlist'));

        if ($this->is_wishlisted($item_id, $user_id)) {
            $builder->where(array("item_id" => $item_id, "user_id" => $user_id))->delete();
            return false;
        }

        $builder->insert(array(
            "item_id" => $item_id,
            "user_id" => $user_id,
            "client_id" => (int) $client_id,
            "created_at" => get_current_utc_time()
        ));
        return true;
    }

    function count_of_item($item_id) {
        return $this->db->table($this->db->prefixTable('store_item_wishlist'))->where("item_id", (int) $item_id)->countAllResults();
    }

    //wishlist items of a user that are still available in the store, last marked first (client dashboard widget)
    function get_items_of_user($user_id, $limit = 6) {
        $wishlist_table = $this->db->prefixTable('store_item_wishlist');
        $items_table = $this->db->prefixTable('items');
        $user_id = (int) $user_id;
        $limit = (int) $limit;

        $sql = "SELECT $items_table.*
        FROM $wishlist_table
        INNER JOIN $items_table ON $items_table.id=$wishlist_table.item_id
        WHERE $wishlist_table.user_id=$user_id AND $items_table.deleted=0 AND $items_table.show_in_client_portal=1
        ORDER BY $wishlist_table.created_at DESC, $wishlist_table.id DESC
        LIMIT $limit";

        return $this->db->query($sql);
    }
}
