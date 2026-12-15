<?php

namespace App\Libraries;

/**
 * Activity logs (life cycle) of clients, leads, invoices, estimates, proposals, contracts,
 * orders, subscriptions, tickets and expenses. Rows are saved in the activity_logs table.
 *
 * Crud_model calls this on ci_save / delete / delete_permanently of the tracked tables, so
 * every save path (controllers, cron, public pages, imports, plugins) is covered.
 * Cost: for a tracked table, one select by primary key before an update (only when a tracked
 * field is in the saving data) + one insert. Errors are logged, never thrown.
 *
 * Row format:
 *  log_type / log_type_id     the record (invoice, invoice_item, invoice_payment, client, lead...)
 *  action                     created, updated, deleted, sent (emailed), notified (notification without another log)
 *  changes                    serialized [field => [from, to]] (for created: the main values in "to")
 *  log_for / log_for_id       main records: client + client_id. Sub records: parent log type + parent id
 *  log_for2 / log_for_id2     sub records: client + client_id of the parent
 * Timeline of a record:  (log_type=X AND log_type_id=id) OR (log_for=X AND log_for_id=id)
 * Timeline of a client:  (log_for='client' AND log_for_id=id) OR (log_for2='client' AND log_for_id2=id)
 *
 * Rules:
 *  - Draft invoices/estimates/proposals/contracts/subscriptions: only created, deleted and the change
 *    out of draft (like sent / marked as not paid) are logged. Edits and item changes are skipped.
 *  - Changes in the same request right after creating a record (numbering, totals, status) are merged
 *    into its "created" log. Sub records created with a new parent (copied items) aren't logged.
 *
 * Plugins can add tables with the filter app_filter_activity_log_tracked_tables (same config format).
 */
class Activity_log_tracker {

    private static $config = null;
    private static $recent_logs = array(); //log_type => [id => activity log id] saved in this request
    private static $created_logs = array(); //table => [id => activity log id] records created in this request
    private static $parent_rows = array(); //table => [id => row]
    private static $new_sub_records = array(); //sub record table => [parent id => true] sub records created in this request
    private static $max_value_length = 10000;
    private static $app_action_level = 0; //> 0: the changes are done by the app (system), not by the login user

    /**
     * Notification option keys → log types, most specific first
     */
    private static $notification_keys = array(
        "invoice_payment_id" => array("invoice_payment"),
        "estimate_comment_id" => array("estimate_comment"),
        "proposal_comment_id" => array("proposal_comment"),
        "ticket_comment_id" => array("ticket_comment"),
        "invoice_id" => array("invoice"),
        "estimate_id" => array("estimate"),
        "proposal_id" => array("proposal"),
        "contract_id" => array("contract"),
        "order_id" => array("order"),
        "subscription_id" => array("subscription"),
        "ticket_id" => array("ticket"),
        "expense_id" => array("expense"),
        "lead_id" => array("lead", "client"),
        "client_id" => array("client", "lead")
    );

    private static $notification_main_keys = array(
        "invoice_id" => "invoice",
        "estimate_id" => "estimate",
        "proposal_id" => "proposal",
        "contract_id" => "contract",
        "order_id" => "order",
        "subscription_id" => "subscription",
        "ticket_id" => "ticket",
        "expense_id" => "expense",
        "lead_id" => "lead",
        "client_id" => "client"
    );

    //notifications of these records belong to projects/tasks, not to the tracked records
    private static $notification_skip_keys = array("project_id", "task_id", "project_comment_id", "project_file_id");

