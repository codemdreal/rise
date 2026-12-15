<?php

use App\Controllers\Security_Controller;

/**
 * dynamically generate the activity logs for projects
 *
 * @param string $log_type
 * @param string $field
 * @param string $value
 * @return html
 */
if (!function_exists('get_activity_log_model_schema')) {

    function get_activity_log_model_schema($log_type) {
        static $schemas = array();

        if (!array_key_exists($log_type, $schemas)) {
            $models = array(
                "task" => "Tasks_model",
                "milestone" => "Milestones_model",
                "project_comment" => "Project_comments_model",
                "project_file" => "Project_files_model",
                "file_comment" => "Project_comments_model",
                "task_comment" => "Project_comments_model"
            );

            $model = get_array_value($models, $log_type);
            $schemas[$log_type] = $model ? model("App\\Models\\" . $model)->schema() : array();
        }

        return $schemas[$log_type];
    }
}

if (!function_exists('get_activity_log_linked_value')) {

    /**
     * get the label of a linked (foreign key) value, cached per request
     */
    function get_activity_log_linked_value($log_type, $field, $value, $schema_info) {
        static $cache = array();

        $linked_model = get_array_value($schema_info, "linked_model");
        if (!$value || !$linked_model) {
            return $value;
        }

        $link_type = get_array_value($schema_info, "link_type");
        $cache_key = get_class($linked_model) . "|" . $link_type . "|" . $log_type . "|" . $field . "|" . $value;
        if (array_key_exists($cache_key, $cache)) {
            return $cache[$cache_key];
        }

        if ($link_type === "user_group_list") {
            $info = $linked_model->user_group_names($value);
        } else if ($link_type === "label_group_list") {
            $info = $linked_model->label_group_list($value);
        } else {
            $info = $linked_model->get_one($value);
        }

        $label = "";
        if ($log_type === "task" && $field === "status_id" && $info && !empty($info->key_name)) {
            //for task status, we have to check the language key
            $label = app_lang($info->key_name);
        } else if ($info) {
            $label_fields = get_array_value($schema_info, "label_fields");
            foreach ((is_array($label_fields) ? $label_fields : array()) as $label_field) {
                if (isset($info->$label_field)) {
                    $label .= $info->$label_field . " ";
                }
            }
        }

        $cache[$cache_key] = trim($label);
        return $cache[$cache_key];
    }
}

