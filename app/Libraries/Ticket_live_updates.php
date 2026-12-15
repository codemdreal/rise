<?php

namespace App\Libraries;

/*
 * Live ticket updates (Settings > Integration > Push notification > Enable live ticket updates; setting name kept: enable_ticket_live_updates_via_pusher).
 *
 * A ticket change (new ticket, reply, note, close, reopen, assign) sends the live event "ticket" (Live_events: poller, and
 * "rise-ticket-event" on the private Pusher channels when Pusher is the push service)
 * to the team members who can access that ticket (minus the user who made the change).
 * The event carries ids only, never ticket content: the browser loads the content through
 * the normal access-checked endpoints (tickets/list_data, tickets/view, tickets/live_comments).
 */

class Ticket_live_updates {

    const EVENT = "rise-ticket-event"; //pusher event name

    //ticket notification events => short action name for the browser
    const NOTIFICATION_EVENTS = array(
        "ticket_created" => "created",
        "ticket_commented" => "commented",
        "ticket_closed" => "closed",
        "ticket_reopened" => "reopened",
        "ticket_assigned" => "assigned"
    );

    //client contacts get only the changes they can see on the client portal (no notes, no assignee)
    const CLIENT_ACTIONS = array("commented", "closed", "reopened");

    static function is_enabled() {
        return get_setting("enable_ticket_live_updates_via_pusher") && get_setting("module_ticket") ? true : false;
    }

    //called by the notification processor for every notification event (async in the curl/after_response modes)
    static function send_for_notification($event, $ticket_id, $ticket_comment_id = 0, $by_user_id = 0) {
        $action = get_array_value(self::NOTIFICATION_EVENTS, $event);
        if ($action) {
            self::send($ticket_id, $action, $ticket_comment_id, $by_user_id);
        }
    }

    //$action: created|commented|note|closed|reopened|assigned
    static function send($ticket_id, $action, $ticket_comment_id = 0, $by_user_id = 0) {
        $ticket_id = (int) $ticket_id;
        if (!$ticket_id || !self::is_enabled()) {
            return false;
        }

        try {
            $ticket_info = model("App\Models\Tickets_model")->get_one($ticket_id);
            if (!$ticket_info || !$ticket_info->id || $ticket_info->deleted) {
                return false;
            }

            $user_ids = self::get_viewer_ids($ticket_info, (int) $by_user_id, in_array($action, self::CLIENT_ACTIONS));
            if (!count($user_ids)) {
                return false;
            }

            return Live_events::send($user_ids, Live_events::TICKET, array(
                "ticket_id" => $ticket_id,
                "action" => $action,
                "comment_id" => (int) $ticket_comment_id
            ));
        } catch (\Throwable $ex) {
            //never break the action which changed the ticket
            log_message('error', '[Ticket live updates] ' . $ex->getMessage());
            return false;
        }
    }

    //active team members who can access the ticket: same rule as the ticket notifications (admin, assignee, all/specific ticket types)
    //+ with $include_clients: the active contacts of the ticket's client who can access the tickets (client portal)
    static function get_viewer_ids($ticket_info, $exclude_user_id = 0, $include_clients = false) {
        $db = db_connect('default');
        $users_table = $db->prefixTable('users');
        $roles_table = $db->prefixTable('roles');

        $sql = "SELECT $users_table.id, $users_table.user_type, $users_table.is_admin, $roles_table.permissions
            FROM $users_table
            LEFT JOIN $roles_table ON $roles_table.id=$users_table.role_id AND $roles_table.deleted=0
            WHERE $users_table.deleted=0 AND $users_table.status='active' AND $users_table.user_type='staff'";
        $users = $db->query($sql)->getResult();

        $notifications_model = model("App\Models\Notifications_model");
        $user_ids = array();
        foreach ($users as $user) {
            if ((int) $user->id === $exclude_user_id) {
                continue;
            }

            if ($notifications_model->notify_to_this_user_for_this_ticket($ticket_info, $user)) {
                $user_ids[] = (int) $user->id;
            }
        }

        $client_id = (int) $ticket_info->client_id;
        if ($include_clients && $client_id) {
            $contacts = $db->query("SELECT $users_table.id, $users_table.client_permissions
                FROM $users_table
                WHERE $users_table.deleted=0 AND $users_table.status='active' AND $users_table.disable_login=0 AND $users_table.user_type='client' AND $users_table.client_id=$client_id")->getResult();

            foreach ($contacts as $contact) {
                if ((int) $contact->id !== $exclude_user_id && can_client_access($contact->client_permissions, "ticket")) {
                    $user_ids[] = (int) $contact->id;
                }
            }
        }

        return $user_ids;
    }
}