    private static function _get_config() {
        if (self::$config !== null) {
            return self::$config;
        }

        $sales_fields = array("tax_id", "tax_id2", "discount_amount", "discount_amount_type", "discount_type", "note", "project_id", "client_id", "company_id");
        $item_fields = array("title", "description", "quantity", "unit_type", "rate", "total");
        $item_created_fields = array("quantity", "rate", "total");

        $config = array(
            "clients" => array(
                "log_type" => function ($row) {
                    return !empty($row->is_lead) ? "lead" : "client";
                },
                "log_types" => array("client", "lead"),
                "title_fields" => array("company_name"),
                "client_field" => "id",
                "fields" => array("company_name", "type", "address", "city", "state", "zip", "country", "website", "phone", "currency", "currency_symbol", "group_ids", "is_lead", "lead_status_id", "lead_source_id", "owner_id", "vat_number", "gst_number", "disable_online_payment", "labels", "managers"),
                "created_fields" => array("is_lead", "lead_status_id", "owner_id")
            ),
            "users" => array(
                "log_type" => "client_contact",
                "condition" => function ($row) {
                    //user_type isn't posted for new client contacts (db default = client). staff have no client_id
                    $user_type = isset($row->user_type) ? $row->user_type : "client";
                    return ($user_type === "client" || $user_type === "lead") && !empty($row->client_id);
                },
                "title_fields" => array("first_name", "last_name"),
                "title_glue" => " ",
                "parent" => "clients",
                "parent_field" => "client_id",
                "fields" => array("first_name", "last_name", "job_title", "status", "is_primary_contact", "disable_login"), //no email/phone: personal data stays out of the logs (GDPR)
                "created_fields" => array("is_primary_contact")
            ),
            "general_files" => array(
                "log_type" => "client_file",
                "condition" => function ($row) {
                    return !empty($row->client_id);
                },
                "title_fields" => array("file_name"),
                "parent" => "clients",
                "parent_field" => "client_id",
                "fields" => array()
            ),
            "invoices" => array(
                "log_type" => "invoice",
                "title_fields" => array("display_id"),
                "client_field" => "client_id",
                "draft_status" => "draft",
                "sent_field" => "last_email_sent_date",
                "email_log_context" => "invoice",
                "skip_fields_with_new" => array("invoice_payments" => array("status")), //a payment moves a draft to not paid automatically
                "fields" => array_merge($sales_fields, array("bill_date", "due_date", "labels", "status", "tax_id3", "recurring", "repeat_every", "repeat_type", "no_of_cycles", "sales_executive_id", "display_id")),
                "created_fields" => array("type", "status", "estimate_id", "order_id", "subscription_id", "main_invoice_id", "recurring_invoice_id", "invoice_total")
            ),
            "invoice_items" => array(
                "log_type" => "invoice_item",
                "title_fields" => array("title"),
                "parent" => "invoices",
                "parent_field" => "invoice_id",
                "skip_with_new_parent" => true,
                "fields" => array_merge($item_fields, array("taxable", "tax_id", "tax_id2")),
                "created_fields" => $item_created_fields
            ),
            "invoice_payments" => array(
                "log_type" => "invoice_payment",
                "title_fields" => array("amount"),
                "parent" => "invoices",
                "parent_field" => "invoice_id",
                "skip_parent_draft" => false,
                "actor_field" => "created_by",
                "fields" => array("amount", "payment_date", "payment_method_id", "note", "transaction_id"),
                "created_fields" => array("amount", "payment_date", "payment_method_id", "transaction_id")
            ),
            "estimates" => array(
                "log_type" => "estimate",
                "title_fields" => array("display_id"),
                "client_field" => "client_id",
                "draft_status" => "draft",
                "sent_field" => "last_email_sent_date",
                "email_log_context" => "estimate",
                "fields" => array_merge($sales_fields, array("estimate_date", "valid_until", "status", "accepted_by", "display_id")),
                "created_fields" => array("status", "estimate_request_id")
            ),
            "estimate_items" => array(
                "log_type" => "estimate_item",
                "title_fields" => array("title"),
                "parent" => "estimates",
                "parent_field" => "estimate_id",
                "skip_with_new_parent" => true,
                "fields" => $item_fields,
                "created_fields" => $item_created_fields
            ),
            "estimate_comments" => array(
                "log_type" => "estimate_comment",
                "parent" => "estimates",
                "parent_field" => "estimate_id",
                "skip_parent_draft" => false,
                "actor_field" => "created_by",
                "fields" => array()
            ),
            "proposals" => array(
                "log_type" => "proposal",
                "title_fields" => array("display_id"),
                "client_field" => "client_id",
                "draft_status" => "draft",
                "sent_field" => "last_email_sent_date",
                "email_log_context" => "proposal",
                "fields" => array_merge($sales_fields, array("proposal_date", "valid_until", "status", "accepted_by", "content", "display_id")),
                "summary_fields" => array("content"),
                "created_fields" => array("status")
            ),
            "proposal_items" => array(
                "log_type" => "proposal_item",
                "title_fields" => array("title"),
                "parent" => "proposals",
                "parent_field" => "proposal_id",
                "skip_with_new_parent" => true,
                "fields" => $item_fields,
                "created_fields" => $item_created_fields
            ),
            "proposal_comments" => array(
                "log_type" => "proposal_comment",
                "parent" => "proposals",
                "parent_field" => "proposal_id",
                "skip_parent_draft" => false,
                "actor_field" => "created_by",
                "fields" => array()
            ),
            "contracts" => array(
                "log_type" => "contract",
                "title_fields" => array("display_id", "title"),
                "client_field" => "client_id",
                "draft_status" => "draft",
                "sent_field" => "last_email_sent_date",
                "email_log_context" => "contract",
                "fields" => array_merge($sales_fields, array("title", "contract_date", "valid_until", "status", "accepted_by", "staff_signed_by", "content", "display_id")),
                "summary_fields" => array("content"),
                "created_fields" => array("status")
            ),
            "contract_items" => array(
                "log_type" => "contract_item",
                "title_fields" => array("title"),
                "parent" => "contracts",
                "parent_field" => "contract_id",
                "skip_with_new_parent" => true,
                "fields" => $item_fields,
                "created_fields" => $item_created_fields
            ),
            "orders" => array(
                "log_type" => "order",
                "title_fields" => array("display_id"),
                "client_field" => "client_id",
                "actor_field" => "created_by", //orders created by a payment webhook: the buyer
                "fields" => array_merge($sales_fields, array("order_date", "status_id", "delivered_at", "payment_method_id", "paid_amount", "display_id")),
                "created_fields" => array("status_id")
            ),
            "order_items" => array(
                "log_type" => "order_item",
                "condition" => function ($row) {
                    return !empty($row->order_id); //items in a cart have no order yet
                },
                "title_fields" => array("title"),
                "parent" => "orders",
                "parent_field" => "order_id",
                "skip_with_new_parent" => true,
                "fields" => $item_fields,
                "created_fields" => $item_created_fields
            ),
            "subscriptions" => array(
                "log_type" => "subscription",
                "title_fields" => array("title", "display_id"),
                "client_field" => "client_id",
                "draft_status" => "draft",
                "fields" => array("title", "client_id", "bill_date", "end_date", "note", "labels", "status", "payment_status", "tax_id", "tax_id2", "repeat_every", "repeat_type", "no_of_cycles", "company_id", "display_id"),
                "created_fields" => array("status", "type")
            ),
            "subscription_items" => array(
                "log_type" => "subscription_item",
                "title_fields" => array("title"),
                "parent" => "subscriptions",
                "parent_field" => "subscription_id",
                "skip_with_new_parent" => true,
                "fields" => $item_fields,
                "created_fields" => $item_created_fields
            ),
            "tickets" => array(
                "log_type" => "ticket",
                "title_fields" => array("title"),
                "client_field" => "client_id",
                "actor_field" => "created_by",
                "fields" => array("title", "client_id", "project_id", "ticket_type_id", "status", "assigned_to", "labels", "requested_by", "task_id", "merged_with_ticket_id"),
                "created_fields" => array("ticket_type_id", "status", "assigned_to"),
                "skip_change" => function ($field, $from, $to) {
                    //status moves between new/open/client_replied with every reply. log only closing and reopening
                    return $field === "status" && $from !== "closed" && $to !== "closed";
                }
            ),
            "ticket_comments" => array(
                "log_type" => "ticket_comment",
                "parent" => "tickets",
                "parent_field" => "ticket_id",
                "skip_created" => true, //comments are visible on the ticket. log only removed comments
                "skip_notified_events" => array("ticket_commented"),
                "fields" => array()
            ),
            "expenses" => array(
                "log_type" => "expense",
                "title_fields" => array("title"),
                "client_field" => "client_id",
                "fields" => array("expense_date", "category_id", "title", "description", "amount", "project_id", "user_id", "tax_id", "tax_id2", "client_id", "recurring", "repeat_every", "repeat_type", "no_of_cycles"),
                "created_fields" => array("amount", "expense_date", "category_id", "recurring_expense_id")
            )
        );

        try {
            $config = app_hooks()->apply_filters("app_filter_activity_log_tracked_tables", $config);
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
        }

        self::$config = is_array($config) ? $config : array();
        return self::$config;
    }

