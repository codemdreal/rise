<?php

namespace App\Libraries;

use App\Libraries\Ticket_ai_triage;

class Automations {

    private $available_operators = array(
        'equal' => array("is_equal", "is_not_equal"),
        'list' => array("is_in_list", "is_not_in_list"),
        'contains' => array("is_contains", "is_not_contains"),
        'list_contains' => array("is_contains_in_list", "is_not_contains_in_list")
    );

    public function __construct() {
    }

    private function _events_config() {
        $events = array();

        // 2 values: passed and not_passed (failed or no result). Older automations saved failed/unknown: see normalize_condition_value()
        $email_authentication_condition = $this->_dropdown_condition(array("passed", "not_passed"), "email_authentication_");

        $events["imap_email_received"] = array(
            "related_to" => "tickets",
            "conditions" => array(
                "email_address" => $this->_fixed_string_condition(),
                "email_subject" => $this->_searchable_string_condition(),
                "email_content" => $this->_searchable_string_condition(),
                "email_authentication" => $email_authentication_condition
            ),
            "actions" => array(
                $this->_get_reset_data_action("do_not_create_ticket")
            )
        );

        $ticket_field_actions = array(
            $this->_get_update_field_action("assigned_to", "team_members_dropdown", "dropdown", "assign_to"),
            $this->_get_update_field_action("labels", "ticket_labels_dropdown", "multiselect_dropdown"),
            $this->_get_update_field_action("ticket_type_id", "ticket_types_dropdown", "dropdown", "ticket_type")
        );

        $new_ticket_event = array(
            "related_to" => "tickets",
            "conditions" => array(
                "title" => $this->_searchable_string_condition(),
                "description" => $this->_searchable_string_condition(),
                "email_address" => $this->_fixed_string_condition(),
                "email_authentication" => $email_authentication_condition
            ),
            "actions" => array_merge($ticket_field_actions, array(
                $this->_get_link_lead_action(),
                $this->_get_create_lead_action(),
                $this->_get_create_lead_action("link_client_or_lead", "link_ticket_to_client_or_lead_of_sender"),
                $this->_get_create_lead_action("create_lead_if_new", "create_lead_if_sender_is_new"),
                $this->_get_ai_action("ai_set_ticket_type", "ticket_type_id"),
                $this->_get_ai_action("ai_add_ticket_labels", "labels"),
                $this->_get_ai_action("ai_assign_ticket", "assigned_to", "team_members_dropdown", "multiselect_dropdown"),
                $this->_get_ai_action("ai_add_ticket_note", "note"),
            ))
        );

        $events["new_ticket_created"] = $new_ticket_event;

        // a new ticket by source: email piping (any sender, also client contacts) and the ticket form (signed out)
        // they're run by Ticket::trigger_new_ticket_source_event() after the first message is saved
        $events["new_ticket_created_by_imap_email"] = $new_ticket_event;

        $ticket_form_event = $new_ticket_event;
        unset($ticket_form_event["conditions"]["email_authentication"]); // a form has no email authentication
        $events["new_ticket_created_by_ticket_form"] = $ticket_form_event;

        // checked before the ticket is saved, when a signed out sender uses the email of a client contact (email piping or the ticket form)
        // no matching automation = linked to the client, as before
        $events["ticket_from_client_contact_email"] = array(
            "related_to" => "tickets",
            "conditions" => array(
                "email_address" => $this->_fixed_string_condition(),
                "title" => $this->_searchable_string_condition(),
                "description" => $this->_searchable_string_condition(),
                "ticket_source" => $this->_dropdown_condition(array("email", "ticket_form"), "ticket_source_"),
                "email_authentication" => $email_authentication_condition
            ),
            "actions" => array_merge(array(
                $this->_get_flag_action("link_ticket_to_client"),
                $this->_get_flag_action("do_not_link_ticket_to_client")
            ), $ticket_field_actions)
        );

        // checked before an email reply is added to its ticket (the sender can reply to that ticket)
        // no matching automation = added to the ticket, as before. The field actions update the ticket that gets the reply.
        $events["ticket_reply_by_email"] = array(
            "related_to" => "tickets",
            "conditions" => array(
                "email_address" => $this->_fixed_string_condition(),
                "email_subject" => $this->_searchable_string_condition(),
                "email_content" => $this->_searchable_string_condition(),
                "email_authentication" => $email_authentication_condition
            ),
            "actions" => array_merge(array(
                $this->_get_flag_action("save_reply_as_new_ticket")
            ), $ticket_field_actions)
        );

        return $events;
    }


