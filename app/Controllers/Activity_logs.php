<?php

namespace App\Controllers;

/**
 * Activity timeline (life cycle logs) on the details pages of clients, leads, invoices, estimates,
 * proposals, contracts, orders, subscriptions, tickets and expenses. Team members only.
 * Every log is shown only when the user can view its record (like an invoice log on a client page).
 */
class Activity_logs extends Security_Controller {

    private $page_size = 15;
    private $max_batches = 5; //logs hidden by permissions are skipped, but don't scan forever
    private $record_access = array();
    private $module_access = array();

    //main log type => module of its permissions
    private $main_log_types = array(
        "client" => "client",
        "lead" => "client",
        "invoice" => "invoice",
        "estimate" => "estimate",
        "proposal" => "proposal",
        "contract" => "contract",
        "order" => "order",
        "subscription" => "subscription",
        "ticket" => "ticket",
        "expense" => "expense"
    );
    //sub log type => main log type of its parent
    private $sub_log_types = array(
        "client_contact" => "client",
        "client_file" => "client",
        "invoice_item" => "invoice",
        "invoice_payment" => "invoice",
        "estimate_item" => "estimate",
        "estimate_comment" => "estimate",
        "proposal_item" => "proposal",
        "proposal_comment" => "proposal",
        "contract_item" => "contract",
        "order_item" => "order",
        "subscription_item" => "subscription",
        "ticket_comment" => "ticket"
    );

    function __construct() {
        parent::__construct();
        $this->access_only_team_members();
    }

    /**
     * timeline html of a record
     *
     * @param string $context client (also leads), invoice, estimate, proposal, contract, order, subscription, ticket, expense
     */
    function timeline($context = "", $context_id = 0, $before_id = 0) {
        $context = clean_key_value($context);
        validate_numeric_value($context_id);
        validate_numeric_value($before_id);
        $context_id = (int) $context_id;
        $before_id = (int) $before_id;

        if (!$context_id || !$this->_is_valid_context($context) || !$this->_can_view_context($context, $context_id)) {
            return $this->response->setStatusCode(403)->setBody(""); //the section removes itself
        }

        $log_types = $this->_get_allowed_log_types($context);

        $logs = array();
        $has_more = false;
        $cursor = $before_id;
        $batch_size = $this->page_size + 1;

        for ($batch = 0; $batch < $this->max_batches && count($log_types); $batch++) {
            $rows = $this->Activity_logs_model->get_timeline(array(
                "context" => $context,
                "context_id" => $context_id,
                "log_types" => $log_types,
                "before_id" => $cursor,
                "limit" => $batch_size
            ));

            foreach ($rows as $row) {
                if (count($logs) === $this->page_size) {
                    $has_more = true;
                    break 2;
                }

                $cursor = $row->id;
                if ($this->_can_view_log($row, $context)) {
                    $logs[] = $row;
                }
            }

            if (count($rows) < $batch_size) {
                break; //no more logs
            }

            if ($batch === $this->max_batches - 1) {
                $has_more = true; //many hidden logs, let the user load more
            }
        }

        $view_data = $this->_prepare_view_data($logs, $context, $context_id);
        $view_data["next_before_id"] = $has_more ? $cursor : 0;
        $view_data["is_first_page"] = !$before_id;

        return $this->template->view("activity_logs/timeline", $view_data);
    }

    private function _is_valid_context($context) {
        return $context && $context !== "lead" && array_key_exists($context, $this->main_log_types);
    }

    private function _can_view_context($context, $context_id) {
        if ($context === "client") {
            $client_info = $this->Clients_model->get_one($context_id);
            if (!$client_info->id || $client_info->deleted) {
                return false;
            }

            if ($client_info->is_lead) {
                return get_setting("module_lead") && $this->can_access_this_lead($context_id) ? true : false;
            }

            return $this->can_view_clients($context_id) ? true : false;
        }

        return $this->_can_view_record($context, $context_id);
    }

    /**
     * log types of the timeline, without the modules the user can't access at all
     */
    private function _get_allowed_log_types($context) {
        $modules = $context === "client" ? array_unique(array_values($this->main_log_types)) : array($this->main_log_types[$context]);

        $log_types = array();
        foreach ($modules as $module) {
            if ($module !== "client" && !$this->_can_access_module($module)) {
                continue;
            }

            if ($module === "client" && $context !== "client") {
                continue;
            }

            foreach ($this->main_log_types as $log_type => $log_module) {
                if ($log_module === $module) {
                    $log_types[] = $log_type;
                }
            }

            foreach ($this->sub_log_types as $log_type => $main_log_type) {
                if ($this->main_log_types[$main_log_type] === $module) {
                    $log_types[] = $log_type;
                }
            }
        }

        //logs of plugin tables: only admins (their permissions are unknown here)
        if ($this->login_user->is_admin) {
            foreach (\App\Libraries\Activity_log_tracker::get_log_types() as $log_type) {
                if (!array_key_exists($log_type, $this->main_log_types) && !array_key_exists($log_type, $this->sub_log_types)) {
                    $log_types[] = $log_type;
                }
            }
        }

        return array_values(array_unique($log_types));
    }