    private static function _get_table_config($table) {
        $config = self::_get_config();
        return isset($config[$table]) && is_array($config[$table]) ? $config[$table] : null;
    }

    /**
     * Run automatic follow-up work (like the invoice of a client's order, releasing a paid order, status changes
     * after a payment) as the app: the logs saved meanwhile are shown as created by the system, not by the login user.
     * Plugins can use it too: Activity_log_tracker::run_as_app(function () { ... });
     *
     * @return mixed the result of the callback
     */
    public static function run_as_app($callback) {
        self::$app_action_level++;
        try {
            return $callback();
        } finally {
            self::$app_action_level--;
        }
    }

    /**
     * Log types saved by the tracker (also used to keep these logs out of the project style notification descriptions)
     */
    public static function get_log_types() {
        $types = array();
        foreach (self::_get_config() as $table_config) {
            $log_types = get_array_value($table_config, "log_types");
            if (!is_array($log_types)) {
                $log_types = array(get_array_value($table_config, "log_type"));
            }

            foreach ($log_types as $type) {
                if (is_string($type) && $type) {
                    $types[$type] = $type;
                }
            }
        }

        return array_values($types);
    }

    /**
     * Current titles of records by log type (like invoice display ids for the payment logs of a client timeline)
     *
     * @return array id => title
     */
    public static function get_record_titles($log_type, $ids = array()) {
        $titles = array();

        try {
            $ids = array_values(array_unique(array_filter(array_map("intval", is_array($ids) ? $ids : array()))));
            if (!$log_type || !count($ids)) {
                return $titles;
            }

            foreach (self::_get_config() as $table => $table_config) {
                $log_types = get_array_value($table_config, "log_types");
                $log_types = is_array($log_types) ? $log_types : array(get_array_value($table_config, "log_type"));
                if (!in_array($log_type, $log_types, true)) {
                    continue;
                }

                $rows = self::_db()->table($table)->whereIn("id", $ids)->get()->getResult();
                foreach ($rows as $row) {
                    $titles[$row->id] = self::_get_title($table_config, $row);
                }

                break;
            }
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
        }

        return $titles;
    }