    // runs the matched actions and returns them (callers can check flag actions with has_action())
    function trigger_automations($event_name, &$matching_data, $id = 0) {
        $actions = $this->get_matched_actions($event_name, $matching_data, $id);
        if ($actions) {
            $this->run_actions($event_name, $actions, $id, $matching_data);
        }

        return $actions;
    }

    // actions of every active automation of this event whose conditions match
    function get_matched_actions($event_name, $matching_data, $id = 0) {
        $automations = $this->_get_automation_settings($event_name);
        if (!$automations || !is_array($matching_data)) {
            return array();
        }

        log_message('notice', 'Automation: Found active automation. Event - ' . $event_name . ', id - ' . $id);

        $all_actions = array();

        foreach ($automations as $automation) {
            $actions = $this->_unserialize($automation->actions);
            if (!count($actions)) {
                continue; //don't have any actions, nothing to do.
            }

            if ($this->_does_the_conditions_match($matching_data, $this->_unserialize($automation->conditions), $automation->matching_type)) {
                $all_actions = array_merge($all_actions, $actions);
            }
        }

        if (count($all_actions)) {
            log_message('notice', 'Automation: Conditions matched. Event - ' . $event_name . ', id - ' . $id);
        } else {
            //don't log the matching data, it has the email content
            log_message('notice', 'Automation: Conditions does not matched. Event - ' . $event_name . ', id - ' . $id);
        }

        return $all_actions;
    }

    function run_actions($event_name, $actions, $id, &$matching_data) {
        if ($actions) {
            $this->_do_the_actions($event_name, $actions, $id, $matching_data);
        }
    }

    function has_action($actions, $action_name) {
        foreach ($actions as $action_row) {
            if (get_array_value($action_row, "action") === $action_name) {
                return true;
            }
        }

        return false;
    }

    // email_authentication has 2 values: passed and not_passed (the data has passed, failed or unknown; older automations saved failed/unknown)
    function normalize_condition_value($field_name, $value) {
        if ($field_name === "email_authentication" && $value !== "") {
            return $value === "passed" ? "passed" : "not_passed";
        }
        return $value;
    }

    // [id => text] of a condition field with fixed values (like email_authentication)
    function get_condition_values_dropdown($event_name, $field_name) {
        $conditions = get_array_value($this->_get_event($event_name), "conditions");
        $values = get_array_value(get_array_value($conditions, $field_name), "values");
        if (!$values) {
            return null;
        }

        $dropdown = array();
        foreach ($values as $id => $text) {
            $dropdown[] = array("id" => $id, "text" => $text);
        }

        return $dropdown;
    }

    function is_valid_condition($event_name, $field_name, $operator) {
        $operators = $this->get_operators($event_name, $field_name);
        return $operators && in_array($operator, $operators, true);
    }

    function is_valid_event($event_name, $related_to = "") {
        $event_info = $this->_get_event($event_name);
        return $event_info && (!$related_to || get_array_value($event_info, "related_to") === $related_to);
    }

    function get_events_list($related_to = "") {
        $list = array();
        foreach ($this->_events_config() as $key => $value) {
            if (!$related_to || get_array_value($value, "related_to") == $related_to) {
                $list[$key] = app_lang($key);
            }
        }
        return $list;
    }