if (!function_exists('get_change_logs')) {

    function get_change_logs($log_type, $field, $value) {
        $from_value = get_array_value($value, "from");
        $to_value = get_array_value($value, "to");

        $from_value = is_null($from_value) || is_array($from_value) ? "" : (string) $from_value;
        $to_value = is_null($to_value) || is_array($to_value) ? "" : (string) $to_value;

        $changes = "";

        $model_schema = get_activity_log_model_schema($log_type);
        $schema_info = get_array_value($model_schema, $field) ? get_array_value($model_schema, $field) : get_change_logs_of_custom_fields($field);
        if ($schema_info) {
            //prepare change value
            if (get_array_value($schema_info, "type") === "int") {

                if ($field === "sort") {
                    if ($from_value > $to_value) {
                        $changes = app_lang("moved_up");
                    } else {
                        $changes = app_lang("moved_down");
                    }
                } else {
                    $changes = "<del>" . esc($from_value) . "</del> <ins>" . esc($to_value) . "</ins>";
                }
            } else if (get_array_value($schema_info, "type") === "text") {
                
                $changes = get_html_diff($from_value, $to_value);
                $changes = htmlspecialchars_decode(htmlentities($changes));
            } else if (get_array_value($schema_info, "type") === "foreign_key") {
                $from_value = get_activity_log_linked_value($log_type, $field, $from_value, $schema_info);
                $to_value = get_activity_log_linked_value($log_type, $field, $to_value, $schema_info);

                $changes = "<del>" . esc($from_value) . "</del> <ins>" . esc($to_value) . "</ins>";
            } else if (get_array_value($schema_info, "type") === "language_key") {
                $changes = "<del>" . esc(app_lang($from_value)) . "</del> <ins>" . esc(app_lang($to_value)) . "</ins>";
            } else if (get_array_value($schema_info, "type") === "date") {
                if (is_date_exists($from_value)) {
                    $from_value = format_to_date($from_value, false);
                }

                if (is_date_exists($to_value)) {
                    $to_value = format_to_date($to_value, false);
                }

                $changes = "<del>" . esc($from_value) . "</del> <ins>" . esc($to_value) . "</ins>";
            } else if (get_array_value($schema_info, "type") === "time") {
                $changes = "<del>" . esc($from_value) . "</del> <ins>" . esc($to_value) . "</ins>";
            } else if (get_array_value($schema_info, "type") === "date_time") {
                if (get_time_from_datetime($from_value) == get_time_from_datetime($to_value)) {
                    $changes = "<del>" . format_to_date($from_value) . "</del> <ins>" . format_to_date($to_value) . "</ins>";
                } else if (get_date_from_datetime($from_value) == get_date_from_datetime($to_value)) {
                    $changes = "<del>" . format_to_time($from_value) . "</del> <ins>" . format_to_time($to_value) . "</ins>";
                } else {
                    $changes = "<del>" . format_to_datetime($from_value, false) . "</del> <ins>" . format_to_datetime($to_value, false) . "</ins>";
                }
            } else {
                $changes = "<del>" . esc($from_value) . "</del> <ins>" . esc($to_value) . "</ins>";
            }

            return "<span class='activity-log-change-label'>" . esc(get_array_value($schema_info, "label")) . ":</span> " . $changes;
        } else {
            return false;
        }
    }
}

if (!function_exists('get_html_diff')) {

    function get_html_diff($old_html, $new_html) {
        // Ensure empty strings if the input is empty
        $old_html = $old_html ? $old_html : "";
        $new_html = $new_html ? $new_html : "";

        $new_html = preg_replace('/(<\/(p|li|h1)>)(?=\S)/', '$1 ', $new_html);
        $old_html = preg_replace('/(<\/(p|li|h1)>)(?=\S)/', '$1 ', $old_html);


        // Strip HTML tags for comparison
        $old_plain_text = strip_tags($old_html);
        $new_plain_text = strip_tags($new_html);

        // Split plain text into words
        $old_words = preg_split('/\s+/', ($old_plain_text), -1, PREG_SPLIT_NO_EMPTY);
        $new_words = preg_split('/\s+/', ($new_plain_text), -1, PREG_SPLIT_NO_EMPTY);

        // Initialize final output and indexes
        $final_output = '';
        $old_index = 0;
        $new_index = 0;

        // Temporary variables to collect changes
        $added_words = [];
        $removed_words = [];

        while ($old_index < count($old_words) || $new_index < count($new_words)) {
            if ($old_index < count($old_words) && $new_index < count($new_words) && get_array_value($old_words, $old_index) === get_array_value($new_words, $new_index)) {
                // Both texts are the same
                // Output any collected changes before moving on
                if (!empty($removed_words)) {
                    $final_output .= '<del class="diffdel">' . implode(' ', $removed_words) . '</del> ';
                    $removed_words = [];
                }
                if (!empty($added_words)) {
                    $final_output .= '<ins class="diffins">' . implode(' ', $added_words) . '</ins> ';
                    $added_words = [];
                }
                // Add common word to final output
                $final_output .= htmlspecialchars(get_array_value($old_words, $old_index)) . ' ';
                $old_index++;
                $new_index++;
            } else {
                // If the words are different, check which one to process
                if ($new_index < count($new_words) && ($old_index >= count($old_words) ||  get_array_value($new_words, $new_index) !== get_array_value($old_words, $old_index))) {
                    // New word added
                    $added_words[] = htmlspecialchars(get_array_value($new_words, $new_index));
                    $new_index++;
                }

                if ($old_index < count($old_words) && ($new_index >= count($new_words) || get_array_value($old_words, $old_index) !== get_array_value($new_words, $new_index))) {
                    // Old word removed
                    $removed_words[] = htmlspecialchars(get_array_value($old_words, $old_index));
                    $old_index++;
                }
            }
        }

        // Output any remaining collected changes
        if (!empty($removed_words)) {
            $final_output .= '<del class="diffdel">' . implode(' ', $removed_words) . '</del> ';
        }

        if (!empty($added_words)) {
            $final_output .= '<ins class="diffins">' . implode(' ', $added_words) . '</ins> ';
        }

        // Trim whitespace and return
        return trim($final_output);
    }
}