    /**
     * Called before an update. Returns the current row when the update has to be checked, else null.
     */
    public static function before_update($table, $id, $data) {
        try {
            $table_config = self::_get_table_config($table);
            if (!$table_config || !$id || !is_array($data)) {
                return null;
            }

            $fields = get_array_value($table_config, "fields");
            $fields = is_array($fields) ? $fields : array();
            $sent_field = get_array_value($table_config, "sent_field");
            if ($sent_field) {
                $fields[] = $sent_field;
            }

            if (!count(array_intersect($fields, array_keys($data)))) {
                return null; //nothing important changes (sort, totals, last activity...), no query
            }

            return self::_get_row($table, $id);
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
            return null;
        }
    }

    public static function after_update($table, $id, $before, $data, $created_by_app = false) {
        try {
            $table_config = self::_get_table_config($table);
            if (!$table_config || !$before || !is_object($before)) {
                return false;
            }

            $after = clone $before;
            foreach ($data as $field => $value) {
                $after->$field = $value;
            }

            if (isset(self::$parent_rows[$table][$id])) {
                self::$parent_rows[$table][$id] = $after;
            }

            if (!self::_check_condition($table_config, $after)) {
                return false;
            }

            $changes = array();
            $summary_fields = get_array_value($table_config, "summary_fields");
            $summary_fields = is_array($summary_fields) ? $summary_fields : array();
            $skip_change = get_array_value($table_config, "skip_change");
            $fields = get_array_value($table_config, "fields");
            $skip_fields = self::_get_skip_fields_with_new($table_config, $id);

            foreach ((is_array($fields) ? $fields : array()) as $field) {
                if (!array_key_exists($field, $data) || !property_exists($before, $field)) {
                    continue;
                }

                $from = self::_get_value($before->$field);
                $to = self::_get_value($data[$field]);
                if (self::_is_same($from, $to)) {
                    continue;
                }

                if (in_array($field, $skip_fields) || (is_callable($skip_change) && $skip_change($field, $from, $to))) {
                    continue;
                }

                if (in_array($field, $summary_fields)) {
                    $changes[$field] = array("from" => "", "to" => "", "summary" => 1); //big html, only mark it
                } else {
                    $changes[$field] = array("from" => self::_cut($from), "to" => self::_cut($to));
                }
            }

            $action = "updated";
            $sent_field = get_array_value($table_config, "sent_field");
            if ($sent_field && array_key_exists($sent_field, $data) && !self::_is_same(self::_get_value(get_array_value((array) $before, $sent_field)), self::_get_value($data[$sent_field]))) {
                $action = "sent";
                $email_log = self::_get_email_log(get_array_value($table_config, "email_log_context"), $id);
                if ($email_log) {
                    $changes["email_log_id"] = array("from" => "", "to" => get_array_value($email_log, "id"));
                    //contacts instead of email addresses: personal data stays out of the logs (the email log has the details)
                    $client_field = get_array_value($table_config, "client_field");
                    $contact_ids = self::_get_email_contact_ids($client_field ? get_array_value((array) $after, $client_field) : 0, get_array_value($email_log, "to_email") . "," . get_array_value($email_log, "cc"));
                    if ($contact_ids) {
                        $changes["contact_ids"] = array("from" => "", "to" => $contact_ids);
                    }
                }
            }

            if ($action === "updated" && !count($changes)) {
                return false;
            }

            //changes right after creating the record in the same request: complete the created log
            if (isset(self::$created_logs[$table][$id])) {
                if ($action === "updated") {
                    return self::_merge_into_created_log(self::$created_logs[$table][$id], $table_config, $after, $changes);
                }
            }

            $draft_status = get_array_value($table_config, "draft_status");
            if ($draft_status && $action === "updated" && get_array_value((array) $before, "status") === $draft_status && get_array_value((array) $after, "status") === $draft_status) {
                return false; //edits of a draft
            }

            $parent_info = self::_get_parent_info($table_config, $after);
            if ($parent_info === false) {
                return false; //draft parent
            }

            return self::_save_log($table_config, $after, $id, $action, $changes, $parent_info, $created_by_app);
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
            return false;
        }
    }

