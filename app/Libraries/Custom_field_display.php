<?php

namespace App\Libraries;

/**
 * Custom field contexts, display positions and rendering.
 *
 * A custom field can be shown on extra places (positions) of a page, ex: the invoice right panel or
 * below the buy button of a store item. The chosen positions and the design (label, style, icon)
 * are stored as JSON in custom_fields.display_settings.
 *
 * Plugins can add their own positions with the filter app_filter_custom_field_positions and show them with
 * Custom_field_display::render($fields, "my_position").
 */
class Custom_field_display {

    const STYLES = array("list", "stacked", "highlight");

    //contexts that clients can see (the hide from clients option applies)
    const CLIENT_CONTEXTS = array("clients", "client_contacts", "projects", "tasks", "tickets", "invoices", "estimates", "orders", "timesheets", "project_files", "proposals", "contracts", "subscriptions", "items");

    private static $positions_cache = array();

    /**
     * All custom field contexts, grouped for the settings page.
     * Each context: group, title (language key) and if the related module is enabled.
     */
    public static function get_contexts() {
        $timesheet_enabled = get_setting("module_project_timesheet") || get_setting("module_ticket_timesheet") || get_setting("module_general_task_timesheet");

        $contexts = array(
            "clients" => array("group" => "custom_field_group_clients_leads", "title" => "clients", "enabled" => true),
            "client_contacts" => array("group" => "custom_field_group_clients_leads", "title" => "client_contacts", "enabled" => true),
            "leads" => array("group" => "custom_field_group_clients_leads", "title" => "leads", "enabled" => get_setting("module_lead") ? true : false),
            "lead_contacts" => array("group" => "custom_field_group_clients_leads", "title" => "lead_contacts", "enabled" => get_setting("module_lead") ? true : false),

            "invoices" => array("group" => "sales", "title" => "invoices", "enabled" => get_setting("module_invoice") ? true : false),
            "estimates" => array("group" => "sales", "title" => "estimates", "enabled" => get_setting("module_estimate") ? true : false),
            "proposals" => array("group" => "sales", "title" => "proposals", "enabled" => get_setting("module_proposal") ? true : false),
            "contracts" => array("group" => "sales", "title" => "contracts", "enabled" => get_setting("module_contract") ? true : false),
            "orders" => array("group" => "sales", "title" => "orders", "enabled" => get_setting("module_order") ? true : false),
            "subscriptions" => array("group" => "sales", "title" => "subscriptions", "enabled" => get_setting("module_subscription") ? true : false),
            "expenses" => array("group" => "sales", "title" => "expenses", "enabled" => get_setting("module_expense") ? true : false),
            "items" => array("group" => "sales", "title" => "items", "enabled" => true),
            "companies" => array("group" => "sales", "title" => "companies", "enabled" => true),

            "projects" => array("group" => "custom_field_group_projects_work", "title" => "projects", "enabled" => true),
            "tasks" => array("group" => "custom_field_group_projects_work", "title" => "tasks", "enabled" => true),
            "project_files" => array("group" => "custom_field_group_projects_work", "title" => "project_files", "enabled" => true),
            "timesheets" => array("group" => "custom_field_group_projects_work", "title" => "timesheets", "enabled" => $timesheet_enabled ? true : false),
            "tickets" => array("group" => "custom_field_group_projects_work", "title" => "tickets", "enabled" => get_setting("module_ticket") ? true : false),
            "events" => array("group" => "custom_field_group_projects_work", "title" => "events", "enabled" => get_setting("module_event") ? true : false),

            "team_members" => array("group" => "team", "title" => "team_members", "enabled" => true),

        );

        $contexts = app_hooks()->apply_filters("app_filter_custom_field_contexts", $contexts);

        return array_filter($contexts, function ($context) {
            return get_array_value($context, "enabled");
        });
    }