/**
 * get change logs of custom fields
 *
 * @param string $log_type
 * @return array
 */
if (!function_exists('get_change_logs_of_custom_fields')) {

    function get_change_logs_of_custom_fields($field, $is_notification = false) {
        $field = (string) $field;
        $login_user = Security_Controller::get_shared_login_user();

        $start = strpos($field, '[:');
        $end = strpos($field, ':]', $start + 1);
        $length = $end - $start;

        $custom_field_data = substr($field, $start + 2, $length - 2);
        $custom_field_label = preg_replace('~\[:.*\:]~', "", $field);

        $explode_custom_fields_data = explode(",", $custom_field_data);

        $custom_field_type = get_array_value($explode_custom_fields_data, "1");
        $visible_to_admins_only = get_array_value($explode_custom_fields_data, "2");
        $hide_from_clients = get_array_value($explode_custom_fields_data, "3");

        if ($is_notification && !$visible_to_admins_only) {
            return "all";
        } else if ($is_notification && $visible_to_admins_only) {
            return "admins_only";
        } else {
            //we have to check if there has any restriction
            if (($visible_to_admins_only && !$login_user->is_admin) || ($hide_from_clients && !$visible_to_admins_only && $login_user->user_type == "client")) {
                return false;
            } else {
                if ($custom_field_type == "date") {
                    return array(
                        "label" => $custom_field_label,
                        "type" => "date"
                    );
                } else {
                    return array(
                        "label" => $custom_field_label,
                        "type" => "text"
                    );
                }
            }
        }
    }
}


/**
 * escaped link to an external url (only http/https urls are linked)
 */
if (!function_exists('get_activity_log_external_link')) {

    function get_activity_log_external_link($url, $text) {
        $text = esc((string) $text);
        $url = (string) $url;
        if (!preg_match('~^https?://~i', $url)) {
            return $text;
        }

        return "<a href='" . esc($url, "attr") . "' target='_blank' rel='noopener noreferrer'>" . $text . "</a>";
    }
}

/**
 * get logs of bitbucket/github commit
 *
 * @param $changes array
 * @return html
 */
if (!function_exists('get_logs_of_bitbucket_or_github_commit')) {

    function get_logs_of_bitbucket_or_github_commit($changes = array(), $is_notification = false, $service_type = "bitbucket") {
        $commit_info = get_array_value(get_array_value($changes, $service_type), "to");
        $repository_name = get_array_value($commit_info, "repository_name");
        $branch_name = get_array_value($commit_info, "branch_name");
        $author_name = get_array_value($commit_info, "author_name");
        $author_link = get_activity_log_external_link(get_array_value($commit_info, "author_link"), $author_name);
        $branch_name_with_repository = $repository_name . "/" . $branch_name;
        $commits = get_array_value($commit_info, "commits");
        $commits = is_array($commits) ? $commits : array();

        $commits_count = count($commits);
        $commits_amount = "0";
        $commits_text = "";

        if ($commits_count) {
            if ($commits_count > 5) {
                $commits_amount = "5+";
            } else {
                $commits_amount = $commits_count;
            }
            if ($commits_count > 1) {
                $commits_text = strtolower(app_lang("new_commits"));
            } else {
                $commits_text = strtolower(app_lang("new_commit"));
            }
        }

        $changes_array = array();

        //first value is commit details
        if ($is_notification) {
            array_push($changes_array, "[" . $branch_name_with_repository . "] " . $commits_amount . " " . $commits_text . " " . strtolower(app_lang("pushed_by")) . " " . $author_name);
        } else {
            array_push($changes_array, "[<strong>" . esc($branch_name_with_repository) . "</strong>] " . $commits_amount . " " . $commits_text . " " . strtolower(app_lang("pushed_by")) . " <strong>" . $author_link . "</strong>");
        }

        foreach ($commits as $commit) {
            $commit_message = get_array_value($commit, "commit_message");
            array_push($changes_array, "<li>" . ($is_notification ? $commit_message : get_activity_log_external_link(get_array_value($commit, "commit_url"), $commit_message)) . "</li>");
        }


        return $changes_array;
    }
}