    public static function after_insert($table, $id, $data, $created_by_app = false) {
        try {
            $table_config = self::_get_table_config($table);
            if (!$table_config || !$id || !is_array($data)) {
                return false;
            }

            $row = (object) $data;
            $row->id = $id;

            if (!self::_check_condition($table_config, $row)) {
                return false;
            }

            $parent_table = get_array_value($table_config, "parent");
            $parent_id = $parent_table ? get_array_value($data, get_array_value($table_config, "parent_field")) : 0;
            if ($parent_id) {
                self::$new_sub_records[$table][$parent_id] = true;
            }

            if (get_array_value($table_config, "skip_created")) {
                return false; //only updates/deletes are logged
            }

            if ($parent_table && get_array_value($table_config, "skip_with_new_parent")) {
                $parent_id = get_array_value($data, get_array_value($table_config, "parent_field"));
                if ($parent_id && isset(self::$created_logs[$parent_table][$parent_id])) {
                    return false; //copied/initial sub records of a new record
                }
            }

            $parent_info = self::_get_parent_info($table_config, $row);
            if ($parent_info === false) {
                return false;
            }

            $changes = array();
            $created_fields = get_array_value($table_config, "created_fields");
            foreach ((is_array($created_fields) ? $created_fields : array()) as $field) {
                $value = self::_get_value(get_array_value($data, $field));
                if ($value !== "" && $value !== "0") {
                    $changes[$field] = array("from" => "", "to" => self::_cut($value));
                }
            }

            $log_id = self::_save_log($table_config, $row, $id, "created", $changes, $parent_info, $created_by_app);
            if ($log_id) {
                self::$created_logs[$table][$id] = $log_id;
            }

            return $log_id;
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
            return false;
        }
    }

    /**
     * Fields of a record that aren't logged because a sub record of it was created in this request
     * (like the automatic status change of an invoice after a payment)
     */
    private static function _get_skip_fields_with_new($table_config, $id) {
        $skip_fields = array();
        $skip_fields_with_new = get_array_value($table_config, "skip_fields_with_new");
        foreach ((is_array($skip_fields_with_new) ? $skip_fields_with_new : array()) as $sub_table => $fields) {
            if (isset(self::$new_sub_records[$sub_table][$id])) {
                $skip_fields = array_merge($skip_fields, $fields);
            }
        }

        return $skip_fields;
    }