    function get_fields_dropdown($event_name) {
        $event_info = $this->_get_event($event_name);
        if (!$event_info) {
            return null;
        }
        $dropdown = array();

        foreach (get_array_value($event_info, "conditions") as $field_name => $condition) {
            $dropdown[] = array("id" => $field_name, "text" => app_lang($field_name));
        }

        return $dropdown;
    }

    function get_operators_dropdown($operators) {
        if (!is_array($operators)) return array();

        $dropdown = array();
        foreach ($operators as $operator) {
            $dropdown[] = array("id" =>  $operator, "text" => app_lang("small_letter_condition_" . $operator));
        }

        return $dropdown;
    }


    function is_a_list_field($operator) {
        if (!$operator) return false;

        $contains_at_the_end = "_in_list";

        if (substr($operator, -strlen($contains_at_the_end)) === $contains_at_the_end) {
            return true;
        }
    }

    function get_operators($event_name, $field_name) {
        $event_info = $this->_get_event($event_name);
        if (!$event_info) {
            return null;
        }

        $conditions = get_array_value($event_info, "conditions");
        $field_details = get_array_value($conditions, $field_name);

        if (!$field_details) {
            return null;
        }

        return get_array_value($field_details, "operators");
    }

    function get_action($event_name, $action_name) {

        $actions = $this->get_actions($event_name);

        if (!$actions) {
            return null;
        }

        foreach ($actions as $action) {
            if (get_array_value($action, "db_field") == $action_name) {
                return $action;
            }
        }

        return null;
    }

    function get_actions($event_name) {
        $event_info = $this->_get_event($event_name);

        if (!$event_info) {
            return null;
        }

        $actions = get_array_value($event_info, "actions");

        if (!$actions) {
            return null;
        }

        return $actions;
    }

    function get_actions_dropdown($event_name) {
        $actions = $this->get_actions($event_name);
        if (!$actions) {
            return null;
        }

        $dropdown = array();
        
        foreach ($actions as $action) {
            $id = get_array_value($action, "db_field");
            $title = get_array_value($action, "name");
            $dropdown[] = array("id" =>  $id, "text" => $title);
        }

        return $dropdown;
    }

    function get_action_title($event_name, $action_name) {
        $action = $this->get_action($event_name, $action_name);
        if (!$action) {
            return null;
        }
        return get_array_value($action, "name");
    }