/*
 * get the array of change logs
 * 
 * @param array $changes
 * @param string $log_type
 * @param string $action
 * @return array
 */
if (!function_exists('get_change_logs_array')) {

    function get_change_logs_array($changes, $log_type, $action = "", $is_notification = false) {
        $changes_array = array();

        if ($changes) {
            $changes = @unserialize($changes, array("allowed_classes" => false));

            if (is_array($changes)) {
                if ($action === "bitbucket_notification_received" || $action === "bitbucket_push_received") {
                    $changes_array = get_logs_of_bitbucket_or_github_commit($changes, $is_notification);
                } else if ($action === "github_notification_received" || $action === "github_push_received") {
                    $changes_array = get_logs_of_bitbucket_or_github_commit($changes, $is_notification, "github");
                } else if ($action === "all" || $action === "updated") {
                    foreach ($changes as $field => $value) {
                        if ($is_notification) {
                            array_push($changes_array, get_change_logs_of_custom_fields($field, $is_notification));
                        } else {
                            $change_log = get_change_logs($log_type, $field, $value);
                            if ($change_log) {
                                array_push($changes_array, "<li>" . $change_log . "</li>");
                            }
                        }
                    }
                }
            }
        }

        return $changes_array;
    }
}

/**
 * Life cycle logs of clients, leads, sales records, tickets and expenses (Activity_log_tracker)
 */