    /**
     * Call it before delete_permanently (the row is gone after)
     */
    public static function before_delete($table, $id) {
        try {
            if (!self::_get_table_config($table) || !$id) {
                return null;
            }

            return self::_get_row($table, $id);
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
            return null;
        }
    }

    public static function after_delete($table, $id, $undo = false, $row = null) {
        try {
            $table_config = self::_get_table_config($table);
            if (!$table_config || !$id) {
                return false;
            }

            $id = (int) $id;
            if ($undo) {
                //restored. remove the deleted log like the project logs do
                $log_types = get_array_value($table_config, "log_types");
                $log_types = is_array($log_types) ? $log_types : array(self::_get_log_type($table_config, null));
                self::_db()->table("activity_logs")
                        ->where("action", "deleted")
                        ->where("log_type_id", $id)
                        ->whereIn("log_type", $log_types)
                        ->delete();
                return true;
            }

            $row = $row ? $row : self::_get_row($table, $id);
            if (!$row || !self::_check_condition($table_config, $row)) {
                return false;
            }

            $parent_info = self::_get_parent_info($table_config, $row);
            if ($parent_info === false) {
                return false; //items of a draft
            }

            unset(self::$parent_rows[$table][$id]);
            return self::_save_log($table_config, $row, $id, "deleted", array(), $parent_info);
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
            return false;
        }
    }

    /**
     * Activity log saved in this request for the records of a notification (most specific record first)
     */
    public static function get_recent_log_id_for_notification($options = array()) {
        if (!is_array($options) || get_array_value($options, "activity_log_id")) {
            return 0;
        }

        foreach (self::$notification_skip_keys as $key) {
            if (get_array_value($options, $key)) {
                return 0;
            }
        }

        foreach (self::$notification_keys as $key => $log_types) {
            $id = get_array_value($options, $key);
            if (!$id || !is_numeric($id)) {
                continue;
            }

            foreach ($log_types as $log_type) {
                if (isset(self::$recent_logs[$log_type][$id])) {
                    return self::$recent_logs[$log_type][$id];
                }
            }

            return 0; //the most specific record has no log in this request
        }

        return 0;
    }

    /**
     * A notification was sent without a linked activity (reminders, cron jobs, plugins...).
     * Save a "notified" log on its record and link the notification to it.
     * Runs in the notification processor (not while the user waits in the default curl mode).
     */
    public static function log_notification_sent($notification_id, $notification_data = array()) {
        try {
            if (!$notification_id || !is_array($notification_data) || get_array_value($notification_data, "activity_log_id")) {
                return false;
            }

            foreach (self::$notification_skip_keys as $key) {
                if (get_array_value($notification_data, $key)) {
                    return false;
                }
            }

            $event = get_array_value($notification_data, "event");
            $tables = array();
            foreach (self::_get_config() as $table => $table_config) {
                $skip_events = get_array_value($table_config, "skip_notified_events");
                if (is_array($skip_events) && in_array($event, $skip_events)) {
                    return false; //like comments: the record itself is visible, no log needed
                }
                $tables[self::_get_log_type($table_config, null)] = $table;
            }
            $tables["lead"] = "clients";

            //the main record gets the log (a reminder of an invoice, not of a payment)
            foreach (self::$notification_main_keys as $key => $log_type) {
                $id = (int) get_array_value($notification_data, $key);
                if (!$id) {
                    continue;
                }

                $table = get_array_value($tables, $log_type);
                $table_config = $table ? self::_get_table_config($table) : null;
                if (!$table_config) {
                    return false;
                }

                $row = self::_get_row($table, $id);
                if (!$row || !self::_check_condition($table_config, $row)) {
                    return false;
                }

                $parent_info = self::_get_parent_info($table_config, $row, false);
                $changes = array("event" => array("from" => "", "to" => self::_cut(get_array_value($notification_data, "event"))));
                $creator = (int) get_array_value($notification_data, "user_id");
                $log_id = self::_save_log($table_config, $row, $id, "notified", $changes, $parent_info, false, $creator);
                if ($log_id) {
                    self::_db()->table("notifications")->where("id", (int) $notification_id)->update(array("activity_log_id" => $log_id));
                }

                return $log_id;
            }
        } catch (\Throwable $ex) {
            log_message('error', 'Activity log tracker: ' . $ex->getMessage());
        }

        return false;
    }