    /**
     * Display positions of a context.
     * key => array(title => language key, description => optional language key, pdf => true if the place is a document/PDF (inline styles only), default => true for fields without settings)
     */
    public static function get_positions($related_to) {
        if (isset(self::$positions_cache[$related_to])) {
            return self::$positions_cache[$related_to];
        }

        $positions = array();

        if ($related_to === "invoices") {
            $positions = array(
                "invoice_right_panel" => array("title" => "cf_position_invoice_right_panel"),
                "invoice_below_document" => array("title" => "cf_position_invoice_below_document", "pdf" => true),
            );
        } else if ($related_to === "items") {
            $positions = array(
                "item_below_description" => array("title" => "cf_position_item_below_description"),
                "item_below_buy_button" => array("title" => "cf_position_item_below_buy_button"),
                "item_info_list" => array("title" => "cf_position_item_info_list", "default" => true),
                "item_details_tab" => array("title" => "cf_position_item_details_tab"),
            );
        }

        $positions = app_hooks()->apply_filters("app_filter_custom_field_positions", $positions, $related_to);
        if (!is_array($positions)) {
            $positions = array();
        }

        self::$positions_cache[$related_to] = $positions;
        return $positions;
    }

    /**
     * Decoded display settings of a field with defaults.
     * Fields saved before display settings existed get the default positions of their context.
     */
    public static function get_settings($field) {
        $saved = (isset($field->display_settings) && $field->display_settings) ? json_decode($field->display_settings, true) : null;
        $related_to = isset($field->related_to) ? $field->related_to : "";
        $is_saved = is_array($saved);

        if (!$is_saved) {
            $positions = array();
            foreach (self::get_positions($related_to) as $key => $position) {
                if (get_array_value($position, "default")) {
                    $positions[] = $key;
                }
            }

            $saved = array("positions" => $positions);
        }

        $style = get_array_value($saved, "style");
        $icon = get_array_value($saved, "icon");

        return array(
            "positions" => is_array(get_array_value($saved, "positions")) ? $saved["positions"] : array(),
            "show_label" => array_key_exists("show_label", $saved) ? ($saved["show_label"] ? 1 : 0) : 1,
            "style" => in_array($style, self::STYLES) ? $style : "list",
            "icon" => self::is_valid_icon($icon) ? $icon : "",
            "saved" => $is_saved //false for fields saved before display settings existed
        );
    }

    /**
     * Prepare the display settings json from the posted values (only known positions/styles are kept).
     */
    public static function prepare_settings_from_post($request, $related_to) {
        $known_positions = array_keys(self::get_positions($related_to));

        $posted_positions = $request->getPost("display_positions");
        $positions = array();
        if (is_array($posted_positions)) {
            foreach ($posted_positions as $position) {
                if (in_array($position, $known_positions, true) && !in_array($position, $positions, true)) {
                    $positions[] = $position;
                }
            }
        }

        $style = $request->getPost("display_style");
        $icon = $request->getPost("display_icon");

        return json_encode(array(
            "positions" => $positions,
            "show_label" => $request->getPost("display_show_label") ? 1 : 0,
            "style" => in_array($style, self::STYLES, true) ? $style : "list",
            "icon" => self::is_valid_icon($icon) ? $icon : ""
        ));
    }

    public static function is_valid_icon($icon) {
        return $icon && is_string($icon) && preg_match('/^[a-z0-9-]{1,40}$/', $icon);
    }

    /**
     * Get the fields of a position from an already loaded field list (ex: Custom_fields_model::get_combined_details).
     * Visibility (admins only / hidden from clients) is already applied by that query.
     */
    public static function get_position_fields($fields, $position) {
        $result = array();
        if (!$fields || !$position) {
            return $result;
        }

        foreach ($fields as $field) {
            $value = isset($field->value) ? $field->value : "";
            if ($value === null || $value === "") {
                continue;
            }

            $settings = self::get_settings($field);
            if (in_array($position, $settings["positions"], true)) {
                $field->display = $settings;
                $result[] = $field;
            }
        }

        return $result;
    }

    /**
     * Render the fields of a position.
     * Options: pdf => true for document/PDF output (inline styles), class => extra wrapper class.
     */
    public static function render($fields, $position, $options = array()) {
        $position_fields = self::get_position_fields($fields, $position);
        if (!$position_fields) {
            return "";
        }

        $view = get_array_value($options, "pdf") ? "custom_fields/display/position_pdf" : "custom_fields/display/position";

        return view($view, array(
            "fields" => $position_fields,
            "position" => $position,
            "extra_class" => get_array_value($options, "class")
        ));
    }

