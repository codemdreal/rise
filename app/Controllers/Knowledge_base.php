<?php

namespace App\Controllers;

class Knowledge_base extends App_Controller {

    public $login_user;
    protected $access_type = "";
    protected $allowed_members = array();
    protected $Help_categories_model;
    protected $Help_articles_model;
    protected $Article_helpful_status_model;

    function __construct() {
        parent::__construct();

        $this->login_user = new \stdClass();
        $login_user_id = $this->Users_model->login_user_id();
        if ($login_user_id) {
            //initialize login users required information
            $this->login_user = $this->Users_model->get_access_info($login_user_id);

            //initialize login users access permissions
            if ($this->login_user->permissions) {
                $permissions = unserialize($this->login_user->permissions);
                $this->login_user->permissions = is_array($permissions) ? $permissions : array();
            } else {
                $this->login_user->permissions = array();
            }
        }


        $this->Help_categories_model = model('App\Models\Help_categories_model');
        $this->Help_articles_model = model('App\Models\Help_articles_model');
        $this->Article_helpful_status_model = model('App\Models\Article_helpful_status_model');
    }

    //show knowledge base page
    function index() {
        $this->_validate_client_access_permission();

        $type = "knowledge_base";
        $view_data["categories"] = $this->Help_categories_model->get_categories_tree($type);
        $view_data["type"] = $type;

        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;
        }

        $view_data['can_manage_help_and_kb'] = $this->_can_manage_help_and_kb();