    private static function _check_condition($table_config, $row) {
        $condition = get_array_value($table_config, "condition");
        return !is_callable($condition) || $condition($row);
    }

    private static function _get_log_type($table_config, $row) {
        $log_type = get_array_value($table_config, "log_type");
        if (is_callable($log_type)) {
            $log_type = $row ? $log_type($row) : get_array_value(get_array_value($table_config, "log_types"), 0);
        }

        return is_string($log_type) ? $log_type : "";
    }

    private static function _get_title($table_config, $row) {
        $title_fields = get_array_value($table_config, "title_fields");
        if (!is_array($title_fields)) {
            return "";
        }

        $glue = get_array_value($table_config, "title_glue");
        $values = array();
        foreach ($title_fields as $field) {
            $value = trim(self::_get_value(get_array_value((array) $row, $field)));
            if ($value !== "") {
                if (!$glue) {
                    return self::_cut($value);
                }
                $values[] = $value;
            }
        }

        return self::_cut(implode((string) $glue, $values));
    }

    /**
     * log_for data. false = parent is a draft (don't log)
     */
    private static function _get_parent_info($table_config, $row, $check_draft = true) {
        $parent_table = get_array_value($table_config, "parent");
        if (!$parent_table) {
            $client_field = get_array_value($table_config, "client_field");
            $client_id = $client_field ? (int) get_array_value((array) $row, $client_field) : 0;
            return array("log_for" => "client", "log_for_id" => $client_id, "log_for2" => null, "log_for_id2" => null);
        }

        $parent_config = self::_get_table_config($parent_table);
        $parent_id = (int) get_array_value((array) $row, get_array_value($table_config, "parent_field"));
        $parent = ($parent_config && $parent_id) ? self::_get_parent_row($parent_table, $parent_id) : null;

        if ($parent_table === "clients") {
            //contacts and files: same id for leads and clients
            return array("log_for" => "client", "log_for_id" => $parent_id, "log_for2" => null, "log_for_id2" => null);
        }

        $draft_status = $parent_config ? get_array_value($parent_config, "draft_status") : "";
        $skip_parent_draft = get_array_value($table_config, "skip_parent_draft") !== false;
        if ($check_draft && $skip_parent_draft && $draft_status && $parent && get_array_value((array) $parent, "status") === $draft_status) {
            return false;
        }

        $client_field = $parent_config ? get_array_value($parent_config, "client_field") : "";
        return array(
            "log_for" => $parent_config ? self::_get_log_type($parent_config, $parent) : $parent_table,
            "log_for_id" => $parent_id,
            "log_for2" => "client",
            "log_for_id2" => ($parent && $client_field) ? (int) get_array_value((array) $parent, $client_field) : 0
        );
    }

    private static function _get_parent_row($table, $id) {
        if (!isset(self::$parent_rows[$table]) || !array_key_exists($id, self::$parent_rows[$table])) {
            self::$parent_rows[$table][$id] = self::_get_row($table, $id);
        }

        return self::$parent_rows[$table][$id];
    }

    private static function _save_log($table_config, $row, $id, $action, $changes, $parent_info, $created_by_app = false, $created_by = null) {
        $log_type = self::_get_log_type($table_config, $row);
        if (!$log_type) {
            return false;
        }

        if ($created_by === null && self::$app_action_level > 0) {
            $created_by = 0;
        } else if ($created_by === null) {
            $created_by = $created_by_app ? 0 : self::_login_user_id();
            $actor_field = get_array_value($table_config, "actor_field");
            if (!$created_by && $actor_field && $action === "created") {
                $created_by = (int) get_array_value((array) $row, $actor_field); //like replies from emails, online payments
            }
        }

        $data = array(
            "created_at" => get_current_utc_time(),
            "created_by" => (int) $created_by,
            "action" => $action,
            "log_type" => $log_type,
            "log_type_title" => self::_get_title($table_config, $row),
            "log_type_id" => (int) $id,
            "changes" => count($changes) ? serialize($changes) : null,
            "log_for" => get_array_value($parent_info, "log_for"),
            "log_for_id" => (int) get_array_value($parent_info, "log_for_id"),
            "log_for2" => get_array_value($parent_info, "log_for2"),
            "log_for_id2" => get_array_value($parent_info, "log_for2") ? (int) get_array_value($parent_info, "log_for_id2") : null,
            "deleted" => 0
        );

        $db = self::_db();
        if (!$db->table("activity_logs")->insert($data)) {
            return false;
        }

        $log_id = (int) $db->insertID();
        self::$recent_logs[$log_type][(int) $id] = $log_id;
        return $log_id;
    }

