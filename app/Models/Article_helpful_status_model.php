<?php

namespace App\Models;

class Article_helpful_status_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'article_helpful_status';
        parent::__construct($this->table);
    }

    //written feedbacks of the "No" votes of an article
    function get_feedbacks($article_id) {
        $article_helpful_status_table = $this->db->prefixTable('article_helpful_status');
        $users_table = $this->db->prefixTable('users');

        $article_id = $this->_get_clean_numeric_value($article_id);
        if (!$article_id) {
            $article_id = 0;
        }

        $sql = "SELECT $article_helpful_status_table.*, CONCAT($users_table.first_name, ' ', $users_table.last_name) AS created_by_name, $users_table.image AS created_by_avatar, $users_table.user_type AS created_by_user_type
        FROM $article_helpful_status_table
        LEFT JOIN $users_table ON $users_table.id=$article_helpful_status_table.created_by
        WHERE $article_helpful_status_table.deleted=0 AND $article_helpful_status_table.article_id=$article_id AND $article_helpful_status_table.status='no' AND $article_helpful_status_table.feedback!=''
        ORDER BY $article_helpful_status_table.id DESC";
        return $this->db->query($sql);
    }
}
