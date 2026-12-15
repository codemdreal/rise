<?php

namespace App\Controllers;

class Help extends Security_Controller {

    const IMPORT_MAX_FILES = 100;
    const IMPORT_MAX_FILE_SIZE = 2097152; //2 MB

    protected $Help_categories_model;
    protected $Help_articles_model;

    function __construct() {
        parent::__construct();
        $this->access_only_team_members();
        $this->init_permission_checker("help_and_knowledge_base");

        $this->Help_categories_model = model('App\Models\Help_categories_model');
        $this->Help_articles_model = model('App\Models\Help_articles_model');
    }

    //show help page
    function index() {
        $this->check_module_availability("module_help");

        $type = "help";

        $view_data["categories"] = $this->Help_categories_model->get_categories_tree($type);
        $view_data["type"] = $type;
        $view_data['can_manage_help_and_kb'] = $this->_can_manage_help_and_kb();
        return $this->template->rander("help_and_knowledge_base/index", $view_data);
    }

    private function _can_manage_help_and_kb() {
        return ($this->login_user->is_admin || $this->access_type === "all");
    }

    //show article
    function view($slug_or_id = 0, $id = 0) {
        $id = get_id_from_slug_segments($slug_or_id, $id);
        if (!$id) {
            show_404();
        }

        $this->check_module_availability("module_help");

        $model_info = $this->_get_visible_article($id);
        if (!$model_info) {
            show_404();
        }

        $this->Help_articles_model->increas_page_view($id);

        $view_data['selected_category_id'] = $model_info->category_id;
        $view_data['type'] = $model_info->type;
        $view_data['categories'] = $this->Help_categories_model->get_categories_tree($model_info->type);
        $view_data['page_type'] = "article_view";

        $view_data['article_info'] = $model_info;

        // Get related articles if any
        $related_articles = array();
        if ($model_info->related_article_ids) {
            $related_articles = $this->Help_articles_model->get_related_articles($model_info->related_article_ids, "help")->getResult();
        }

        $view_data['related_articles'] = $related_articles;
        $view_data['can_manage_help_and_kb'] = $this->_can_manage_help_and_kb();

        $view_data['article_label_classes'] = $this->_make_article_label_classes("help", $model_info->labels_list);

        return $this->template->rander('help_and_knowledge_base/articles/view_page', $view_data);
    }

    //get search suggestion for autocomplete
    function get_article_suggestion() {
        $this->check_module_availability("module_help");

        $search = $this->request->getPost("search");
        if ($search) {
            $result = $this->Help_articles_model->get_suggestions("help", $search);

            echo json_encode($result);
        }
    }

    //show help category
    function category($slug_or_id = 0, $id = 0) {
        $id = get_id_from_slug_segments($slug_or_id, $id);
        if (!$id) {
            show_404();
        }

        $this->check_module_availability("module_help");

        //inactive categories are visible to the managers only
        $category_info = $this->Help_categories_model->get_details(array("id" => $id, "only_active_categories" => !$this->_can_manage_help_and_kb()))->getRow();
        if (!$category_info || !$category_info->id || $category_info->type != "help") {
            show_404();
        }

        $view_data['page_type'] = "articles_list_view";
        $view_data['type'] = $category_info->type;
        $view_data['selected_category_id'] = $category_info->id;
        $view_data['categories'] = $this->Help_categories_model->get_categories_tree($category_info->type);
        $view_data['sub_categories'] = $category_info->parent_id ? array() : $this->Help_categories_model->get_details(array("type" => $category_info->type, "parent_id" => $category_info->id, "only_active_categories" => true))->getResult();

        $view_data["articles"] = $this->Help_articles_model->get_articles_of_a_category($id, "", $category_info->articles_order)->getResult();

        $related_articles = array();
        if ($category_info->related_articles) {
            $related_articles = $this->Help_articles_model->get_articles_of_a_category("", $category_info->related_articles, $category_info->articles_order, "help")->getResult();
        }

        $view_data["related_articles"] = $related_articles;

        $view_data["category_info"] = $category_info;

        $view_data['can_manage_help_and_kb'] = $this->_can_manage_help_and_kb();

        return $this->template->rander("help_and_knowledge_base/articles/view_page", $view_data);
    }