    /**
     * One field on a details page or in a document, with its label, style and icon settings.
     * $field: a get_combined_details row (title, field_type, value) or a Custom_field_values_model row (custom_field_title, custom_field_type, value).
     * Options:
     *   document => true for the document parts shared by the preview and the PDF (invoice, estimate...): inline styles only, no icon
     *   bold_label => label in <strong> (list style)
     *   type_icon => true to show the field type icon for fields saved before display settings existed (cards that always had icons)
     * The list style (default) shows "Title: value" like before display settings existed.
     */
    public static function render_field($field, $options = array()) {
        $settings = self::get_settings($field);
        $field_type = self::_get_field_type($field);
        $title = isset($field->custom_field_title) ? $field->custom_field_title : (isset($field->title) ? $field->title : "");
        if (isset($field->title_language_key) && $field->title_language_key) {
            $title = app_lang($field->title_language_key);
        }

        $value_html = view("custom_fields/output_" . $field_type, array("value" => isset($field->value) ? $field->value : ""));
        $label = $settings["show_label"] ? $title : "";
        $bold_label = get_array_value($options, "bold_label");

        if (get_array_value($options, "document")) {
            //TCPDF supports only simple inline styles, so keep it to spans and line breaks
            if ($settings["style"] === "stacked") {
                return ($label ? "<span style=\"color: #888; font-size: 90%;\">" . $label . "</span><br />" : "") . $value_html;
            }

            $html = $label ? ($bold_label ? "<strong>" . $label . ": </strong>" : $label . ": ") : "";
            $html .= $value_html;

            if ($settings["style"] === "highlight") {
                return "<span style=\"background-color: #f4f5f7;\">&nbsp;" . $html . "&nbsp;</span>";
            }

            return $html;
        }

        if (!$settings["icon"] && !$settings["saved"] && get_array_value($options, "type_icon")) {
            $settings["icon"] = self::get_type_icon($field_type);
        }

        return "<div class='cf-display'>" . self::item_html($title, $value_html, $settings, array("inline_list" => true, "bold_label" => $bold_label)) . "</div>";
    }

    /**
     * Markup of one field item (shared by the display positions and render_field), the icon is inside the item.
     * Options: inline_list => list style as "Title: value" (details pages) instead of label left / value right, bold_label => label in <strong> for inline_list.
     */
    public static function item_html($title, $value_html, $display, $options = array()) {
        $style = $display["style"];
        $inline_list = $style === "list" && get_array_value($options, "inline_list");

        $icon = $display["icon"] ? "<span class='cf-display-icon'><i data-feather='" . $display["icon"] . "' class='icon-16'></i></span>" : "";

        if ($inline_list) {
            $body = $display["show_label"] ? (get_array_value($options, "bold_label") ? "<strong>" . $title . ": </strong>" : $title . ": ") : "";
            $body .= $value_html;
            $class = "cf-display-inline";
        } else {
            $body = $display["show_label"] ? "<span class='cf-display-label'>" . $title . "</span>" : "";
            $body .= "<span class='cf-display-value'>" . $value_html . "</span>";
            $class = "cf-display-" . $style;
        }

        return "<div class='cf-display-item " . $class . "'>" . $icon . "<div class='cf-display-body'>" . $body . "</div></div>";
    }

    /**
     * Icon of a field: the one chosen in its display settings, else the field type icon (settings page list).
     */
    public static function render_icon($field) {
        $settings = self::get_settings($field);
        $icon = $settings["icon"] ? $settings["icon"] : self::get_type_icon(self::_get_field_type($field));
        return "<i data-feather='" . $icon . "' class='icon-16'></i>";
    }

    /**
     * Default icon of a field type.
     */
    public static function get_type_icon($field_type) {
        $icons = array(
            "textarea" => "message-square",
            "email" => "mail",
            "date" => "calendar",
            "time" => "clock",
            "number" => "hash",
            "external_link" => "external-link",
            "select" => "square",
            "multi_select" => "square",
            "multiple_choice" => "square",
            "checkboxes" => "square"
        );

        return get_array_value($icons, $field_type) ? $icons[$field_type] : "hexagon";
    }

    private static function _get_field_type($field) {
        return isset($field->custom_field_type) ? $field->custom_field_type : (isset($field->field_type) ? $field->field_type : "text");
    }

    /**
     * Title of a field (language key aware).
     */
    public static function get_field_title($field) {
        if (isset($field->title_language_key) && $field->title_language_key) {
            return app_lang($field->title_language_key);
        }

        return isset($field->title) ? $field->title : "";
    }
}