if (!function_exists('get_crm_activity_log_field_info')) {

    /**
     * label + type of a logged field
     * types: text, date, datetime, money, bool, language (value = lang key), lookup (table/field), users (csv user ids),
     *        lookup_list (csv ids of table/field), summary (only "updated"), created_from (link to the source record)
     */
    function get_crm_activity_log_field_info($log_type, $field) {
        $lookups = array(
            "client_id" => array("client", "clients", "company_name"),
            "project_id" => array("project", "projects", "title"),
            "tax_id" => array("tax", "taxes", "title"),
            "tax_id2" => array("second_tax", "taxes", "title"),
            "tax_id3" => array("tax_deducted_at_source", "taxes", "title"),
            "company_id" => array("company", "company", "name"),
            "status_id" => array("status", "order_status", "title"),
            "ticket_type_id" => array("ticket_type", "ticket_types", "title"),
            "category_id" => array("category", "expense_categories", "title"),
            "lead_status_id" => array("lead_status", "lead_status", "title"),
            "lead_source_id" => array("source", "lead_source", "title"),
            "payment_method_id" => array("payment_method", "payment_methods", "title"),
            "task_id" => array("task", "tasks", "title"),
            "merged_with_ticket_id" => array("merge", "tickets", "title")
        );

        if (isset($lookups[$field])) {
            return array("label" => $lookups[$field][0], "type" => "lookup", "table" => $lookups[$field][1], "field" => $lookups[$field][2]);
        }

        $users = array("owner_id" => "owner", "assigned_to" => "assigned_to", "user_id" => "team_member", "sales_executive_id" => "sales_executive", "requested_by" => "requested_by", "accepted_by" => "accepted", "staff_signed_by" => "signature", "managers" => "managers");
        if (isset($users[$field])) {
            return array("label" => $users[$field], "type" => "users");
        }

        $lookup_lists = array(
            "labels" => array("labels", "labels", "title"),
            "group_ids" => array("client_groups", "client_groups", "title")
        );
        if (isset($lookup_lists[$field])) {
            return array("label" => $lookup_lists[$field][0], "type" => "lookup_list", "table" => $lookup_lists[$field][1], "field" => $lookup_lists[$field][2]);
        }

        $dates = array("bill_date" => "bill_date", "due_date" => "due_date", "estimate_date" => "estimate_date", "valid_until" => "valid_until", "proposal_date" => "proposal_date", "contract_date" => "contract_date", "order_date" => "order_date", "expense_date" => "date", "payment_date" => "payment_date", "end_date" => "end_date");
        if (isset($dates[$field])) {
            return array("label" => $dates[$field], "type" => "date");
        }

        if ($field === "delivered_at") {
            return array("label" => "delivered", "type" => "datetime");
        }

        $money = array("amount" => "amount", "rate" => "rate", "total" => "total", "paid_amount" => "paid", "invoice_total" => "invoice_total");
        if (isset($money[$field])) {
            return array("label" => $money[$field], "type" => "money");
        }

        if ($field === "discount_amount") {
            return array("label" => "discount", "type" => "text");
        }

        $bools = array("recurring" => "recurring", "disable_online_payment" => "disable_online_payment", "is_primary_contact" => "primary_contact", "disable_login" => "disable_login", "taxable" => "taxable");
        if (isset($bools[$field])) {
            return array("label" => $bools[$field], "type" => "bool");
        }

        $languages = array("status" => "status", "discount_amount_type" => "discount_type", "discount_type" => "discount_type", "repeat_type" => "repeat_type", "type" => "type", "payment_status" => "payment_status");
        if (isset($languages[$field])) {
            return array("label" => $languages[$field], "type" => "language");
        }

        $created_from = array("estimate_id" => "estimate", "order_id" => "order", "subscription_id" => "subscription", "main_invoice_id" => "invoice", "recurring_invoice_id" => "invoice", "recurring_expense_id" => "expense", "estimate_request_id" => "estimate_request");
        if (isset($created_from[$field])) {
            return array("label" => "created_from", "type" => "created_from", "record_type" => $created_from[$field]);
        }

        if ($field === "content") {
            return array("label" => "content", "type" => "summary");
        }

        $labels = array("no_of_cycles" => "cycles", "display_id" => $log_type, "currency_symbol" => "currency_symbol");
        return array("label" => get_array_value($labels, $field) ? get_array_value($labels, $field) : $field, "type" => "text");
    }
}

if (!function_exists('get_crm_activity_log_lookup_values')) {

    /**
     * titles of ids in a table, cached per request
     */
    function get_crm_activity_log_lookup_values($table, $field, $ids, $is_user = false) {
        static $cache = array();

        $ids = array_values(array_unique(array_filter(array_map("intval", explode(",", (string) $ids)))));
        if (!count($ids)) {
            return array();
        }

        $cache_key = $is_user ? "users" : $table . "." . $field;
        $missing = array();
        foreach ($ids as $id) {
            if (!isset($cache[$cache_key]) || !array_key_exists($id, $cache[$cache_key])) {
                $missing[] = $id;
            }
        }

        if (count($missing)) {
            try {
                $builder = db_connect('default')->table($is_user ? "users" : $table);
                $builder->select($is_user ? "id, first_name, last_name" : "id, $field")->whereIn("id", $missing);
                foreach ($builder->get()->getResult() as $row) {
                    $cache[$cache_key][$row->id] = $is_user ? trim($row->first_name . " " . $row->last_name) : (string) $row->$field;
                }
            } catch (\Throwable $ex) {
                log_message('error', 'Activity log lookup: ' . $ex->getMessage());
            }

            foreach ($missing as $id) {
                if (!isset($cache[$cache_key][$id])) {
                    $cache[$cache_key][$id] = "#" . $id; //deleted
                }
            }
        }

        $values = array();
        foreach ($ids as $id) {
            $values[] = $cache[$cache_key][$id];
        }

        return $values;
    }
}