    //show help articles list
    function help_articles() {
        $this->access_only_allowed_members();

        $view_data["type"] = "help";
        $view_data['categories_dropdown'] = $this->_get_categories_dropdown($view_data["type"]);
        $view_data['labels_dropdown'] = json_encode($this->make_labels_dropdown($view_data["type"], "", true));
        $view_data['status_dropdown'] = json_encode($this->_get_status_dropdown());
        return $this->template->rander("help_and_knowledge_base/articles/index", $view_data);
    }

    private function _get_status_dropdown() {
        return array(
            array("id" => "", "text" => "- " . app_lang("status") . " -"),
            array("id" => "active", "text"  => app_lang("active")),
            array("id" => "inactive", "text"  => app_lang("inactive"))
        );
    }

    //show knowledge base articles list
    function knowledge_base_articles() {
        $this->access_only_allowed_members();

        $view_data["type"] = "knowledge_base";
        $view_data['categories_dropdown'] = $this->_get_categories_dropdown($view_data["type"]);
        $view_data['labels_dropdown'] = json_encode($this->make_labels_dropdown($view_data["type"], "", true));
        $view_data['status_dropdown'] = json_encode($this->_get_status_dropdown());

        return $this->template->rander("help_and_knowledge_base/articles/index", $view_data);
    }


    private function _get_categories_dropdown($type) {
        $categories_json_dropdown = array(array("id" => "", "text" => "- " . app_lang("category") . " -"));
        foreach ($this->Help_categories_model->get_categories_dropdown($type) as $id => $title) {
            $categories_json_dropdown[] = array("id" => $id, "text" => $title);
        }

        return json_encode($categories_json_dropdown);
    }

    //show help articles list
    function help_categories() {
        $this->access_only_allowed_members();

        $view_data["type"] = "help";
        return $this->template->rander("help_and_knowledge_base/categories/index", $view_data);
    }

    //show knowledge base articles list
    function knowledge_base_categories() {
        $this->access_only_allowed_members();

        $view_data["type"] = "knowledge_base";
        return $this->template->rander("help_and_knowledge_base/categories/index", $view_data);
    }

    //show add/edit category modal
    function category_modal_form($type) {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        $id = $this->request->getPost('id');
        $view_data['model_info'] = $this->Help_categories_model->get_one($id);
        $view_data['type'] = clean_data($type);

        //only top level categories can be a parent, and a category which has sub categories can't be a sub category
        $view_data['has_sub_categories'] = $this->Help_categories_model->has_sub_categories($id);
        $parent_categories_dropdown = array("0" => "-");
        $parent_categories = $this->Help_categories_model->get_details(array("type" => $type))->getResult();
        foreach ($parent_categories as $parent_category) {
            if (!$parent_category->parent_id && $parent_category->id != $id) {
                $parent_categories_dropdown[$parent_category->id] = $parent_category->title;
            }
        }
        $view_data['parent_categories_dropdown'] = $parent_categories_dropdown;

        //prepare label suggestions
        $view_data['label_suggestions'] = $this->make_labels_dropdown($type, $view_data['model_info']->related_articles);

        return $this->template->view('help_and_knowledge_base/categories/modal_form', $view_data);
    }

