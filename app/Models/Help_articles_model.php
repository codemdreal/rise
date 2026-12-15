<?php

namespace App\Models;

class Help_articles_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'help_articles';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $help_categories_table = $this->db->prefixTable('help_categories');
        $help_articles_table = $this->db->prefixTable('help_articles');
        $article_helpful_status_table = $this->db->prefixTable('article_helpful_status');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $help_articles_table.id=$id";
        }

        $type = $this->_get_clean_value($options, "type");
        if ($type) {
            $where .= " AND $help_categories_table.type='$type'";
        }


        $only_active_categories = $this->_get_clean_value($options, "only_active_categories");
        if ($only_active_categories) {
            //sub categories of an inactive or deleted parent are hidden too
            $where .= " AND $help_categories_table.status='active' AND ($help_categories_table.parent_id=0 OR parent_category.status='active')";
        }


        $status = $this->_get_clean_value($options, "status");
        if ($status == "active") {
            $where .= " AND $help_articles_table.status='active'";
        } else if ($status == "inactive") {
            $where .= " AND $help_articles_table.status='inactive'";
        }


        $category_id = $this->_get_clean_value($options, "category_id");
        if ($category_id) {
            $where .= " AND $help_articles_table.category_id=$category_id";
        }

        //vote counts: one grouped join instead of 4 correlated sub queries per article
        $extra_select = "";
        $extra_join = "";
        $login_user_id = $this->_get_clean_value($options, "login_user_id");
        if ($login_user_id) {
            $votes_where = $id ? " AND $article_helpful_status_table.article_id=$id" : "";
            $extra_select = ", IFNULL(votes.article_helpful_status, 0) AS article_helpful_status, IFNULL(votes.helpful_status_yes, 0) AS helpful_status_yes, IFNULL(votes.helpful_status_no, 0) AS helpful_status_no, IFNULL(votes.helpful_status_no_feedbacks, 0) AS helpful_status_no_feedbacks";
            $extra_join = " LEFT JOIN (SELECT $article_helpful_status_table.article_id,
                    SUM($article_helpful_status_table.created_by=$login_user_id) AS article_helpful_status,
                    SUM($article_helpful_status_table.status='yes') AS helpful_status_yes,
                    SUM($article_helpful_status_table.status='no') AS helpful_status_no,
                    SUM($article_helpful_status_table.status='no' AND $article_helpful_status_table.feedback!='') AS helpful_status_no_feedbacks
                FROM $article_helpful_status_table
                WHERE $article_helpful_status_table.deleted=0 $votes_where
                GROUP BY $article_helpful_status_table.article_id) AS votes ON votes.article_id=$help_articles_table.id";
        }

        $label_id = $this->_get_clean_value($options, "label_id");
        if ($label_id) {
            $where .= " AND (FIND_IN_SET('$label_id', $help_articles_table.labels)) ";
        }

        $select_labels_data_query = $this->get_labels_data_query();

        //lists don't need the content (longtext) and files
        $articles_select = "$help_articles_table.*";
        if (get_array_value($options, "skip_content")) {
            $articles_select = "$help_articles_table.id, $help_articles_table.title, $help_articles_table.category_id, $help_articles_table.created_by, $help_articles_table.created_at, $help_articles_table.status, $help_articles_table.total_views, $help_articles_table.sort, $help_articles_table.labels, $help_articles_table.related_article_ids";
        }

        $sql = "SELECT $articles_select, $help_categories_table.title AS category_title, $help_categories_table.type, $help_categories_table.parent_id AS category_parent_id, parent_category.title AS parent_category_title $extra_select , $select_labels_data_query
        FROM $help_articles_table
        LEFT JOIN $help_categories_table ON $help_categories_table.id=$help_articles_table.category_id
        LEFT JOIN $help_categories_table AS parent_category ON parent_category.id=$help_categories_table.parent_id AND parent_category.deleted=0
        $extra_join
        WHERE $help_articles_table.deleted=0 AND $help_categories_table.deleted=0 $where";
        return $this->db->query($sql);
    }

    //active articles of a category, or of the given label ids (related articles) of a type
    function get_articles_of_a_category($category_id = "", $related_articles = "", $order = "", $type = "") {
        $help_articles_table = $this->db->prefixTable('help_articles');
        $help_categories_table = $this->db->prefixTable('help_categories');

        $where = "";
        $category_id = $this->_get_clean_numeric_value($category_id, "category_id");
        if ($category_id) {
            $where .= " AND $help_articles_table.category_id=$category_id";
        }

        //related_articles is comma separated label ids
        $label_ids = array_filter(array_map("intval", explode(",", (string) $related_articles)));
        if ($label_ids) {
            $find_in_set_query = array();
            foreach ($label_ids as $label_id) {
                $find_in_set_query[] = "FIND_IN_SET('$label_id', $help_articles_table.labels)";
            }

            $where .= " AND (" . implode(" OR ", $find_in_set_query) . ")";
        } else if ($related_articles) {
            return $this->db->query("SELECT 0 AS id, '' AS title LIMIT 0");
        }

        $type = $this->_get_clean_value($type);
        if ($type) {
            //don't show the articles of another type or of an inactive category
            $where .= " AND $help_categories_table.type='$type' AND $help_categories_table.status='active' AND $help_categories_table.deleted=0";
        }

        $order_by = "ASC";
        if ($order == "Z-A") {
            $order_by = "DESC";
        }

        $sql = "SELECT $help_articles_table.id, $help_articles_table.title
        FROM $help_articles_table
        LEFT JOIN $help_categories_table ON $help_categories_table.id=$help_articles_table.category_id
        WHERE $help_articles_table.deleted=0 AND $help_articles_table.status='active' $where
        ORDER BY $help_articles_table.sort $order_by, $help_articles_table.title $order_by";

        return $this->db->query($sql);
    }

    function increas_page_view($id) {
        $id = $this->_get_clean_numeric_value($id, "id");
        $help_articles_table = $this->db->prefixTable('help_articles');

        $sql = "UPDATE $help_articles_table
        SET total_views = total_views+1 
        WHERE $help_articles_table.id=$id";

        return $this->db->query($sql);
    }

    function get_suggestions($type, $search) {
        $help_articles_table = $this->db->prefixTable('help_articles');
        $help_categories_table = $this->db->prefixTable('help_categories');

        $type = $this->_get_clean_value($type);

        $where = "";

        $search = $this->_get_clean_text_value($search, "", true);
        if ($search) {
            $where = " AND $help_articles_table.title LIKE '%$search%' ESCAPE '!' ";
        }

        $sql = "SELECT $help_articles_table.id, $help_articles_table.title
        FROM $help_articles_table
        LEFT JOIN $help_categories_table ON $help_categories_table.id=$help_articles_table.category_id   
        WHERE $help_articles_table.deleted=0 AND $help_articles_table.status='active' AND $help_categories_table.deleted=0 AND $help_categories_table.status='active' AND $help_categories_table.type='$type'
        $where
        ORDER BY $help_articles_table.title ASC
        LIMIT 0, 10";

        $result = $this->db->query($sql)->getResult();

        $result_array = array();
        foreach ($result as $value) {
            $result_array[] = array("value" => $value->id, "label" => $value->title);
        }

        return $result_array;
    }

    //active articles whose title or content contain the most words of a free text (ex: a question in the ai chat)
    function get_articles_by_keywords($type, $text, $limit = 3) {
        $help_articles_table = $this->db->prefixTable('help_articles');
        $help_categories_table = $this->db->prefixTable('help_categories');

        $type = $this->_get_clean_value($type);
        $limit = $this->_get_clean_numeric_value($limit) ?: 3;

        $stop_words = array("what", "when", "where", "which", "while", "with", "from", "that", "this", "there", "their", "they", "have", "will", "would", "could", "should", "your", "about", "does", "into", "please", "want", "need", "know", "tell", "help", "thanks", "hello");
        preg_match_all('/[\p{L}\p{N}]{4,}/u', mb_strtolower(strip_tags((string) $text)), $matches);
        $words = array_slice(array_values(array_unique(array_diff($matches[0], $stop_words))), 0, 8);
        if (!$words) {
            return array();
        }

        $score = array();
        foreach ($words as $word) {
            $word = $this->db->escapeLikeString($word);
            $score[] = "(IF($help_articles_table.title LIKE '%$word%' ESCAPE '!', 3, 0) + IF($help_articles_table.description LIKE '%$word%' ESCAPE '!', 1, 0))";
        }
        $score = implode(" + ", $score);

        $sql = "SELECT * FROM (SELECT $help_articles_table.id, $help_articles_table.title, ($score) AS score
        FROM $help_articles_table
        LEFT JOIN $help_categories_table ON $help_categories_table.id=$help_articles_table.category_id
        WHERE $help_articles_table.deleted=0 AND $help_articles_table.status='active' AND $help_categories_table.deleted=0 AND $help_categories_table.status='active' AND $help_categories_table.type='$type') AS articles
        WHERE score>=3
        ORDER BY score DESC, id DESC
        LIMIT 0, $limit";

        return $this->db->query($sql)->getResult();
    }

    //active articles of the same type and of an active category
    function get_related_articles($related_article_ids, $type = "") {
        $help_articles_table = $this->db->prefixTable('help_articles');
        $help_categories_table = $this->db->prefixTable('help_categories');

        $ids = array_filter(array_map("intval", explode(",", (string) $related_article_ids)));
        if (!$ids) {
            $ids = array(0);
        }

        $where = " AND $help_articles_table.id IN(" . implode(",", $ids) . ")";

        $type = $this->_get_clean_value($type);
        if ($type) {
            $where .= " AND $help_categories_table.type='$type'";
        }

        $sql = "SELECT $help_articles_table.id, $help_articles_table.title
        FROM $help_articles_table
        LEFT JOIN $help_categories_table ON $help_categories_table.id=$help_articles_table.category_id
        WHERE $help_articles_table.deleted=0 AND $help_articles_table.status='active' AND $help_categories_table.deleted=0 AND $help_categories_table.status='active' $where";

        return $this->db->query($sql);
    }
}