        return $this->template->rander("help_and_knowledge_base/index", $view_data);
    }

    //show knowledge base category
    function category($slug_or_id = 0, $id = 0) {
        $id = get_id_from_slug_segments($slug_or_id, $id);
        if (!$id) {
            show_404();
        }

        $this->_validate_client_access_permission();

        $can_manage_help_and_kb = $this->_can_manage_help_and_kb();

        //inactive categories are visible to the managers only
        $category_info = $this->Help_categories_model->get_details(array("id" => $id, "only_active_categories" => !$can_manage_help_and_kb))->getRow();
        if (!$category_info || !$category_info->id || $category_info->type != "knowledge_base") {
            show_404();
        }

        $view_data['page_type'] = "articles_list_view";
        $view_data['type'] = $category_info->type;
        $view_data['selected_category_id'] = $category_info->id;
        $view_data['categories'] = $this->Help_categories_model->get_categories_tree($category_info->type);
        $view_data['sub_categories'] = $category_info->parent_id ? array() : $this->Help_categories_model->get_details(array("type" => $category_info->type, "parent_id" => $category_info->id, "only_active_categories" => true))->getResult();

        $view_data["articles"] = $this->Help_articles_model->get_articles_of_a_category($id, "", $category_info->articles_order)->getResult();
        $view_data["category_info"] = $category_info;

        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;
        }

        $related_articles = array();
        if ($category_info->related_articles) {
            $related_articles = $this->Help_articles_model->get_articles_of_a_category("", $category_info->related_articles, $category_info->articles_order, "knowledge_base")->getResult();
        }

        $view_data["related_articles"] = $related_articles;

        $view_data['can_manage_help_and_kb'] = $can_manage_help_and_kb;

        return $this->template->rander("help_and_knowledge_base/articles/view_page", $view_data);
    }

    //show article
    function view($slug_or_id = 0, $id = 0) {
        $id = get_id_from_slug_segments($slug_or_id, $id);
        if (!$id) {
            show_404();
        }

        if (!is_numeric($id)) {
            show_404();
        }

        $this->_validate_client_access_permission();

        $login_user_id = isset($this->login_user->id) ? $this->login_user->id : 0;
        $can_manage_help_and_kb = $this->_can_manage_help_and_kb();

        $options = array("id" => $id, "login_user_id" => $login_user_id);
        if (!$can_manage_help_and_kb) {
            //inactive articles and articles of inactive categories are visible to the managers only
            $options["status"] = "active";
            $options["only_active_categories"] = true;
        }

        $model_info = $this->Help_articles_model->get_details($options)->getRow();

        if (!$model_info || $model_info->type != "knowledge_base") {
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
            $related_articles = $this->Help_articles_model->get_related_articles($model_info->related_article_ids, "knowledge_base")->getResult();
        }

        $view_data['related_articles'] = $related_articles;

        if (!isset($this->login_user->id)) {
            $view_data['topbar'] = "includes/public/topbar";
            $view_data['left_menu'] = false;

            //a visitor can vote once per session
            $view_data['article_info']->article_helpful_status = in_array((int) $id, $this->_get_voted_article_ids(), true) ? 1 : "";
        }

        $view_data["scroll_to_content"] = true;

        $view_data['can_manage_help_and_kb'] = $can_manage_help_and_kb;

        $view_data['article_label_classes'] = $this->_make_article_label_classes("knowledge_base", $model_info->labels_list);

        return $this->template->rander('help_and_knowledge_base/articles/view_page', $view_data);
    }

    private function _can_manage_help_and_kb() {
        return (isset($this->login_user->id) && ($this->login_user->is_admin || get_array_value($this->login_user->permissions, "help_and_knowledge_base") == "all"));
    }

    function get_article_suggestion() {
        $this->_validate_client_access_permission();

        $search = $this->request->getPost("search");
        if ($search) {
            $result = $this->Help_articles_model->get_suggestions("knowledge_base", $search);

            echo json_encode($result);
        }
    }

    // download files 
    function download_files($id = 0) {
        $this->_validate_client_access_permission();

        $info = $this->_get_visible_article($id);
        if (!$info || !$info->files) {
            show_404();
        }

        return $this->download_app_files(get_setting("timeline_file_path"), $info->files);
    }

    //an existing knowledge base article which the current user can see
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
        if (!$info || $info->type != "knowledge_base") {
            return null;
        }

        return $info;
    }

    private function _get_voted_article_ids() {
        $voted_article_ids = $this->session->get("kb_voted_article_ids");
        return is_array($voted_article_ids) ? $voted_article_ids : array();
    }

    function article_helpful_status($article_id = 0, $status = "") {
        //votes change data, so a link or an image (GET) can't add votes
        if (strtoupper($this->request->getMethod()) !== "POST" || !($status === "yes" || $status === "no")) {
            show_404();
        }

        $this->_validate_client_access_permission();

        $article_info = $this->_get_visible_article($article_id);
        if (!$article_info) {
            show_404();
        }

        $article_id = (int) $article_info->id;
        $login_user_id = isset($this->login_user->id) ? (int) $this->login_user->id : 0;

        //one vote per user (visitors: per session)
        $voted_article_ids = $this->_get_voted_article_ids();
        $already_voted = in_array($article_id, $voted_article_ids, true);
        if (!$already_voted && $login_user_id) {
            $already_voted = $this->Article_helpful_status_model->get_one_where(array("article_id" => $article_id, "created_by" => $login_user_id, "deleted" => 0))->id ? true : false;
        }

        if ($already_voted) {
            echo json_encode(array("success" => false, "message" => app_lang("thank_you_for_your_feedback")));
            return;
        }

        $data = array(
            "article_id" => $article_id,
            "status" => $status,
            "created_by" => $login_user_id,
            "created_at" => get_current_utc_time()
        );

        $save_id = $this->Article_helpful_status_model->ci_save($data);

        if ($save_id) {
            $voted_article_ids[] = $article_id;
            $this->session->set("kb_voted_article_ids", array_slice($voted_article_ids, -500));

            //only this visitor can add a reason to this vote
            if ($data["status"] == "no") {
                $this->session->set("kb_feedback_vote_id", $save_id);
            }

            echo json_encode(array("success" => true, "data" => $save_id));
        } else {
            echo json_encode(array("success" => false));
        }
    }

    //save the reason or suggestion of a "No" vote
    function save_article_feedback() {
        $this->_validate_client_access_permission();

        $vote_id = (int) $this->request->getPost("vote_id");
        if (!$vote_id || $vote_id !== (int) $this->session->get("kb_feedback_vote_id")) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        $vote_info = $this->Article_helpful_status_model->get_one($vote_id);
        if (!$vote_info->id || $vote_info->status != "no" || $vote_info->feedback) {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
            return;
        }

        //plain text only
        $feedback = trim(strip_tags((string) $this->request->getPost("feedback")));
        $feedback = mb_substr($feedback, 0, 1000);
        if (!$feedback) {
            echo json_encode(array("success" => false, "message" => app_lang("field_required")));
            return;
        }

        $data = clean_data(array("feedback" => $feedback));
        if ($this->Article_helpful_status_model->ci_save($data, $vote_id)) {
            $this->session->remove("kb_feedback_vote_id");
            echo json_encode(array("success" => true, "message" => app_lang("thank_you_for_your_feedback")));
        } else {
            echo json_encode(array("success" => false, "message" => app_lang("error_occurred")));
        }
    }

    //module availability and the login/client permission of the knowledge base
    private function _validate_client_access_permission() {
        if (!get_setting("module_knowledge_base")) {
            show_404();
        }

        // If KB requires login and user is not logged in
        if (get_setting("client_can_access_knowledge_base_only_after_login") && !isset($this->login_user->id)) {
            app_redirect("forbidden");
        }

        if (isset($this->login_user->user_type) && isset($this->login_user->id) && $this->login_user->user_type == "client") {
            //get the array of hidden menu
            $hidden_client_menus = explode(",", get_setting("hidden_client_menus"));

            //get the client contact permissions
            $users_model = $this->Users_model->get_one($this->login_user->id);
            $client_permissions = explode(",", $users_model->client_permissions);

            if (in_array("knowledge_base", $hidden_client_menus) || !(in_array("all", $client_permissions) || in_array("knowledge_base", $client_permissions))) {
                app_redirect("forbidden");
            }
        }
    }
}

/* End of file help.php */
/* Location: ./app/controllers/help.php */