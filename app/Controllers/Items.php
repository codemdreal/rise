<?php

namespace App\Controllers;

use App\Libraries\Permission_manager;
use App\Libraries\Excel_import;

class Items extends Security_Controller {

    use Excel_import;

    private $categories_id_by_title = array();

    function __construct() {
        parent::__construct();
        $this->init_permission_checker("order");
    }

    protected function validate_access_to_items() {
        $permission_manager = new Permission_manager($this);
        $access_items = $permission_manager->can_manage_items();

        if (!$access_items) {
            app_redirect("forbidden");
        }
    }

    //load items list view
    function index() {
        $this->access_only_team_members();
        $this->validate_access_to_items();

        $view_data['categories_dropdown'] = $this->_get_categories_dropdown();

        $view_data["custom_field_headers"] = $this->Custom_fields_model->get_custom_field_headers_for_table("items", $this->login_user->is_admin, $this->login_user->user_type);
        $view_data["custom_field_filters"] = $this->Custom_fields_model->get_custom_field_filters("items", $this->login_user->is_admin, $this->login_user->user_type);

        return $this->template->rander("items/index", $view_data);
    }

    //get categories dropdown
    private function _get_categories_dropdown() {
        $categories = $this->Item_categories_model->get_all_where(array("deleted" => 0), 0, 0, "title")->getResult();

        $categories_dropdown = array(array("id" => "", "text" => "- " . app_lang("category") . " -"));
        foreach ($categories as $category) {
            $categories_dropdown[] = array("id" => $category->id, "text" => $category->title);
        }

        return json_encode($categories_dropdown);
    }

    /* load item modal */