    private static function _merge_into_created_log($log_id, $table_config, $row, $changes) {
        $db = self::_db();
        $log = $db->table("activity_logs")->where("id", $log_id)->get(1)->getRow();
        if (!$log) {
            return false;
        }

        $created_changes = $log->changes ? @unserialize($log->changes) : array();
        $created_changes = is_array($created_changes) ? $created_changes : array();
        $created_fields = get_array_value($table_config, "created_fields");
        $created_fields = is_array($created_fields) ? $created_fields : array();

        foreach ($changes as $field => $change) {
            if (in_array($field, $created_fields)) {
                $created_changes[$field] = array("from" => "", "to" => get_array_value($change, "to"));
            }
        }

        $data = array("log_type_title" => self::_get_title($table_config, $row));
        $data["changes"] = count($created_changes) ? serialize($created_changes) : null;

        if ($data["log_type_title"] === $log->log_type_title && $data["changes"] === $log->changes) {
            return $log_id; //nothing new
        }

        $db->table("activity_logs")->where("id", $log_id)->update($data);
        return $log_id;
    }

    private static function _get_email_log($context, $id) {
        if (!$context || !class_exists("\App\Libraries\Email_log") || !method_exists("\App\Libraries\Email_log", "get_last_log")) {
            return null;
        }

        return Email_log::get_last_log($context, $id);
    }

    /**
     * client contacts (csv ids, in the order of the emails) of the given email addresses
     */
    private static function _get_email_contact_ids($client_id, $emails) {
        $client_id = (int) $client_id;
        $emails = array_values(array_unique(array_filter(array_map(function ($email) {
                                    return strtolower(trim($email));
                                }, explode(",", (string) $emails)))));
        if (!$client_id || !count($emails)) {
            return "";
        }

        $contacts = array();
        $result = self::_db()->table("users")->select("id, email")
                        ->where("client_id", $client_id)->where("user_type", "client")->where("deleted", 0)
                        ->whereIn("email", $emails)->get()->getResult();
        foreach ($result as $contact) {
            $contacts[strtolower($contact->email)] = (int) $contact->id;
        }

        $ids = array();
        foreach ($emails as $email) {
            if (isset($contacts[$email])) {
                $ids[] = $contacts[$email];
            }
        }

        return implode(",", array_unique($ids));
    }

    private static function _get_row($table, $id) {
        $id = (int) $id;
        if (!$id) {
            return null;
        }

        return self::_db()->table($table)->where("id", $id)->get(1)->getRow();
    }

    private static function _db() {
        return db_connect('default');
    }

    private static function _login_user_id() {
        try {
            $users_model = model("App\Models\Users_model", false);
            return (int) $users_model->login_user_id();
        } catch (\Throwable $ex) {
            return 0;
        }
    }

    private static function _get_value($value) {
        if (is_null($value)) {
            return "";
        } else if (is_bool($value)) {
            return $value ? "1" : "0";
        } else if (is_array($value) || is_object($value)) {
            return json_encode($value);
        }

        return (string) $value;
    }

    private static function _is_same($from, $to) {
        $from = trim($from);
        $to = trim($to);

        if (is_numeric($from) && is_numeric($to)) {
            return (float) $from == (float) $to;
        }

        //"" is saved as 0 in number columns (like an unchecked checkbox)
        if (($from === "" && is_numeric($to) && (float) $to == 0) || ($to === "" && is_numeric($from) && (float) $from == 0)) {
            return true;
        }

        //empty dates
        $empty_values = array("", "0000-00-00", "0000-00-00 00:00:00");
        if (in_array($from, $empty_values, true) && in_array($to, $empty_values, true)) {
            return true;
        }

        return $from === $to;
    }

    private static function _cut($value) {
        $value = (string) $value;
        if (strlen($value) > self::$max_value_length) {
            $value = mb_strcut($value, 0, self::$max_value_length);
        }

        return $value;
    }
}