    private function _do_the_actions($event_name, $actions, $id, &$matching_data) {

        $update_field_data = array();
        $ai_actions = array(); // field => action value
        $create_lead_source_id = null;
        $link_lead = false;
        $link_client_or_lead_source_id = null;
        $create_lead_if_new_source_id = null;

        foreach ($actions as $action_row) {
            $action = get_array_value($action_row, "action");
            $action_value = get_array_value($action_row, "action_value");

            $action_details = $this->get_action($event_name, $action);
            $action_type =  get_array_value($action_details, "action_type");

            if ($action_type == "update_field") {
                $db_field = get_array_value($action_details, "db_field");
                if ($db_field && $action_value) {
                    if ($db_field == "labels" && get_array_value($update_field_data, "labels")) {
                        //labels of several automations are added together
                        $action_value = $this->_merge_ids($update_field_data["labels"], $action_value);
                    }
                    $update_field_data[$db_field] = $action_value;
                }
            } else if ($action_type == "reset_data") {
                $matching_data = null;
            } else if ($action_type == "ai_action") {
                $ai_actions[get_array_value($action_details, "ai_field")] = $action_value;
            } else if ($action_type == "create_lead") {
                $create_lead_source_id = $action_value ? $action_value : 0;
            } else if ($action_type == "link_lead") {
                $link_lead = true;
            } else if ($action_type == "link_client_or_lead") {
                $link_client_or_lead_source_id = $action_value ? $action_value : 0;
            } else if ($action_type == "create_lead_if_new") {
                $create_lead_if_new_source_id = $action_value ? $action_value : 0;
            }
            //flag actions are read by the caller (has_action)
        };

        if (count($update_field_data) > 0) {
            log_message('notice', 'Automation: Do update_field action. Event - ' . $event_name . ', id - ' . $id . ', fields - ' . implode(",", array_keys($update_field_data)));
            $this->_trigger_update_field_action($event_name, $update_field_data, $id);
        }

        if ($link_client_or_lead_source_id !== null) {
            //the client first: the lead actions below find a linked ticket and do nothing
            $Ticket = new \App\Libraries\Ticket();
            $linked_to = $Ticket->link_sender_to_client_or_lead($id, $link_client_or_lead_source_id);
            log_message('notice', 'Automation: link ticket ' . $id . ' with client or lead - ' . ($linked_to ? $linked_to : "not linked"));
        }

        if ($create_lead_if_new_source_id !== null) {
            //a known sender (client contact, lead or team member) is left unlinked: link it later from the ticket
            $Ticket = new \App\Libraries\Ticket();
            $lead_id = $Ticket->create_lead_if_sender_is_new($id, $create_lead_if_new_source_id);
            log_message('notice', 'Automation: new lead for ticket ' . $id . ' - ' . ($lead_id ? "created" : "sender is known or no email"));
        }

        if ($create_lead_source_id !== null || $link_lead) {
            $Ticket = new \App\Libraries\Ticket();
            //create lead: creates the lead or reuses the sender's lead, then links it
            $lead_id = $create_lead_source_id !== null ? $Ticket->create_lead_from_sender($id, $create_lead_source_id) : $Ticket->get_lead_id_of_sender($id);
            log_message('notice', 'Automation: link ticket ' . $id . ' with lead - ' . ($lead_id ? "found" : "not found"));
            $Ticket->link_to_lead($id, $lead_id);
        }

        // a field set by an update action is not changed by ai
        $ai_actions = array_diff_key($ai_actions, $update_field_data);
        if ($ai_actions) {
            $this->_trigger_ai_actions($event_name, $ai_actions, $id);
        }
    }

    private function _merge_ids($ids, $new_ids) {
        $list = array_filter(array_map("trim", explode(",", $ids . "," . $new_ids)));
        return implode(",", array_unique($list));
    }

    private function _trigger_ai_actions($event_name, $ai_actions, $id) {
        $related_to = get_array_value($this->_get_event($event_name), "related_to");
        if ($related_to !== "tickets" || !$id) {
            return false;
        }

        if (!Ticket_ai_triage::is_enabled()) {
            log_message('notice', 'Automation: AI actions skipped, the AI ticket triage agent is not set or not active. Event - ' . $event_name . ', id - ' . $id);
            return false;
        }

        $assign_to_candidates = get_array_value($ai_actions, "assigned_to");
        $assign_to_candidates = $assign_to_candidates ? explode(",", $assign_to_candidates) : array();

        $Ticket_ai_triage = new Ticket_ai_triage();
        $suggestions = $Ticket_ai_triage->get_suggestions($id, $assign_to_candidates);
        if (get_array_value($suggestions, "error")) {
            log_message('error', 'Automation: AI actions failed. Event - ' . $event_name . ', id - ' . $id . ', error - ' . get_array_value($suggestions, "error"));
            return false;
        }

        $saved_fields = $Ticket_ai_triage->apply($id, $suggestions, array_keys($ai_actions));
        log_message('notice', 'Automation: AI actions done. Event - ' . $event_name . ', id - ' . $id . ', saved - ' . implode(",", $saved_fields));
        return true;
    }