    //save category
    function save_category() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "title" => "required",
            "type" => "required",
            "parent_id" => "numeric"
        ));

        $id = $this->request->getPost('id');
        $data = array(
            "title" => $this->request->getPost('title'),
            "description" => $this->request->getPost('description'),
            "type" => $this->request->getPost('type') === "help" ? "help" : "knowledge_base",
            "sort" => $this->request->getPost('sort'),
            "articles_order" => $this->request->getPost('articles_order') === "Z-A" ? "Z-A" : "",
            "status" => $this->request->getPost('status') === "inactive" ? "inactive" : "active",
            "banner_url" => get_safe_link_url($this->request->getPost('banner_url')),
            "icon" => $this->_get_valid_category_icon($this->request->getPost('icon')),
            "color" => $this->_get_valid_category_color($this->request->getPost('color'))
        );

        $related_articles = $this->request->getPost('related_articles');
        validate_list_of_numbers($related_articles);
        $data["related_articles"] = $related_articles ? $related_articles : "";

        $data["parent_id"] = $this->_get_valid_parent_id($this->request->getPost('parent_id'), $id, $data["type"]);

        // save banner image
        $files_data = move_files_from_temp_dir_to_permanent_dir(get_setting("timeline_file_path"), "help_and_kb");
        $unserialize_files_data = unserialize($files_data);
        $banner_image = get_array_value($unserialize_files_data, 0);

        if ($banner_image) {

            $this->_delete_banner_image($id); // delete old banner image
            $data["banner_image"] = serialize($banner_image);
        } else if ($this->request->getPost("remove_banner_image")) {

            // delete banner image
            $this->_delete_banner_image($id);
            $data["banner_image"] = "";
        }

        $data = clean_data($data);
        $save_id = $this->Help_categories_model->ci_save($data, $id);
        if ($save_id) {
            echo json_encode(array("success" => true, "data" => $this->_category_row_data($save_id), 'id' => $save_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    //feather icon name, empty = default folder icon
    private function _get_valid_category_icon($icon) {
        $icon = trim((string) $icon);
        return preg_match('/^[a-z0-9-]{1,50}$/', $icon) ? $icon : "";
    }

    //hex color like #4a8af4, empty = default color
    private function _get_valid_category_color($color) {
        $color = trim((string) $color);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : "";
    }

    //allow one level of sub categories only
    private function _get_valid_parent_id($parent_id, $id, $type) {
        $parent_id = (int) $parent_id;
        if (!$parent_id || $parent_id == $id || $this->Help_categories_model->has_sub_categories($id)) {
            return 0;
        }

        $parent_info = $this->Help_categories_model->get_one($parent_id);
        if (!$parent_info->id || $parent_info->deleted || $parent_info->parent_id || $parent_info->type != $type) {
            return 0;
        }

        return $parent_id;
    }

    private function _delete_banner_image($category_id) {
        $category_info = $this->Help_categories_model->get_one($category_id);
        if ($category_info->banner_image) {
            delete_app_files(get_setting("timeline_file_path"), unserialize($category_info->banner_image));
        }
    }

    //delete/undo a category 
    function delete_category() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');
        if ($this->request->getPost('undo')) {
            if ($this->Help_categories_model->delete($id, true)) {
                echo json_encode(array("success" => true, "data" => $this->_category_row_data($id), "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        } else {
            if ($this->Help_categories_model->has_sub_categories($id)) {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            } else if ($this->Help_categories_model->delete($id)) {
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    //prepare categories list data
    function categories_list_data($type) {
        $this->access_only_allowed_members();

        $list_data = $this->Help_categories_model->get_details(array("type" => $type))->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_category_row($data);
        }
        echo json_encode(array("data" => $result));
    }

    //get a row of category row
    private function _category_row_data($id) {
        $options = array("id" => $id);
        $data = $this->Help_categories_model->get_details($options)->getRow();
        return $this->_make_category_row($data);
    }

    //make a row of category row
    private function _make_category_row($data) {
        $title = anchor(get_help_category_url($data->type, $data->id, $data->title), $data->title);
        if ($data->parent_id && $data->parent_title) {
            $title = "<span class='text-off'>" . $data->parent_title . " / </span>" . $title;
        }

        return array(
            $title,
            $data->description ? $data->description : "-",
            app_lang($data->status),
            $data->sort,
            modal_anchor(get_uri("help/category_modal_form/" . $data->type), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('edit_category'), "data-post-id" => $data->id))
                . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete_category'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("help/delete_category"), "data-action" => "delete"))
        );
    }

    //show add/edit article form
    function article_form($type, $id = 0) {
        $this->access_only_allowed_members();

        $view_data['model_info'] = $this->Help_articles_model->get_one($id);
        $view_data['type'] = clean_data($type);
        $view_data['categories_dropdown'] = $this->Help_categories_model->get_categories_dropdown($type, false);

        //prepare label suggestions
        $view_data['label_suggestions'] = $this->make_labels_dropdown($type, $view_data['model_info']->labels);

        //prepare article suggestions
        $articles_dropdown = array();
        $articles = $this->Help_articles_model->get_details(array("type" => $type, "skip_content" => true))->getResult();
        foreach ($articles as $article) {
            // Skip the current article from the dropdown
            if ($article->id != $id) {
                $articles_dropdown[] = array("id" => $article->id, "text" => $article->title);
            }
        }

        $view_data['article_suggestions'] = json_encode($articles_dropdown);

        return $this->template->rander('help_and_knowledge_base/articles/form', $view_data);
    }

    //save article
    function save_article() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "title" => "required",
            "category_id" => "numeric|required"
        ));

        $id = $this->request->getPost('id');
        $type = $this->request->getPost('type') === "help" ? "help" : "knowledge_base";

        $target_path = get_setting("timeline_file_path");
        $files_data = move_files_from_temp_dir_to_permanent_dir($target_path, "help");
        $new_files = unserialize($files_data);

        $description = decode_ajax_post_data($this->request->getPost('description'));

        $data = array(
            "title" => $this->request->getPost('title'),
            "description" => $description,
            "category_id" => $this->request->getPost('category_id'),
            "sort" => $this->request->getPost('sort'),
            "status" => $this->request->getPost('status') === "inactive" ? "inactive" : "active"
        );

        $labels = $this->request->getPost('labels');
        validate_list_of_numbers($labels);
        $data["labels"] = $labels ? $labels : "";

        $related_article_ids = $this->request->getPost('related_article_ids');
        validate_list_of_numbers($related_article_ids);
        $data["related_article_ids"] = $related_article_ids ? $related_article_ids : "";

        //is editing? update the files if required
        if ($id) {
            $expense_info = $this->Help_articles_model->get_one($id);
            $timeline_file_path = get_setting("timeline_file_path");

            $new_files = update_saved_files($timeline_file_path, $expense_info->files, $new_files);
        }

        $data = clean_data($data, true); //keep the formatting of the article
        $data["files"] = serialize($new_files);

        if (!$id) {
            $data["created_by"] = $this->login_user->id;
            $data["created_at"] = get_my_local_time();
        }

        $save_id = $this->Help_articles_model->ci_save($data, $id);
        if ($save_id) {
            $this->session->setFlashdata("success_message", app_lang('record_saved'));
            app_redirect("help/article_form/" . $type . "/" . $save_id);
        } else {
            $this->session->setFlashdata("error_message", app_lang('error_occurred'));
            app_redirect("help/article_form/" . $type);
        }
    }

    //show import articles from html files modal
    function import_articles_modal_form($type = "") {
        $this->access_only_allowed_members();

        $type = $type === "help" ? "help" : "knowledge_base";
        $view_data['type'] = $type;
        $view_data['categories_dropdown'] = array("" => "-") + $this->Help_categories_model->get_categories_dropdown($type, false);

        return $this->template->view('help_and_knowledge_base/articles/import_modal_form', $view_data);
    }

    //save articles from html files, the files are read in the browser and posted as text
    function save_imported_articles() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "category_id" => "required|numeric"
        ));

        $type = $this->request->getPost('type') === "help" ? "help" : "knowledge_base";
        $category_id = $this->request->getPost('category_id');
        $category_info = $this->Help_categories_model->get_one($category_id);
        if (!$category_info->id || $category_info->deleted || $category_info->type !== $type) {
            app_redirect("forbidden");
        }

        $status = $this->request->getPost('status') === "inactive" ? "inactive" : "active";
        $file_names = $this->request->getPost('file_names');
        $file_contents = $this->request->getPost('file_contents');
        if (!is_array($file_names) || !is_array($file_contents) || !count($file_names) || count($file_names) > self::IMPORT_MAX_FILES) {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
            return;
        }

        $imported_count = 0;
        $skipped_count = 0;
        foreach ($file_names as $key => $file_name) {
            $file_name = basename((string) $file_name);
            $html = decode_ajax_post_data((string) get_array_value($file_contents, $key));

            //only .html/.htm files with a limited size, the content is sanitized while parsing and by clean_data() before saving
            $article = null;
            if (preg_match('/\.html?$/i', $file_name) && strlen($html) <= self::IMPORT_MAX_FILE_SIZE) {
                $article = $this->_get_article_from_html($html, $file_name);
            }

            if (!$article) {
                $skipped_count++;
                continue;
            }

            $data = clean_data(array(
                "title" => $article["title"],
                "description" => $article["description"],
                "category_id" => $category_info->id,
                "status" => $status
            ), true); //keep the formatting of the article

            $data["labels"] = "";
            $data["related_article_ids"] = "";
            $data["files"] = serialize(array());
            $data["created_by"] = $this->login_user->id;
            $data["created_at"] = get_my_local_time();

            if ($this->Help_articles_model->ci_save($data)) {
                $imported_count++;
            } else {
                $skipped_count++;
            }
        }

        echo json_encode(array("success" => true, 'message' => sprintf(app_lang("articles_import_result_message"), $imported_count, $skipped_count)));
    }

    //title and body of a html file. title = <title>, else the first <h1>, else the file name
    private function _get_article_from_html($html, $file_name) {
        if (!trim($html)) {
            return null;
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        $xpath = new \DOMXPath($dom);

        $title_node = $xpath->query("//title")->item(0);
        $title = $title_node ? trim(preg_replace('/\s+/u', ' ', $title_node->textContent)) : "";

        $body = $xpath->query("//body")->item(0);
        if (!$body) {
            return null;
        }

        //remove active content: scripts, frames, plugins, forms, svg/math, comments and processing instructions (<?php ...)
        $removable_nodes = $xpath->query("//script|//style|//noscript|//template|//iframe|//frame|//frameset|//object|//embed|//applet|//form|//input|//button|//select|//textarea|//link|//meta|//base|//svg|//math|//comment()|//processing-instruction()");
        foreach (iterator_to_array($removable_nodes) as $node) {
            if ($node->parentNode) {
                $node->parentNode->removeChild($node);
            }
        }

        //remove event handlers and script urls from the attributes
        foreach (iterator_to_array($xpath->query("//body//@*")) as $attribute) {
            $name = strtolower($attribute->nodeName);
            $value = strtolower(preg_replace('/[\x00-\x20]+/', '', html_entity_decode($attribute->nodeValue, ENT_QUOTES | ENT_HTML5, "UTF-8")));
            $is_unsafe_url = preg_match('/^(javascript|vbscript|livescript):/', $value) || ($name !== "src" && strpos($value, "data:") === 0) || ($name === "src" && strpos($value, "data:") === 0 && strpos($value, "data:image/") !== 0) || strpos($value, "data:image/svg") === 0;
            if (strpos($name, "on") === 0 || in_array($name, array("srcdoc", "formaction", "action", "xmlns", "xlink:href")) || $is_unsafe_url) {
                $attribute->ownerElement->removeAttributeNode($attribute);
            }
        }

        //the first h1 is the title of the article, don't show it twice
        $h1_node = $xpath->query(".//h1", $body)->item(0);
        if ($h1_node) {
            $h1_text = trim(preg_replace('/\s+/u', ' ', $h1_node->textContent));
            if (!$title || $h1_text === $title) {
                $title = $title ? $title : $h1_text;
                $h1_node->parentNode->removeChild($h1_node);
            }
        }

        if (!$title) {
            $title = ucfirst(trim(preg_replace('/[\s_-]+/', ' ', preg_replace('/\.html?$/i', '', $file_name))));
        }

        $description = "";
        foreach ($body->childNodes as $child) {
            $description .= $dom->saveHTML($child);
        }
        $description = trim($description);

        if (!$title || (!trim(strip_tags($description)) && stripos($description, "<img") === false)) {
            return null;
        }

        return array("title" => $title, "description" => $description);
    }

    //delete/undo an article
    function delete_article() {
        $this->access_only_allowed_members();

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');
        if ($this->request->getPost('undo')) {
            if ($this->Help_articles_model->delete($id, true)) {
                echo json_encode(array("success" => true, "data" => $this->_article_row_data($id), "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        } else {
            if ($this->Help_articles_model->delete($id)) {
                echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    //get the valid article ids of a type from the posted "-" separated ids
    private function _get_valid_batch_article_ids($ids, $type) {
        if (!$ids) {
            app_redirect("forbidden");
        }
        validate_list_of_numbers($ids);

        $article_ids = array();
        foreach (preg_split("/[,-]/", $ids) as $id) {
            $article_info = $id ? $this->Help_articles_model->get_details(array("id" => $id))->getRow() : null;
            if (!$article_info || $article_info->type !== $type) {
                app_redirect("forbidden");
            }

            $article_ids[] = $id;
        }

        return $article_ids;
    }

    //show batch update modal form of articles
    function batch_update_modal_form($type = "") {
        $this->access_only_allowed_members();

        $type = $type === "help" ? "help" : "knowledge_base";
        $view_data["article_ids"] = implode("-", $this->_get_valid_batch_article_ids($this->request->getPost("ids"), $type));
        $view_data["type"] = $type;
        $view_data["categories_dropdown"] = array("" => "-") + $this->Help_categories_model->get_categories_dropdown($type, false);
        $view_data["label_suggestions"] = $this->make_labels_dropdown($type, "");

        return $this->template->view("help_and_knowledge_base/articles/batch_update_modal_form", $view_data);
    }

    //save batch update of articles
    function save_batch_update() {
        $this->access_only_allowed_members();

        $type = $this->request->getPost("type") === "help" ? "help" : "knowledge_base";
        $batch_fields = $this->request->getPost("batch_fields");
        if (!$batch_fields) {
            echo json_encode(array("success" => false, "message" => app_lang("no_field_has_selected")));
            return;
        }

        $allowed_fields = array("category_id", "labels", "status");

        $data = array();
        foreach (explode("-", $batch_fields) as $field) {
            if (!in_array($field, $allowed_fields)) {
                continue;
            }

            $value = $this->request->getPost($field);
            if ($field == "category_id") {
                validate_numeric_value($value);
                $category_info = $this->Help_categories_model->get_one($value);
                if (!$category_info->id || $category_info->deleted || $category_info->type !== $type) {
                    app_redirect("forbidden");
                }
            } else if ($field == "labels") {
                validate_list_of_numbers($value);
                $value = $value ? $value : "";
            } else if ($field == "status") {
                $value = $value === "inactive" ? "inactive" : "active";
            }

            $data[$field] = $value;
        }

        if (!$data) {
            echo json_encode(array("success" => false, "message" => app_lang("no_field_has_selected")));
            return;
        }

        $data = clean_data($data);

        foreach ($this->_get_valid_batch_article_ids($this->request->getPost("article_ids"), $type) as $id) {
            $this->Help_articles_model->ci_save($data, $id);
        }

        echo json_encode(array("success" => true, "message" => app_lang("record_saved")));
    }

    //delete selected articles
    function delete_selected_articles($type = "") {
        $this->access_only_allowed_members();

        $type = $type === "help" ? "help" : "knowledge_base";
        $is_success = false;
        foreach ($this->_get_valid_batch_article_ids($this->request->getPost("ids"), $type) as $id) {
            $is_success = $this->Help_articles_model->delete($id) ? true : false;
        }

        if ($is_success) {
            echo json_encode(array("success" => true, "message" => app_lang("record_deleted")));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("record_cannot_be_deleted")));
        }
    }

    //prepare article list data
    function articles_list_data($type) {
        $this->access_only_allowed_members();

        $options = array(
            "type" => $type,
            "login_user_id" => $this->login_user->id,
            "category_id" => $this->request->getPost("category_id"),
            "label_id" => $this->request->getPost('label_id'),
            "status" => $this->request->getPost('status'),
            "skip_content" => true
        );

        $list_data = $this->Help_articles_model->get_details($options)->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_article_row($data);
        }
        echo json_encode(array("data" => $result));
    }

    //get a row of article row
    private function _article_row_data($id) {
        $options = array("id" => $id, "login_user_id" => $this->login_user->id, "skip_content" => true);
        $data = $this->Help_articles_model->get_details($options)->getRow();
        return $this->_make_article_row($data);
    }

    //make a row of article row
    private function _make_article_row($data) {
        $title_link_options = array("class" => "js-selection-id", "data-id" => $data->id);
        $title = anchor(get_help_article_url("help", $data->id, $data->title), $data->title, $title_link_options);

        $feedback_yes = "";
        $feedback_no = "";

        if ($data->type == "knowledge_base") {
            $title = anchor(get_help_article_url("knowledge_base", $data->id, $data->title), $data->title, $title_link_options);

            if ($data->helpful_status_yes) {
                $feedback_yes = "<span class='badge bg-success mt0'>" . $data->helpful_status_yes . "</span>";
            }

            if ($data->helpful_status_no) {
                $feedback_no = "<span class='badge bg-danger mt0'>" . $data->helpful_status_no . "</span>";
            }

            if ($data->helpful_status_no_feedbacks) {
                $feedback_no .= modal_anchor(get_uri("help/article_feedbacks_modal/" . $data->id), "<i data-feather='message-square' class='icon-16'></i> " . $data->helpful_status_no_feedbacks, array("class" => "ml10", "title" => app_lang("feedback") . ": " . $data->title));
            }
        }

        $category_title = $data->category_title;
        if ($data->category_parent_id && $data->parent_category_title) {
            $category_title = $data->parent_category_title . " / " . $category_title;
        }

        $labels = make_labels_view_data($data->labels_list, true);
        if ($labels) {
            $title .= "<br />" . $labels;
        }

        return array(
            $title,
            $category_title,
            $data->created_at,
            format_to_relative_time($data->created_at, true, false, true),
            app_lang($data->status),
            $data->total_views,
            $feedback_yes,
            $feedback_no,
            $data->sort,
            anchor(get_uri("help/article_form/" . $data->type . "/" . $data->id), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('edit_article')))
                . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete_article'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("help/delete_article"), "data-action" => "delete"))
        );
    }

    //show the written feedbacks of the "No" votes of an article
    function article_feedbacks_modal($article_id = 0) {
        $this->access_only_allowed_members();
        validate_numeric_value($article_id);

        $Article_helpful_status_model = model('App\Models\Article_helpful_status_model');
        $view_data['feedbacks'] = $Article_helpful_status_model->get_feedbacks($article_id)->getResult();
        $view_data['can_delete_feedback'] = $this->_can_manage_help_and_kb();

        return $this->template->view('help_and_knowledge_base/articles/feedbacks_modal', $view_data);
    }

    //remove the written feedback of a "No" vote (the vote is kept)
    function delete_article_feedback() {
        $this->access_only_allowed_members();
        if (!$this->_can_manage_help_and_kb()) {
            app_redirect("forbidden");
        }

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $Article_helpful_status_model = model('App\Models\Article_helpful_status_model');
        $id = $this->request->getPost('id');
        $vote_info = $Article_helpful_status_model->get_one($id);
        if (!$vote_info->id || $vote_info->deleted) {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
            return;
        }

        $data = array("feedback" => "");
        if ($Article_helpful_status_model->ci_save($data, $id)) {
            echo json_encode(array("success" => true));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    // download files 
    function download_files($id = 0) {
        $this->check_module_availability("module_help");

        $info = $this->_get_visible_article($id);
        if (!$info || !$info->files) {
            show_404();
        }

        return $this->download_app_files(get_setting("timeline_file_path"), $info->files);
    }

    //an existing help article which the current user can see (inactive ones: managers only)
    private function _get_visible_article($id) {
        if (!$id || !is_numeric($id)) {
            return null;
        }

        $options = array("id" => $id);
        if (!$this->_can_manage_help_and_kb()) {
            $options["status"] = "active";
            $options["only_active_categories"] = true;
        }

        $info = $this->Help_articles_model->get_details($options)->getRow();
        if (!$info || $info->type != "help") {
            return null;
        }

        return $info;
    }
}

/* End of file help.php */
/* Location: ./app/controllers/help.php */