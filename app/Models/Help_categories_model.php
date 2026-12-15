<?php

namespace App\Models;

class Help_categories_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'help_categories';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $help_categories_table = $this->db->prefixTable('help_categories');
        $help_articles_table = $this->db->prefixTable('help_articles');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $help_categories_table.id=$id";
        }

        $type = $this->_get_clean_value($options, "type");
        if ($type) {
            $where .= " AND $help_categories_table.type='$type'";
        }

        $parent_id = $this->_get_clean_value($options, "parent_id");
        if ($parent_id) {
            $where .= " AND $help_categories_table.parent_id=$parent_id";
        }

        $only_active_categories = $this->_get_clean_value($options, "only_active_categories");
        if ($only_active_categories) {
            //hide the sub categories of an inactive or deleted parent
            $where .= " AND $help_categories_table.status='active' AND ($help_categories_table.parent_id=0 OR (parent_category.status='active' AND parent_category.deleted=0))";
        }

        $sql = "SELECT $help_categories_table.*, parent_category.title AS parent_title,
                (SELECT COUNT($help_articles_table.id) AS total_articles FROM $help_articles_table WHERE $help_articles_table.category_id=$help_categories_table.id AND $help_articles_table.deleted=0 AND  $help_articles_table.status='active') AS total_articles
        FROM $help_categories_table
        LEFT JOIN $help_categories_table AS parent_category ON parent_category.id=$help_categories_table.parent_id
        WHERE $help_categories_table.deleted=0 $where 
        ORDER BY $help_categories_table.sort, $help_categories_table.title ASC";
        return $this->db->query($sql);
    }

    //top level categories with their sub categories in ->sub_categories (articles of sub categories are added to the parent's total)
    function get_categories_tree($type, $only_active_categories = true) {
        $categories = $this->get_details(array("type" => $type, "only_active_categories" => $only_active_categories))->getResult();

        $tree = array();
        foreach ($categories as $category) {
            if (!$category->parent_id) {
                $category->sub_categories = array();
                $tree[$category->id] = $category;
            }
        }

        foreach ($categories as $category) {
            if ($category->parent_id) {
                $parent = get_array_value($tree, $category->parent_id);
                if ($parent) {
                    $parent->sub_categories[] = $category;
                    $parent->total_articles += $category->total_articles;
                } else {
                    //parent is not available, show it as a top level category
                    $category->sub_categories = array();
                    $tree[$category->id] = $category;
                }
            }
        }

        return array_values($tree);
    }

    //id => title list, sub categories are placed under their parent
    function get_categories_dropdown($type, $only_active_categories = true) {
        $dropdown = array();
        foreach ($this->get_categories_tree($type, $only_active_categories) as $category) {
            $dropdown[$category->id] = $category->title;
            foreach ($category->sub_categories as $sub_category) {
                $dropdown[$sub_category->id] = $category->title . " / " . $sub_category->title;
            }
        }

        return $dropdown;
    }

    function has_sub_categories($id) {
        $id = $this->_get_clean_numeric_value($id);
        if (!$id) {
            return false;
        }

        return $this->get_one_where(array("parent_id" => $id, "deleted" => 0))->id ? true : false;
    }
}