    private function _trigger_update_field_action($event_name, $data, $id) {
        $event_details = $this->_get_event($event_name);
        $related_to = get_array_value($event_details, "related_to");
        if ($related_to && count($data) && $id) {
            $model = $this->_related_to_model($related_to);

            //add the labels, don't remove the labels which the record already has
            if (get_array_value($data, "labels")) {
                $info = $model->get_one($id);
                if ($info && property_exists($info, "labels") && $info->labels) {
                    $data["labels"] = $this->_merge_ids($info->labels, $data["labels"]);
                }
            }

            $save_id = $model->ci_save($data, $id);
            if ($save_id) {
                log_message('notice', 'Automation: Data updated in db. Event - ' . $event_name . ', save_id - ' . $save_id);
            }
        } else {
            log_message('notice', 'Automation: Required params missing. Event - ' . $event_name . ', related_to - ' . $related_to . ', id - ' . $id);
        }
    }


    private function _related_to_model($related_to) {
        $models = [
            "tickets" => "App\Models\Tickets_model",
        ];

        $model_name = get_array_value($models, $related_to);

        if ($model_name) {
            return model($model_name);
        }
    }



    private function _does_the_conditions_match($matching_data, $conditions, $matching_type) {
        if (!$conditions) {
            return true; //no conditions, the actions always run
        }

        foreach ($conditions as $condition) {

            $field_name = get_array_value($condition, "field_name");
            $operator = get_array_value($condition, "operator");
            $find = get_array_value($condition, "expected_value_1");

            $source_value = get_array_value($matching_data, $field_name);

            $source_value = $this->normalize_condition_value($field_name, mb_strtolower(trim((string) $source_value)));
            $find = $this->normalize_condition_value($field_name, mb_strtolower(trim((string) $find)));

            $result = false;

            // Apply the corresponding matching function based on the operator
            switch ($operator) {
                case 'is_equal':
                    $result = $this->_is_equal($source_value, $find);
                    break;
                case 'is_not_equal':
                    $result = $this->_is_not_equal($source_value, $find);
                    break;
                case 'is_in_list':
                    $result = $this->_is_in_list($source_value, $find);
                    break;
                case 'is_not_in_list':
                    $result = $this->_is_not_in_list($source_value, $find);
                    break;
                case 'is_contains':
                    $result = $this->_is_contains($source_value, $find);
                    break;
                case 'is_not_contains':
                    $result = $this->_is_not_contains($source_value, $find);
                    break;
                case 'is_contains_in_list':
                    $result = $this->_is_contains_in_list($source_value, $find);
                    break;
                case 'is_not_contains_in_list':
                    $result = $this->_is_not_contains_in_list($source_value, $find);
                    break;
                default:
                    break;
            }

            if ($matching_type == 'match_all') {
                if (!$result) { // For "AND" logic, return false if any condition fails
                    return false;
                }
            } else if ($matching_type == 'match_any') {
                if ($result) {  // For "OR" logic, return true if any condition passes
                    return true;
                }
            }
        }

        return $matching_type != 'match_any'; // match_all: all conditions matched, match_any: none matched
    }

    private function _is_equal($source_value, $find) {
        return $source_value == $find;
    }

    private function _is_not_equal($source_value, $find) {
        return $this->_is_equal($source_value, $find) ? false : true;
    }

    private function _is_in_list($source_value, $find) {
        return in_array($source_value, $this->_get_list_items($find), true);
    }

    // "a, b,," => [a, b]: an empty item would match everything in contains
    private function _get_list_items($find) {
        return array_values(array_filter(array_map("trim", explode(",", (string) $find)), "strlen"));
    }

    private function _is_not_in_list($source_value, $find) {
        return $this->_is_in_list($source_value, $find) ? false : true;
    }

    private function _is_contains($source_value, $find) {
        return strpos($source_value, $find) !== false;
    }

    private function _is_not_contains($source_value, $find) {
        return $this->_is_contains($source_value, $find) ? false : true;
    }

    private function _is_contains_in_list($source_value, $find) {
        $find_array = $this->_get_list_items($find);
        $found = false;
        foreach ($find_array as $find_text) {
            if ($this->_is_contains($source_value, $find_text)) {
                $found = true;
                break;
            }
        }

        return $found;
    }