    private function _can_access_module($module) {
        if (array_key_exists($module, $this->module_access)) {
            return $this->module_access[$module];
        }

        $is_admin = $this->login_user->is_admin;
        $permissions = $this->login_user->permissions;
        $access = false;

        if ($module === "invoice") {
            $access = get_setting("module_invoice") && $this->can_view_invoices();
        } else if ($module === "estimate") {
            $access = $this->permission_manager->can_view_estimates();
        } else if ($module === "proposal") {
            $access = $this->permission_manager->can_view_proposals();
        } else if ($module === "contract") {
            $access = get_setting("module_contract") && $this->can_view_contracts();
        } else if ($module === "order") {
            $access = get_setting("module_order") && ($is_admin || get_array_value($permissions, "order") === "all");
        } else if ($module === "subscription") {
            $access = get_setting("module_subscription") && $this->can_view_subscriptions();
        } else if ($module === "ticket") {
            $access = get_setting("module_ticket") && $this->can_access_tickets();
        } else if ($module === "expense") {
            $access = get_setting("module_expense") && $this->can_access_expenses();
        }

        $this->module_access[$module] = $access ? true : false;
        return $this->module_access[$module];
    }

    /**
     * can the user view this record? (main log types, cached)
     */
    private function _can_view_record($main_log_type, $id) {
        $id = (int) $id;
        $key = $main_log_type . ":" . $id;
        if (array_key_exists($key, $this->record_access)) {
            return $this->record_access[$key];
        }

        $module = get_array_value($this->main_log_types, $main_log_type);
        $access = false;

        if ($module && $module !== "client" && $this->_can_access_module($module)) {
            if ($module === "invoice") {
                $access = $this->can_view_invoices($id);
            } else if ($module === "estimate") {
                $access = $this->permission_manager->can_view_estimates($id);
            } else if ($module === "proposal") {
                $access = $this->permission_manager->can_view_proposals($id);
            } else if ($module === "contract") {
                $access = $this->can_view_contracts($id);
            } else if ($module === "ticket") {
                $access = $this->can_access_tickets($id);
            } else if ($module === "expense") {
                $access = $this->can_access_this_expense($id);
            } else {
                $access = true; //orders and subscriptions have no record level permissions
            }
        }

        $this->record_access[$key] = $access ? true : false;
        return $this->record_access[$key];
    }

    private function _can_view_log($log, $context) {
        if (array_key_exists($log->log_type, $this->sub_log_types)) {
            $main_log_type = $this->sub_log_types[$log->log_type];
            $record_id = $log->log_for_id;
        } else if (array_key_exists($log->log_type, $this->main_log_types)) {
            $main_log_type = $log->log_type;
            $record_id = $log->log_type_id;
        } else {
            return $this->login_user->is_admin ? true : false; //plugin logs
        }

        if ($this->main_log_types[$main_log_type] === "client") {
            return $context === "client"; //the client of the page (already checked)
        }

        if ($context !== "client") {
            return true; //logs of the record of the page (already checked)
        }

        return $this->_can_view_record($main_log_type, $record_id);
    }

    private function _prepare_view_data($logs, $context, $context_id) {
        //titles of the parent records (like the invoice of a payment) on client timelines
        $parent_ids = array();
        $client_ids = array();
        $log_ids = array();
        foreach ($logs as $log) {
            $log_ids[] = $log->id;

            if ($context === "client" && array_key_exists($log->log_type, $this->sub_log_types) && $this->sub_log_types[$log->log_type] !== "client") {
                $parent_ids[$log->log_for][] = $log->log_for_id;
            }

            $client_id = $log->log_for === "client" ? $log->log_for_id : ($log->log_for2 === "client" ? $log->log_for_id2 : 0);
            if ($client_id) {
                $client_ids[$client_id] = $client_id;
            }
        }

        $parent_titles = array();
        foreach ($parent_ids as $log_type => $ids) {
            $parent_titles[$log_type] = \App\Libraries\Activity_log_tracker::get_record_titles($log_type, $ids);
        }

        //currency of the amounts = client's currency
        $currency_symbols = array();
        if (count($client_ids)) {
            $clients = db_connect('default')->table("clients")->select("id, currency_symbol")->whereIn("id", array_values($client_ids))->get()->getResult();
            foreach ($clients as $client) {
                $currency_symbols[$client->id] = $client->currency_symbol;
            }
        }

        return array(
            "activity_logs" => $logs,
            "context" => $context,
            "context_id" => $context_id,
            "sub_log_types" => $this->sub_log_types,
            "main_log_types" => $this->main_log_types,
            "parent_titles" => $parent_titles,
            "currency_symbols" => $currency_symbols,
            "notification_events" => $this->Activity_logs_model->get_linked_notification_events($log_ids),
            "can_view_email_logs" => $this->login_user->is_admin && get_setting("module_email_log")
        );
    }
}
