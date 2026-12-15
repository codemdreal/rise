<?php

namespace App\Libraries;

class Hooks {

    public function change_order_status_after_payment($hook_data) {
        $order_status_after_payment = get_setting("order_status_after_payment");
        if (!$order_status_after_payment) {
            return true;
        }

        $Invoices_model = model("App\Models\Invoices_model");
        $data = get_array_value($hook_data, "data");
        $invoice_info = $Invoices_model->get_one(get_array_value($data, "invoice_id"));

        //if there is any order_id, we assume that it's the associated invoice of that order
        if (!$invoice_info->order_id) {
            return true;
        }

        $Orders_model = model("App\Models\Orders_model");
        $Order_status_model = model("App\Models\Order_status_model");

        $first_status = $Order_status_model->get_first_status();
        $order_info = $Orders_model->get_one($invoice_info->order_id);
        if ($order_info->status_id !== $first_status) {
            return true;
        }

        $order_data["status_id"] = $order_status_after_payment;
        $Orders_model->ci_save($order_data, $invoice_info->order_id);
    }

    //release the deliverables (files, notes, subscriptions) of a store order when its invoice is fully paid
    public function release_order_after_payment($hook_data) {
        $data = get_array_value($hook_data, "data");
        $invoice_id = get_array_value($data, "invoice_id");
        if (!$invoice_id) {
            return true;
        }

        $Invoices_model = model("App\Models\Invoices_model");
        $invoice_info = $Invoices_model->get_one($invoice_id);
        if (!$invoice_info->order_id) {
            return true;
        }

        try {
            Store_manager::release_order_if_paid($invoice_info->order_id);
        } catch (\Exception $ex) {
            log_message('error', '[ERROR] {exception}', ['exception' => $ex]);
        }
    }

    public function check_automations($hook_data) {
        $Automations = new Automations();

        $table_name = get_array_value($hook_data, "table_without_prefix");
        $data = get_array_value($hook_data, "data");

        $events = array(); // event_name => [data, id]

        if ($table_name == "ticket_comments") {
            $events = $this->_get_new_ticket_events($data);
        }

        foreach ($events as $event_name => $event) {
            log_message('notice', 'Automation: -- Inital trigger. Event - ' . $event_name . ', id - ' . $event["id"]);
            $Automations->trigger_automations($event_name, $event["data"], $event["id"]);
        }
    }

    // the first message of a ticket: new_ticket_created (any source)
    private function _get_new_ticket_events($data) {
        $ticket_id = get_array_value($data, "ticket_id");
        if (!$ticket_id) {
            return array();
        }

        $Tickets_model = model("App\Models\Tickets_model");
        $ticket_info = $Tickets_model->get_ticket_state_info($ticket_id);
        if (!$ticket_info || $ticket_info->total_messages != 1) {
            return array();
        }

        $event = array(
            "id" => $ticket_info->id,
            "data" => array(
                "title" => $ticket_info->title,
                "description" => get_array_value($data, "description"),
                "email_address" => $ticket_info->creator_email,
                "email_authentication" => get_array_value($data, "email_authentication") ? get_array_value($data, "email_authentication") : "unknown"
            )
        );

        // the events of the ticket's source (email piping, ticket form) are run by Ticket::trigger_new_ticket_source_event()
        return array("new_ticket_created" => $event);
    }
}