    private function _is_not_contains_in_list($source_value, $find) {
        return $this->_is_contains_in_list($source_value, $find) ? false : true;
    }

    private function _get_operators($operator_names) {
        if (count($operator_names) == 1) {
            return get_array_value($this->available_operators, $operator_names[0]);
        } else {
            $operators = array();
            foreach ($operator_names as $operator_name) {
                $operators2 = get_array_value($this->available_operators, $operator_name);

                if (is_array($operators2)) {
                    $operators = array_merge($operators, $operators2);
                }
            }
            return $operators;
        }
    }

    private function _get_automation_settings($event_name) {

        $automation_settings = get_setting("automation_settings");
        if (!$automation_settings) {
            return false; //don't have any automation for this event
        }

        $automation_settings =  explode(",", $automation_settings);

        if (!in_array($event_name, $automation_settings)) {
            return false;
        }

        $Automation_settings_model = model("App\Models\Automation_settings_model");
        return $Automation_settings_model->get_details(array("event_name" => $event_name, "status" => "active"))->getResult();
    }

    private function _get_event($event_name) {
        return get_array_value($this->_events_config(), $event_name);
    }

    private function _fixed_string_condition() {
        return array(
            "data_type" => "string",
            "operators" => $this->_get_operators(array("equal", "list"))
        );
    }

    private function _searchable_string_condition() {
        return array(
            "data_type" => "string",
            "operators" => $this->_get_operators(array("contains", "list_contains"))
        );
    }

    private function _dropdown_condition($values, $lang_prefix = "") {
        $list = array();
        foreach ($values as $value) {
            $list[$value] = app_lang($lang_prefix . $value);
        }

        return array(
            "data_type" => "dropdown",
            "operators" => $this->_get_operators(array("equal")),
            "values" => $list
        );
    }

    private function _unserialize($value) {
        if (!$value) {
            return array();
        }

        $result = @unserialize($value, array("allowed_classes" => false));
        return is_array($result) ? $result : array();
    }

    // the caller reads it with has_action()
    private function _get_flag_action($name) {
        return array(
            "name" => app_lang($name),
            "action_type" => "flag",
            "db_field" => $name
        );
    }

    private function _get_link_lead_action() {
        return array(
            "name" => app_lang("link_ticket_to_existing_lead_of_sender"),
            "action_type" => "link_lead",
            "db_field" => "link_lead"
        );
    }

    // create_lead / link_client_or_lead (both create a lead when needed: input lead source)
    private function _get_create_lead_action($name = "create_lead", $lang_key = "create_lead_from_sender") {
        return array(
            "name" => app_lang($lang_key),
            "action_type" => $name,
            "db_field" => $name,
            "input" => array(
                "name" => "lead_sources_dropdown",
                "type" => "dropdown"
            )
        );
    }

    private function _get_reset_data_action($name) {
        return array(
            "name" => app_lang($name),
            "action_type" => "reset_data",
            "db_field" => $name
        );
    }

    // the field is a Ticket_ai_triage::apply() field. The optional input limits the ai's choice (like the team members to assign).
    private function _get_ai_action($name, $ai_field, $input_name = "", $input_type = "") {
        $action = array(
            "name" => app_lang($name),
            "action_type" => "ai_action",
            "db_field" => $name,
            "ai_field" => $ai_field
        );

        if ($input_name) {
            $action["input"] = array(
                "name" => $input_name,
                "type" => $input_type
            );
        }

        return $action;
    }

    private function _get_update_field_action($db_field, $input_name, $input_type, $field_name = "") {
        return array(
            "name" => app_lang("set_field_") . ": " . (app_lang($field_name ? $field_name : $db_field)),
            "action_type" => "update_field",
            "db_field" => $db_field,
            "input" => array(
                "name" => $input_name,
                "type" => $input_type
            )
        );
    }
}