    function modal_form() {
        $this->access_only_team_members();
        $this->validate_access_to_items();

        $this->validate_submitted_data(array(
            "id" => "numeric"
        ));

        $view_data['model_info'] = $this->Items_model->get_one($this->request->getPost('id'));
        $view_data['description'] = $this->_get_plain_description($view_data['model_info']->description);
        $view_data['categories_dropdown'] = $this->Item_categories_model->get_dropdown_list(array("title"));

        $view_data["custom_fields"] = $this->Custom_fields_model->get_combined_details("items", $view_data['model_info']->id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

        return $this->template->view('items/modal_form', $view_data);
    }

    //the description is plain text like the invoice item description, old descriptions may have html of the rich text editor
    private function _get_plain_description($description) {
        $description = (string) $description;
        if ($description === strip_tags($description)) {
            return $description;
        }

        $description = preg_replace('/<br\s*\/?>|<\/(p|div|li|h[1-6])>/i', "\n", $description);
        $description = html_entity_decode(strip_tags($description), ENT_QUOTES | ENT_HTML5, "UTF-8");
        return trim(preg_replace("/\n{3,}/", "\n\n", $description));
    }

    /* add or edit an item */

    function save() {
        $this->access_only_team_members();
        $this->validate_access_to_items();

        $this->validate_submitted_data(array(
            "id" => "numeric",
            "category_id" => "required",
        ));

        $id = $this->request->getPost('id');

        $item_data = array(
            "title" => $this->request->getPost('title'),
            "description" => $this->request->getPost('description'),
            "category_id" => $this->request->getPost('category_id'),
            "unit_type" => $this->request->getPost('unit_type'),
            "rate" => unformat_currency($this->request->getPost('item_rate')),
            "taxable" => ""
        );

        $item_info = $id ? $this->Items_model->get_one($id) : null;

        $item_data = clean_data($item_data);
        $item_data = array_merge($item_data, clean_data(get_item_tax_fields_from_post()));

        //images, videos and video links in the sorted order of the modal
        $item_data["files"] = serialize(\App\Libraries\Item_media::prepare_files_from_post($item_info ? $item_info->files : ""));

        //plugin fields (ex: Paddle price ids) from the app_hook_item_modal_form_extension action, cleaned in the method
        if ($this->request->getPost("has_plugin_data")) {
            $item_data["plugin_data"] = \App\Libraries\Store_manager::prepare_item_plugin_data_from_post($this->request, $id ? $item_info : null);
        }

        $item_id = $this->Items_model->ci_save($item_data, $id);
        if ($item_id) {
            save_custom_fields("items", $item_id, $this->login_user->is_admin, $this->login_user->user_type);
            $this->_item_saved_response($item_id, $id ? $item_info : null);
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    private function _item_saved_response($item_id, $old_item_info = null) {
        //plugins can save more data of the item in their own tables
        app_hooks()->do_action("app_hook_item_saved", array(
            "item_id" => $item_id,
            "item_info" => $this->Items_model->get_one($item_id),
            "old_item_info" => $old_item_info,
            "is_new" => $old_item_info ? false : true
        ));

        echo json_encode(array("success" => true, "id" => $item_id, "data" => $this->_item_row_data($item_id), 'message' => app_lang('record_saved')));
    }

    //selling options of the item in the store
    private function _prepare_store_options_data(&$item_data) {
        //price before the offer, shown with a line through when it's higher than the rate
        $item_data["old_rate"] = max(0, (float) unformat_currency((string) $this->request->getPost("item_old_rate")));

        $item_data["fixed_quantity"] = $this->request->getPost("fixed_quantity") ? 1 : 0;

        //recurring items create subscriptions, keep the saved values when the module is disabled
        if (get_setting("module_subscription")) {
            $this->_prepare_recurring_data($item_data);
        }

        //full page content of the store details page/modal, the description is used in cart, invoice etc.
        $item_data["content"] = clean_data($this->request->getPost("content"), true);

        //values are cleaned in the method
        $item_data["checkout_fields"] = \App\Libraries\Store_manager::prepare_checkout_fields_from_post($this->request);
    }

    private function _prepare_recurring_data(&$item_data) {
        $recurring = $this->request->getPost("recurring") ? 1 : 0;
        $repeat_type = $this->request->getPost("repeat_type");
        $repeat_every = (int) $this->request->getPost("repeat_every");
        $no_of_cycles = (int) $this->request->getPost("no_of_cycles");

        if ($recurring && !in_array($repeat_type, array("days", "weeks", "months", "years"))) {
            $repeat_type = "months";
        }

        $item_data["recurring"] = $recurring;
        $item_data["repeat_every"] = $recurring ? max(1, $repeat_every) : 0;
        $item_data["repeat_type"] = $recurring ? $repeat_type : NULL;
        $item_data["no_of_cycles"] = $recurring ? max(0, $no_of_cycles) : 0;
    }

    //store options of the item: client portal, price options, page content, buyer inputs and digital delivery
    function store_modal_form() {
        $this->access_only_team_members();
        $this->validate_access_to_items();
        $this->check_module_availability("module_order");

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $model_info = $this->Items_model->get_one($this->request->getPost('id'));
        if (!$model_info->id) {
            show_404();
        }

        $view_data['model_info'] = $model_info;
        return $this->template->view('items/store_modal_form', $view_data);
    }

    function save_store_options() {
        $this->access_only_team_members();
        $this->validate_access_to_items();
        $this->check_module_availability("module_order");

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');
        $item_info = $this->Items_model->get_one($id);
        if (!$item_info->id) {
            show_404();
        }

        $item_data = array();
        if ($this->login_user->is_admin) {
            $item_data["show_in_client_portal"] = $this->request->getPost('show_in_client_portal') ? 1 : 0;
        }

        $this->_prepare_store_options_data($item_data);

        //digital delivery: files and instructions which are available to the buyer after payment
        $timeline_file_path = get_setting("timeline_file_path");
        $files_data = move_files_from_temp_dir_to_permanent_dir($timeline_file_path, "item_delivery");
        $item_data["delivery_files"] = serialize(update_saved_files($timeline_file_path, $item_info->delivery_files, unserialize($files_data)));
        $item_data["delivery_note"] = clean_data($this->request->getPost('delivery_note'), true);

        //plugin fields from the app_hook_item_modal_form_store_options action, cleaned in the method
        $item_data["plugin_data"] = \App\Libraries\Store_manager::prepare_item_plugin_data_from_post($this->request, $item_info);

        if ($this->Items_model->ci_save($item_data, $id)) {
            $this->_item_saved_response($id, $item_info);
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    /* delete or undo an item */

    function delete() {
        $this->access_only_team_members();
        $this->validate_access_to_items();

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');
        if ($this->request->getPost('undo')) {
            if ($this->Items_model->delete($id, true)) {
                echo json_encode(array("success" => true, "id" => $id, "data" => $this->_item_row_data($id), "message" => app_lang('record_undone')));
            } else {
                echo json_encode(array("success" => false, app_lang('error_occurred')));
            }
        } else {
            if ($this->Items_model->delete($id)) {
                $item_info = $this->Items_model->get_one($id);
                echo json_encode(array("success" => true, "id" => $item_info->id, 'message' => app_lang('record_deleted')));
            } else {
                echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
            }
        }
    }

    /* list of items, prepared for datatable  */

    function list_data() {
        $this->access_only_team_members();
        $this->validate_access_to_items();

        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("items", $this->login_user->is_admin, $this->login_user->user_type);

        $category_id = $this->request->getPost('category_id');
        $options = array(
            "category_id" => $category_id,
            "store_status" => get_setting("module_order") ? $this->request->getPost('store_status') : "",
            "custom_fields" => $custom_fields,
            "custom_field_filter" => $this->prepare_custom_field_filter_values("items", $this->login_user->is_admin, $this->login_user->user_type)
        );

        $list_data = $this->Items_model->get_details($options)->getResult();

        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_item_row($data, $custom_fields);
        }
        echo json_encode(array("data" => $result));
    }

    /* return a row of item list table */

    private function _item_row_data($id) {
        $custom_fields = $this->Custom_fields_model->get_available_fields_for_table("items", $this->login_user->is_admin, $this->login_user->user_type);

        $options = array("id" => $id, "custom_fields" => $custom_fields);
        $data = $this->Items_model->get_details($options)->getRow();
        return $this->_make_item_row($data, $custom_fields);
    }

    /* prepare a row of item list table */

    private function _make_item_row($data, $custom_fields) {
        $type = $data->unit_type ? $data->unit_type : "";

        $module_order = get_setting("module_order");

        $store_icons = "";
        if ($module_order) {
            if ($data->recurring && \App\Libraries\Store_manager::can_sell_recurring_items()) {
                $store_icons .= " <span class='text-off' title='" . \App\Libraries\Store_manager::get_billing_cycle_text($data) . "'><i data-feather='refresh-cw' class='icon-14'></i></span>";
            }
            if ($data->delivery_files || $data->delivery_note) {
                $delivery_files = $data->delivery_files ? @unserialize($data->delivery_files) : array();
                if ($data->delivery_note || (is_array($delivery_files) && count($delivery_files))) {
                    $store_icons .= " <span class='text-off' title='" . app_lang("digital_delivery") . "'><i data-feather='download-cloud' class='icon-14'></i></span>";
                }
            }
        }

        //open the store item page in a new tab when the item details are shown on a page
        if ($module_order && get_setting("store_item_view") === "page") {
            $title = anchor(\App\Libraries\Store_manager::get_item_url($data), $data->title, array("title" => app_lang("item_details"), "target" => "_blank"));
        } else {
            $title = modal_anchor(get_uri("items/view"), $data->title, array("title" => app_lang("item_details"), "data-post-id" => $data->id));
        }

        $row_data =  array(
            $title . $store_icons,
            custom_nl2br($data->description ? $data->description : "")
        );

        //available in the store (client portal) or not
        if ($module_order) {
            $row_data[] = $data->show_in_client_portal ? "<span title='" . app_lang("showing_in_client_portal") . "'><i data-feather='shopping-bag' class='icon-16'></i></span>" : "<span class='text-off'>-</span>";
        }

        $row_data = array_merge($row_data, array(
            $data->category_title ? $data->category_title : "-",
            $type,
            to_decimal_format($data->rate)
        ));

        foreach ($custom_fields as $field) {
            $cf_id = "cfv_" . $field->id;
            $row_data[] = get_custom_field_output($field->field_type, $data->$cf_id);
        }

        $store_option = "";
        if ($module_order) {
            $store_option = \App\Libraries\Store_manager::get_store_options_modal_anchor($data, "<i data-feather='package' class='icon-16'></i>", array("class" => "edit"));
        }

        $row_data[] = $store_option . modal_anchor(get_uri("items/modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('edit_item'), "data-post-id" => $data->id))
            . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("items/delete"), "data-action" => "delete"));

        return $row_data;
    }

    function view() {
        $this->access_only_team_members();
        $this->validate_access_to_items();

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $model_info = $this->Items_model->get_details(array("id" => $this->request->getPost('id'), "login_user_id" => $this->login_user->id))->getRow();
        if (!$model_info) {
            show_404();
        }

        $view_data['model_info'] = $model_info;
        $view_data['checkout_fields'] = \App\Libraries\Store_manager::get_checkout_fields($model_info);
        $view_data["client_info"] = $this->Clients_model->get_one($this->login_user->client_id);
        $view_data['custom_fields_list'] = $this->Custom_fields_model->get_combined_details("items", $model_info->id, $this->login_user->is_admin, $this->login_user->user_type)->getResult();

        return $this->template->view('items/view', $view_data);
    }

    //tile of a video link (youtube, vimeo...) for the media list of the item modal
    function video_link_media() {
        $this->access_only_team_members();
        $this->validate_access_to_items();

        $video_info = \App\Libraries\Item_media::get_video_url_info($this->request->getPost("video_url"));
        if (!$video_info) {
            echo json_encode(array("success" => false, "message" => app_lang("invalid_url") . " " . app_lang("video_link_placeholder")));
            return;
        }

        $media = \App\Libraries\Item_media::get_media(array("file_name" => "", "video_url" => $video_info["url"]));
        echo json_encode(array("success" => true, "html" => view("items/media_tile", array("media" => $media))));
    }

    private function _validate_excel_import_access() {
        return ($this->access_only_team_members() && $this->validate_access_to_items());
    }

    private function _get_controller_slag() {
        return "items";
    }

    private function _get_custom_field_context() {
        return "items";
    }

    private function _get_headers_for_import() {
        return array(
            array("name" => "title", "required" => true, "required_message" => sprintf(app_lang("import_error_field_required"), app_lang("title"))),
            array("name" => "description"),
            array("name" => "category", "required" => true, "required_message" => sprintf(app_lang("import_error_field_required"), app_lang("category"))),
            array("name" => "unit_type"),
            array("name" => "rate", "required" => true, "required_message" => sprintf(app_lang("import_error_field_required"), app_lang("rate"))),
            array("name" => "show_in_client_portal")
        );
    }

    function download_sample_excel_file() {
        $this->access_only_team_members();
        $this->validate_access_to_items();
        return $this->download_app_files(get_setting("system_file_path"), serialize(array(array("file_name" => "import-items-sample.xlsx"))));
    }

    private function _init_required_data_before_starting_import() {
        $categories = $this->Item_categories_model->get_details()->getResult();
        $categories_id_by_title = array();
        foreach ($categories as $category) {
            $categories_id_by_title[$category->title] = $category->id;
        }

        $this->categories_id_by_title = $categories_id_by_title;
    }

    private function _save_a_row_of_excel_data($row_data) {
        $item_data_array = $this->_prepare_item_data($row_data);
        $item_data = get_array_value($item_data_array, "item_data");

        //couldn't prepare valid data
        if (!($item_data && count($item_data) > 1)) {
            return false;
        }

        //save item data
        $saved_id = $this->Items_model->ci_save($item_data);
        if (!$saved_id) {
            return false;
        }
    }

    private function _prepare_item_data($row_data) {

        $item_data = array();

        foreach ($row_data as $column_index => $value) {
            if (!$value) {
                continue;
            }

            $column_name = $this->_get_column_name($column_index);
            if ($column_name == "category") {
                $category_id = get_array_value($this->categories_id_by_title, $value);
                if ($category_id) {
                    $item_data["category_id"] = $category_id;
                } else {
                    $category_data = array("title" => $value);
                    $saved_category_id = $this->Item_categories_model->ci_save($category_data);
                    $item_data["category_id"] = $saved_category_id;
                    $this->categories_id_by_title[$value] = $saved_category_id;
                }
            } else if ($column_name == "rate") {
                $item_data["rate"] = unformat_currency($value);
            } else if ($column_name == "show_in_client_portal") {
                $item_data["show_in_client_portal"] = ($value === "Yes" ? 1 : "");
            } else {
                $item_data[$column_name] = $value;
            }
        }

        return array(
            "item_data" => $item_data
        );
    }
}

/* End of file items.php */
/* Location: ./app/controllers/items.php */