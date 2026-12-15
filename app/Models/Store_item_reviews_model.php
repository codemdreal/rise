<?php

namespace App\Models;

//reviews of store items, one per client per item, with one reply of the team
class Store_item_reviews_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'store_item_reviews';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $reviews_table = $this->db->prefixTable('store_item_reviews');
        $users_table = $this->db->prefixTable('users');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $reviews_table.id=$id";
        }

        $item_id = $this->_get_clean_value($options, "item_id");
        if ($item_id) {
            $where .= " AND $reviews_table.item_id=$item_id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $reviews_table.client_id=$client_id";
        }

        $limit_query = "";
        $limit = $this->_get_clean_value($options, "limit");
        if ($limit) {
            $offset = $this->_get_clean_value($options, "offset");
            $limit_query = " LIMIT " . ($offset ? $offset : 0) . ", $limit";
        }

        $sql = "SELECT SQL_CALC_FOUND_ROWS $reviews_table.*, CONCAT(creator.first_name, ' ', creator.last_name) AS created_by_user, creator.image AS created_by_avatar,
            CONCAT(replier.first_name, ' ', replier.last_name) AS replied_by_user, replier.image AS replied_by_avatar
        FROM $reviews_table
        LEFT JOIN $users_table AS creator ON creator.id=$reviews_table.created_by
        LEFT JOIN $users_table AS replier ON replier.id=$reviews_table.replied_by
        WHERE $reviews_table.deleted=0 $where
        ORDER BY $reviews_table.id DESC $limit_query";

        $result = $this->db->query($sql);
        if ($limit_query) {
            $total = $this->db->query("SELECT FOUND_ROWS() as found_rows")->getRow()->found_rows;
            return array("data" => $result->getResult(), "total" => $total);
        }

        return $result;
    }

    //average rating, total and count of each star
    function get_summary($item_id) {
        $reviews_table = $this->db->prefixTable('store_item_reviews');
        $item_id = $this->_get_clean_numeric_value($item_id);

        $summary = array("average" => 0, "total" => 0, "stars" => array(5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0));
        $rows = $this->db->query("SELECT $reviews_table.rating, COUNT($reviews_table.id) AS total FROM $reviews_table WHERE $reviews_table.deleted=0 AND $reviews_table.item_id=$item_id GROUP BY $reviews_table.rating")->getResult();

        $sum = 0;
        foreach ($rows as $row) {
            $rating = (int) $row->rating;
            if (isset($summary["stars"][$rating])) {
                $summary["stars"][$rating] = (int) $row->total;
                $summary["total"] += (int) $row->total;
                $sum += $rating * $row->total;
            }
        }

        if ($summary["total"]) {
            $summary["average"] = round($sum / $summary["total"], 1);
        }

        return $summary;
    }
}
