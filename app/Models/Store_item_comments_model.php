<?php

namespace App\Models;

//comment threads of store items: parent_id 0 = thread, other rows are the messages of the thread
//hidden=1: hidden from the public by a store manager, only managers and the writer see it (a hidden thread hides its messages too)
class Store_item_comments_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'store_item_comments';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $comments_table = $this->db->prefixTable('store_item_comments');
        $users_table = $this->db->prefixTable('users');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $comments_table.id=$id";
        }

        $item_id = $this->_get_clean_value($options, "item_id");
        if ($item_id) {
            $where .= " AND $comments_table.item_id=$item_id";
        }

        $parent_id = $this->_get_clean_value($options, "parent_id");
        if ($parent_id !== null && $parent_id !== "") {
            $where .= " AND $comments_table.parent_id=$parent_id";
        }

        $parent_ids = $this->_get_clean_value($options, "parent_ids");
        if ($parent_ids) {
            $where .= " AND $comments_table.parent_id IN($parent_ids)";
        }

        //hide the hidden comments of others (managers pass show_hidden)
        if (!get_array_value($options, "show_hidden")) {
            $where .= $this->_get_visibility_where(get_array_value($options, "visible_to_user_id"));
        }

        $order = " ORDER BY $comments_table.id ASC";
        if (get_array_value($options, "newest_first")) {
            $order = " ORDER BY $comments_table.id DESC";
        }

        $limit_query = "";
        $limit = $this->_get_clean_value($options, "limit");
        if ($limit) {
            $offset = $this->_get_clean_value($options, "offset");
            $limit_query = " LIMIT " . ($offset ? $offset : 0) . ", $limit";
        }

        $sql = "SELECT SQL_CALC_FOUND_ROWS $comments_table.*, CONCAT($users_table.first_name, ' ', $users_table.last_name) AS created_by_user, $users_table.image AS created_by_avatar, $users_table.user_type AS created_by_user_type
        FROM $comments_table
        LEFT JOIN $users_table ON $users_table.id=$comments_table.created_by
        WHERE $comments_table.deleted=0 $where
        $order $limit_query";

        $result = $this->db->query($sql);
        if ($limit_query) {
            $total = $this->db->query("SELECT FOUND_ROWS() as found_rows")->getRow()->found_rows;
            return array("data" => $result->getResult(), "total" => $total);
        }

        return $result;
    }

    //user ids of everyone who wrote in the thread
    function get_participant_ids($thread_id) {
        $comments_table = $this->db->prefixTable('store_item_comments');
        $thread_id = $this->_get_clean_numeric_value($thread_id);

        $sql = "SELECT DISTINCT $comments_table.created_by
        FROM $comments_table
        WHERE $comments_table.deleted=0 AND ($comments_table.id=$thread_id OR $comments_table.parent_id=$thread_id)";

        return array_map(function ($row) {
            return $row->created_by;
        }, $this->db->query($sql)->getResult());
    }

    //the comment is visible for everyone or written by the user, and so is its thread
    private function _get_visibility_where($user_id) {
        $comments_table = $this->db->prefixTable('store_item_comments');
        $user_id = (int) $user_id;

        return " AND ($comments_table.hidden=0 OR $comments_table.created_by=$user_id)
            AND ($comments_table.parent_id=0 OR NOT EXISTS (SELECT 1 FROM $comments_table AS hidden_thread WHERE hidden_thread.id=$comments_table.parent_id AND hidden_thread.hidden=1 AND hidden_thread.created_by!=$user_id))";
    }

    //comments the user can see
    function count_comments($item_id, $user_id = 0, $show_hidden = false) {
        $comments_table = $this->db->prefixTable('store_item_comments');
        $item_id = $this->_get_clean_numeric_value($item_id);
        $visibility_where = $show_hidden ? "" : $this->_get_visibility_where($user_id);

        $sql = "SELECT COUNT($comments_table.id) AS total FROM $comments_table WHERE $comments_table.deleted=0 AND $comments_table.item_id=$item_id $visibility_where";
        return $this->db->query($sql)->getRow()->total;
    }

    //delete a thread with its messages, or a single message
    function delete_comment($id) {
        $comments_table = $this->db->prefixTable('store_item_comments');
        $id = $this->_get_clean_numeric_value($id);

        return $this->db->query("UPDATE $comments_table SET $comments_table.deleted=1 WHERE $comments_table.id=$id OR $comments_table.parent_id=$id");
    }
}
