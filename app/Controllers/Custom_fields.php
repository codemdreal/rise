<?php

namespace App\Controllers;

use App\Libraries\Custom_field_display;

class Custom_fields extends Security_Controller {

    function __construct() {
        parent::__construct();
        $this->access_only_admin_or_settings_admin();
    }

    function index() {
        app_redirect("custom_fields/view");
    }

    function view($tab = "clients") {
        $contexts = Custom_field_display::get_contexts();
        $tab = clean_data($tab);
        if (!array_key_exists($tab, $contexts)) {
            $tab = array_key_first($contexts);
        }

        $view_data["tab"] = $tab;
        $view_data["contexts"] = $contexts;
        $view_data["field_counts"] = $this->Custom_fields_model->get_count_by_context();
        return $this->template->rander("custom_fields/settings/index", $view_data);
    }

    //add/edit fields
    function modal_form() {
        $id = $this->request->getPost('id');
        validate_numeric_value($id);

        $model_info = $this->Custom_fields_model->get_one($id);
        $related_to = $model_info->related_to;
        if (!$related_to) {
            $related_to = $this->request->getPost("related_to");
        }
        $related_to = clean_data($related_to);
        $view_data['model_info'] = $model_info;
        $view_data['related_to'] = $related_to;
        $view_data['document_flags'] = $this->_get_document_flags($related_to);
        $view_data['positions'] = Custom_field_display::get_positions($related_to);
        $view_data['display_settings'] = Custom_field_display::get_settings((object) array("related_to" => $related_to, "display_settings" => $model_info->id ? $model_info->display_settings : ""));

        return $this->template->view('custom_fields/settings/modal_form', $view_data);
    }

    //save/update custom field
    function save() {

        $id = $this->request->getPost('id');

        $validate = array(
            "id" => "numeric",
            "title" => "required",
            "related_to" => "required"
        );

        //field type is required when inserting
        if (!$id) {
            $validate["field_type"] = "required";
        }

        $this->validate_submitted_data($validate);

        $related_to = $this->request->getPost('related_to');

        $data = array(
            "title" => $this->request->getPost('title'),
            "title_language_key" => $this->request->getPost('title_language_key'),
            "placeholder" => $this->request->getPost('placeholder'),
            "placeholder_language_key" => $this->request->getPost('placeholder_language_key'),
            "template_variable_name" => $this->request->getPost('template_variable_name') ? strtoupper($this->request->getPost('template_variable_name')) : "",
            "required" => $this->request->getPost('required') ? 1 : 0,
            "add_filter" => $this->request->getPost('add_filter') ? 1 : 0,
            "show_in_table" => $this->request->getPost('show_in_table') ? 1 : 0,
            "show_in_invoice" => $this->request->getPost('show_in_invoice') ? 1 : 0,
            "show_in_subscription" => $this->request->getPost('show_in_subscription') ? 1 : 0,
            "show_in_estimate" => $this->request->getPost('show_in_estimate') ? 1 : 0,
            "show_in_contract" => $this->request->getPost('show_in_contract') ? 1 : 0,
            "show_in_proposal" => $this->request->getPost('show_in_proposal') ? 1 : 0,
            "show_in_order" => $this->request->getPost('show_in_order') ? 1 : 0,
            "visible_to_admins_only" => $this->request->getPost('visible_to_admins_only') ? 1 : 0,
            "hide_from_clients" => $this->request->getPost('hide_from_clients') ? 1 : 0,
            "disable_editing_by_clients" => $this->request->getPost('disable_editing_by_clients') ? 1 : 0,
            "editable_by_admins_only" => $this->request->getPost('editable_by_admins_only') ? 1 : 0,
            "show_in_embedded_form" => $this->request->getPost('show_in_embedded_form') ? 1 : 0,
            "show_on_kanban_card" => $this->request->getPost('show_on_kanban_card') ? 1 : 0,
            "related_to" => $this->request->getPost('related_to'),
            "options" => $this->request->getPost('options') ? $this->request->getPost('options') : "",
            "display_settings" => Custom_field_display::prepare_settings_from_post($this->request, $related_to)
        );

        if (!$id) {
            $data["field_type"] = $this->request->getPost('field_type');
        }


        if (!$id) {
            //get sort value
            $max_sort_value = $this->Custom_fields_model->get_max_sort_value($related_to);
            $data["sort"] = $max_sort_value * 1 + 1; //increase sort value
        }

        $display_settings = $data["display_settings"]; //already validated json, keep it as is
        $data = clean_data($data);
        $data["display_settings"] = $display_settings;

        $save_id = $this->Custom_fields_model->ci_save($data, $id);
        if ($save_id) {
            echo json_encode(array("success" => true, "data" => $this->_row_data($save_id), 'newData' => $id ? false : true, 'id' => $save_id, 'message' => app_lang('record_saved')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('error_occurred')));
        }
    }

    //prepare the compact field rows of a context
    function list_data($related_to) {
        $related_to = clean_data($related_to);

        $options = array("related_to" => $related_to);
        $list_data = $this->Custom_fields_model->get_details($options)->getResult();
        $result = array();
        foreach ($list_data as $data) {
            $result[] = $this->_make_field_row($data);
        }
        echo json_encode(array("data" => $result, "count" => count($result)));
    }

    //get a row of fields list
    private function _row_data($id) {
        $options = array("id" => $id);
        $data = $this->Custom_fields_model->get_details($options)->getRow();
        return $this->_make_field_row($data);
    }