if (!function_exists('get_crm_activity_log_value')) {

    /**
     * escaped html of a logged value
     */
    function get_crm_activity_log_value($field_info, $value, $currency_symbol = "") {
        $value = is_null($value) || is_array($value) ? "" : trim((string) $value);
        $type = get_array_value($field_info, "type");

        if ($type === "bool") {
            return app_lang($value ? "yes" : "no");
        }

        if ($value === "" || (($type === "lookup" || $type === "users" || $type === "lookup_list") && !$value)) {
            return "-";
        }

        if ($type === "date") {
            return is_date_exists($value) ? format_to_date($value, false) : esc($value);
        } else if ($type === "datetime") {
            return is_date_exists($value) ? format_to_datetime($value) : esc($value);
        } else if ($type === "money") {
            return is_numeric($value) ? to_currency($value, $currency_symbol) : esc($value);
        } else if ($type === "language") {
            $text = app_lang($value);
            return esc($text && $text !== "default_lang." . $value ? $text : ucfirst(str_replace("_", " ", $value)));
        } else if ($type === "lookup" || $type === "lookup_list") {
            return esc(implode(", ", get_crm_activity_log_lookup_values(get_array_value($field_info, "table"), get_array_value($field_info, "field"), $value)));
        } else if ($type === "users") {
            return esc(implode(", ", get_crm_activity_log_lookup_values("", "", $value, true)));
        }

        return nl2br(esc(strip_tags($value)));
    }
}

if (!function_exists('get_crm_activity_log_changes')) {

    /**
     * change lines (<li>) of a client/sales/ticket/expense log
     */
    function get_crm_activity_log_changes($log, $currency_symbol = "") {
        $lines = array();
        $changes = $log->changes ? @unserialize($log->changes, array("allowed_classes" => false)) : array();
        if (!is_array($changes)) {
            return $lines;
        }

        foreach ($changes as $field => $change) {
            if (!is_array($change) || in_array($field, array("event", "email_log_id", "to_email", "contact_ids"))) {
                continue; //shown by the timeline view
            }

            $from = get_array_value($change, "from");
            $to = get_array_value($change, "to");

            //lead converted to a client
            if ($field === "is_lead") {
                if ($log->action !== "created") {
                    $lines[] = "<li>" . app_lang($to ? "lead" : "converted_to_client") . "</li>";
                }
                continue;
            }

            $field_info = get_crm_activity_log_field_info($log->log_type, $field);
            $label = "<span class='activity-log-change-label'>" . esc(app_lang(get_array_value($field_info, "label"))) . ":</span> ";
            $type = get_array_value($field_info, "type");

            if ($type === "summary") {
                $lines[] = "<li>" . $label . app_lang("updated") . "</li>";
            } else if ($type === "created_from") {
                $lines[] = "<li>" . $label . esc(app_lang(get_array_value($field_info, "record_type"))) . " #" . (int) $to . "</li>";
            } else if ($log->action === "created") {
                $lines[] = "<li>" . $label . get_crm_activity_log_value($field_info, $to, $currency_symbol) . "</li>";
            } else {
                $from_html = get_crm_activity_log_value($field_info, $from, $currency_symbol);
                $to_html = get_crm_activity_log_value($field_info, $to, $currency_symbol);
                if ($from_html !== $to_html) { //like "" → 0 of a checkbox
                    $lines[] = "<li>" . $label . "<del>" . $from_html . "</del> <ins>" . $to_html . "</ins></li>";
                }
            }
        }

        return $lines;
    }
}