    //prepare a row of fields list: drag handle, icon, title, the input of the field and the settings that are set (visibility, where it's shown)
    private function _make_field_row($data) {
        //title - required
        $title = "<span class='cf-field-title-text'>" . Custom_field_display::get_field_title($data) . "</span>"
            . ($data->required ? "<span class='cf-field-meta'> - " . app_lang("required") . "</span>" : "");

        //the actual input, options are shown inside it
        $placeholder = $data->placeholder_language_key ? app_lang($data->placeholder_language_key) : $data->placeholder;
        $input = "<div class='cf-field-input'>" . $this->template->view("custom_fields/input_" . $data->field_type, array("field_info" => $data, "placeholder" => $placeholder)) . "</div>";

        //detail lines: icon + values, only for the settings that are set
        $lines = array();

        //visibility and the places where it's shown, on one line
        $groups = array();

        $visibility_icons = array("visible_to_admins_only" => "shield", "hide_from_clients" => "eye-off", "disable_editing_by_clients" => "lock", "editable_by_admins_only" => "edit");
        foreach ($visibility_icons as $option => $visibility_icon) {
            if ($data->$option) {
                $groups[] = $this->_field_detail_group($visibility_icon, "", app_lang($option));
            }
        }

        $shown_in = array();
        foreach (array("show_in_table", "add_filter", "show_on_kanban_card", "show_in_embedded_form") as $option) {
            if ($data->$option) {
                $shown_in[] = app_lang($option);
            }
        }
        foreach ($this->_get_document_flags($data->related_to) as $flag => $flag_title) {
            if ($data->$flag) {
                $shown_in[] = app_lang($flag_title);
            }
        }

        $positions = Custom_field_display::get_positions($data->related_to);
        $settings = Custom_field_display::get_settings($data);
        foreach ($settings["positions"] as $position) {
            $position_info = get_array_value($positions, $position);
            if ($position_info) {
                $shown_in[] = app_lang(get_array_value($position_info, "title"));
            }
        }
        if ($shown_in) {
            $groups[] = $this->_field_detail_group("monitor", "", implode(", ", $shown_in));
        }

        if ($groups) {
            $lines[] = implode("", $groups);
        }

        if ($data->template_variable_name) {
            $lines[] = $this->_field_detail_group("code", app_lang("template_variable_name"), "<span class='cf-code'>{" . esc($data->template_variable_name) . "}</span>");
        }

        $details_html = "";
        foreach ($lines as $line) {
            $details_html .= "<div class='cf-field-detail'>" . $line . "</div>";
        }

        $icon = Custom_field_display::render_icon($data);

        $actions = modal_anchor(get_uri("custom_fields/modal_form"), "<i data-feather='edit' class='icon-16'></i>", array("class" => "edit", "title" => app_lang('edit_field'), "data-post-id" => $data->id))
            . js_anchor("<i data-feather='x' class='icon-16'></i>", array('title' => app_lang('delete_field'), "class" => "delete", "data-id" => $data->id, "data-action-url" => get_uri("custom_fields/delete"), "data-action" => "delete-custom-field"));

        return "<div class='cf-field-row field-row' data-id='$data->id'>"
            . "<span class='move-icon cf-field-move'><i data-feather='menu' class='icon-16'></i></span>"
            . "<span class='cf-field-icon'>" . $icon . "</span>"
            . "<div class='cf-field-main'>"
            . "<div class='cf-field-title'>" . $title . "</div>"
            . $input
            . ($details_html ? "<div class='cf-field-details'>" . $details_html . "</div>" : "")
            . "</div>"
            . "<div class='cf-field-actions'>" . $actions . "</div>"
            . "</div>";
    }

    //one icon + value group of a field row (label is optional)
    private function _field_detail_group($icon, $label, $value) {
        return "<span class='cf-field-detail-group'><i data-feather='$icon' class='icon-14'></i>"
            . ($label ? "<span class='cf-field-detail-label'>" . $label . ":</span>" : "")
            . "<span>" . $value . "</span></span>";
    }

    //document flags (PDF/preview) of a context: column => language key
    private function _get_document_flags($related_to) {
        $flags = array(
            "clients" => array("show_in_invoice" => "show_in_invoice"),
            "invoices" => array("show_in_invoice" => "show_in_invoice"),
            "subscriptions" => array("show_in_subscription" => "show_in_subscription"),
            "estimates" => array("show_in_estimate" => "show_in_estimate"),
            "contracts" => array("show_in_contract" => "show_in_contract"),
            "proposals" => array("show_in_proposal" => "show_in_proposal"),
            "orders" => array("show_in_order" => "show_in_order")
        );

        return get_array_value($flags, $related_to) ? get_array_value($flags, $related_to) : array();
    }

    //update the sort value for the fields
    function update_field_sort_values($id = 0) {

        $sort_values = $this->request->getPost("sort_values");
        if ($sort_values) {

            //extract the values from the comma separated string
            $sort_array = explode(",", $sort_values);

            //update the value in db
            foreach ($sort_array as $value) {
                $sort_item = explode("-", $value); //extract id and sort value

                $id = get_array_value($sort_item, 0);
                $sort = get_array_value($sort_item, 1);

                $data = array("sort" => $sort);
                $this->Custom_fields_model->ci_save($data, $id);
            }
        }
    }

    //delete/undo field
    function delete() {

        $this->validate_submitted_data(array(
            "id" => "required|numeric"
        ));

        $id = $this->request->getPost('id');

        if ($this->Custom_fields_model->delete($id)) {
            echo json_encode(array("success" => true, 'message' => app_lang('record_deleted')));
        } else {
            echo json_encode(array("success" => false, 'message' => app_lang('record_cannot_be_deleted')));
        }
    }
}

/* End of file custom_fields.php */
/* Location: ./app/controllers/custom_fields.php */