<?php

namespace App\Libraries;

use App\Libraries\Automations;

class Ticket {

    private $Users_model;
    private $Tickets_model;
    private $Ticket_comments_model;

    public function __construct() {
        $this->Users_model = model('App\Models\Users_model');
        $this->Tickets_model = model('App\Models\Tickets_model');
        $this->Ticket_comments_model = model('App\Models\Ticket_comments_model');
    }

    function create_ticket_from_imap($data = array()) {
        if (!$data) {
            return false;
        }

        // DKIM/DMARC result of the receiving server (plugins can pass email_authentication or email_headers)
        $data["email_authentication"] = $this->get_email_authentication(get_array_value($data, "email_headers"), get_array_value($data, "email_address"), get_array_value($data, "email_authentication"));

        $Automations = new Automations();
        $Automations->trigger_automations("imap_email_received", $data);
        if (!$data) { // the data could be updated on trigger_automations function, so need to check it again
            return false;
        }

        $email_address = trim((string) get_array_value($data, "email_address"));
        $email_subject = get_array_value($data, "email_subject");
        $email_sender_name = get_array_value($data, "email_sender_name");
        $reference_id = get_array_value($data, "reference_id");

        // Message-ID of this email (saved on the comment, the ticket emails reply to it) and the emails it replies to
        $email_thread_ids = $this->get_email_thread_ids(get_array_value($data, "email_headers"), $data);
        $data["email_message_id"] = $email_thread_ids["message_id"];

        // emails from the app's own mailbox would make a loop (notification > ticket > notification)
        if (!$email_address || $this->_is_own_email_address($email_address)) {
            return false;
        }

        // already imported (a retry after a failure, or the mailbox couldn't be marked as read): don't make a duplicate
        if ($data["email_message_id"] && $this->Ticket_comments_model->get_ticket_id_of_email_message_ids(array($data["email_message_id"]))) {
            return false;
        }

        // out-of-office replies, bounces etc. are saved, but get no auto reply (it would start a loop)
        $data["is_auto_generated"] = $this->_is_auto_generated_email(get_array_value($data, "email_headers"), $email_address);

        // check if there has any client containing this email address
        // if so, go through with the client id
        $client_info = $this->Users_model->get_one_where_bound(array("email" => $email_address, "user_type" => "client", "deleted" => 0)); // bound: valid addresses like update@acme.com fail _get_clean_value
        if (get_setting("create_tickets_only_by_registered_emails") && !$client_info->id) {
            return false;
        }

        // anyone can send an email with a ticket's id in the subject or a thread's message id
        // it's added to that ticket only when the sender is related to the ticket, otherwise a new ticket is created
        $ticket_id = $this->_get_parent_ticket_id($email_subject, $reference_id, $email_address, $client_info, $email_thread_ids["parent_ids"]);

        // event ticket_reply_by_email: automations can check the reply (like a failed DKIM/DMARC) before it's added to the ticket
        $reply_actions = array();
        $reply_event_actions = array();
        if ($ticket_id) {
            $Automations = new Automations();
            $reply_actions = $Automations->get_matched_actions("ticket_reply_by_email", array(
                "email_address" => $email_address,
                "email_subject" => $email_subject,
                "email_content" => get_array_value($data, "email_reply_content") ? get_array_value($data, "email_reply_content") : get_array_value($data, "email_content"),
                "email_authentication" => $data["email_authentication"]
            ));

            if ($Automations->has_action($reply_actions, "save_reply_as_new_ticket")) {
                // a doubtful reply: don't add it to the ticket, save it as a new ticket of an unknown sender
                $ticket_id = false;
                $reference_id = "";
                $client_info = $this->Users_model->get_one(0);
                $reply_event_actions = $reply_actions;
                $reply_actions = array();
            }
        }

        $replying_email = $ticket_id ? true : false; // if it's a replying email, we've to parse the message later

        if ($ticket_id) {
            // a client contact who replies to a ticket which isn't linked to their client: save as the email sender, not as the contact
            if ($client_info->id && $this->Tickets_model->get_one($ticket_id)->client_id != $client_info->client_id) {
                $client_info = $this->Users_model->get_one(0);
            }

            // a reply of the sender of a ticket linked with a lead: saved as the lead's contact
            $comment_author = $client_info;
            if (!$client_info->id) {
                $parent_ticket_info = $this->Tickets_model->get_one($ticket_id);
                if (!$parent_ticket_info->client_id && $parent_ticket_info->lead_id) {
                    $lead_contact_info = $this->Users_model->get_one_where_bound(array("email" => $email_address, "user_type" => "lead", "client_id" => (int) $parent_ticket_info->lead_id, "deleted" => 0));
                    if ($lead_contact_info->id) {
                        $comment_author = $lead_contact_info;
                    }
                }
            }

            // if the message have ticket id, we have to assume that, it's a reply of the specific ticket
            $ticket_comment_id = $this->_save_tickets_comment($ticket_id, $data, $comment_author, $replying_email);

            if ($ticket_id && $ticket_comment_id) {
                log_notification("ticket_commented", array("ticket_id" => $ticket_id, "ticket_comment_id" => $ticket_comment_id, "exclude_ticket_creator" => true), $comment_author->id ? $comment_author->id : "0");
            }

            $this->run_ticket_automation_actions("ticket_reply_by_email", $reply_actions, $ticket_id);
        } else {

            // the email of a client contact: automations can save the ticket without linking it to the client
            $contact_email_actions = array();
            if ($client_info->id) {
                $check = $this->check_client_contact_email_automations(array(
                    "email_address" => $email_address,
                    "title" => $email_subject,
                    "description" => get_array_value($data, "email_content"),
                    "ticket_source" => "email",
                    "email_authentication" => $data["email_authentication"]
                ));

                $contact_email_actions = $check["actions"];
                if (!$check["link_to_client"]) {
                    $client_info = $this->Users_model->get_one(0);
                }
            }

            $now = get_current_utc_time();
            $ticket_data = array(
                "title" => $email_subject ? $email_subject : $email_address, // show creator's email as ticket's title, if there is no subject
                "created_at" => $now,
                "creator_name" => $email_sender_name ? $email_sender_name : "",
                "creator_email" => $email_address ? $email_address : "",
                "client_id" => $client_info->id ? $client_info->client_id : 0,
                "created_by" => $client_info->id ? $client_info->id : 0,
                "requested_by" => $client_info->id ? $client_info->id : 0,
                "last_activity_at" => $now,
                "client_last_activity_at" => $now, // the sender's messages put the ticket on top of the compact list
                "message_id" => $reference_id ? $reference_id : "", // save thread id as message id since no existing ticket is found for the thread id
            );

            $ticket_data = array_merge($ticket_data, get_next_display_id("ticket"));

            $ticket_data = clean_data($ticket_data);

            $ticket_id = $this->Tickets_model->ci_save($ticket_data);

            if ($ticket_id) {
                // save email message as the ticket's comment
                $ticket_comment_id = $this->_save_tickets_comment($ticket_id, $data, $client_info, $replying_email);

                if ($ticket_id && $ticket_comment_id) {
                    $this->trigger_new_ticket_source_event("new_ticket_created_by_imap_email", $ticket_id, $ticket_comment_id, $email_address, $data["email_authentication"]);
                    log_notification("ticket_created", array("ticket_id" => $ticket_id, "ticket_comment_id" => $ticket_comment_id, "exclude_ticket_creator" => true), $client_info->id ? $client_info->id : "0");
                }

                $this->run_ticket_automation_actions("ticket_from_client_contact_email", $contact_email_actions, $ticket_id);
                $this->run_ticket_automation_actions("ticket_reply_by_email", $reply_event_actions, $ticket_id);
            }
        }
    }

    /*
     * A signed out sender uses the email of a client contact (email piping or the ticket form).
     * Event ticket_from_client_contact_email decides it before the ticket is saved:
     * no matching automation or "link" = linked to the client (as before), "do not link" = saved as an unknown sender's ticket.
     * Returns array(link_to_client, actions); run the actions with run_ticket_automation_actions() after saving the ticket.
     */
    function check_client_contact_email_automations($matching_data) {
        $Automations = new Automations();
        $actions = $Automations->get_matched_actions("ticket_from_client_contact_email", $matching_data);

        return array(
            "link_to_client" => !$Automations->has_action($actions, "do_not_link_ticket_to_client"),
            "actions" => $actions
        );
    }

    // a new ticket from email piping (new_ticket_created_by_imap_email) or the ticket form (new_ticket_created_by_ticket_form)
    // call it after the first message is saved and before the ticket_created notification (it goes to the assignee set here)
    function trigger_new_ticket_source_event($event_name, $ticket_id, $ticket_comment_id, $email_address, $email_authentication = "") {
        $ticket_info = $this->Tickets_model->get_one($ticket_id);
        if (!$ticket_info->id) {
            return false;
        }

        $matching_data = array(
            "title" => $ticket_info->title,
            "description" => $this->Ticket_comments_model->get_one($ticket_comment_id)->description,
            "email_address" => trim((string) $email_address),
            "email_authentication" => in_array($email_authentication, array("passed", "failed"), true) ? $email_authentication : "unknown"
        );

        $Automations = new Automations();
        $Automations->trigger_automations($event_name, $matching_data, $ticket_id);
    }

    // runs the actions found by get_matched_actions() after the ticket is saved (like labels, assign to)
    function run_ticket_automation_actions($event_name, $actions, $ticket_id) {
        if (!$actions || !$ticket_id) {
            return false;
        }

        $Automations = new Automations();
        $matching_data = array();
        $Automations->run_actions($event_name, $actions, $ticket_id, $matching_data);
    }

    // the app's own mailboxes (the ticket inbox and the sending address)
    // leads of tickets which aren't linked with a client (automations + the ticket page)

    // the lead which has a contact with the sender's email
    function get_lead_id_of_sender($ticket_id) {
        $ticket_info = $this->_get_unlinked_ticket_with_email($ticket_id);
        if (!$ticket_info) {
            return 0;
        }

        $lead = model('App\Models\Clients_model')->get_lead_by_contact_email($ticket_info->creator_email);
        return $lead ? $lead->lead_id : 0;
    }

    // the sender becomes a lead (an existing lead with this email is reused). Returns the lead id or 0.
    // $created_by = the staff user who asked for it (0 = automation)
    function create_lead_from_sender($ticket_id, $lead_source_id = 0, $owner_id = 0, $created_by = 0) {
        $ticket_info = $this->_get_unlinked_ticket_with_email($ticket_id);
        if (!$ticket_info) {
            return 0;
        }

        $email = trim((string) $ticket_info->creator_email);

        if (!$owner_id) {
            $owner_id = $ticket_info->assigned_to;
        }
        if (!$owner_id) {
            $admin = $this->Users_model->get_one_where(array("user_type" => "staff", "is_admin" => 1, "status" => "active", "deleted" => 0));
            $owner_id = $admin->id ? $admin->id : 0;
        }

        $name = trim((string) $ticket_info->creator_name);
        $name_parts = $name ? explode(" ", $name, 2) : array();

        $lead_data = clean_data(array(
            "company_name" => $name ? $name : $email,
            "type" => "person",
            "lead_status_id" => model('App\Models\Lead_status_model')->get_first_status(),
            "lead_source_id" => get_only_numeric_value($lead_source_id),
            "owner_id" => $owner_id,
            "created_date" => get_current_utc_time()
        ));

        $contact_data = clean_data(array(
            "first_name" => get_array_value($name_parts, 0) ? get_array_value($name_parts, 0) : "",
            "last_name" => get_array_value($name_parts, 1) ? get_array_value($name_parts, 1) : ""
        ));

        $result = model('App\Models\Clients_model')->get_or_create_lead_by_email($email, $lead_data, $contact_data);
        log_message('notice', 'Create lead from ticket ' . $ticket_id . ' - ' . get_array_value($result, "status"));

        if (get_array_value($result, "status") === "created") {
            log_notification("lead_created", array("lead_id" => get_array_value($result, "lead_id")), $created_by ? $created_by : "0");
        }

        return get_array_value($result, "lead_id") ? get_array_value($result, "lead_id") : 0;
    }

    // the client of the contact with the sender's email, else the sender's lead, else a new lead (automation action link_client_or_lead)
    // returns "client", "lead" or ""
    function link_sender_to_client_or_lead($ticket_id, $lead_source_id = 0) {
        $ticket_info = $this->_get_unlinked_ticket_with_email($ticket_id);
        if (!$ticket_info) {
            return "";
        }

        $contact_info = $this->Users_model->get_one_where_bound(array("email" => trim((string) $ticket_info->creator_email), "user_type" => "client", "deleted" => 0));
        if ($contact_info->id && $contact_info->client_id) {
            return $this->Tickets_model->link_ticket_to_client($ticket_info, $contact_info->client_id, $contact_info->id) ? "client" : "";
        }

        $lead_id = $this->create_lead_from_sender($ticket_id, $lead_source_id);
        return $this->link_to_lead($ticket_id, $lead_id) ? "lead" : "";
    }

    // a new lead (linked with the ticket) only when the sender's email isn't a team member's, a client contact's or a lead's
    // (automation action create_lead_if_new). Returns the new lead id or 0.
    function create_lead_if_sender_is_new($ticket_id, $lead_source_id = 0) {
        $ticket_info = $this->_get_unlinked_ticket_with_email($ticket_id);
        if (!$ticket_info) {
            return 0;
        }

        $email = trim((string) $ticket_info->creator_email);
        if ($this->Users_model->is_email_exists($email) || model('App\Models\Clients_model')->get_lead_by_contact_email($email)) {
            return 0;
        }

        $lead_id = $this->create_lead_from_sender($ticket_id, $lead_source_id);
        return $this->link_to_lead($ticket_id, $lead_id) ? $lead_id : 0;
    }

    // a ticket linked with a client can't have a lead
    function link_to_lead($ticket_id, $lead_id) {
        $lead_id = get_only_numeric_value($lead_id);
        $ticket_info = $ticket_id ? $this->Tickets_model->get_one($ticket_id) : null;
        if (!$lead_id || !$ticket_info || !$ticket_info->id || $ticket_info->client_id) {
            return false;
        }

        $data = array("lead_id" => $lead_id);
        $save_id = $this->Tickets_model->ci_save($data, $ticket_info->id);
        if ($save_id) {
            //the lead's contact with the ticket's email becomes the sender (requester + author of the sender's messages)
            $this->Tickets_model->set_sender_of_ticket($ticket_info->id, $this->get_lead_contact_id_of_email($lead_id, $ticket_info->creator_email, $ticket_info->creator_name));
        }

        return $save_id;
    }

    /*
     * The contact of the lead with this email. When the lead has none, the email is added as a new contact of the lead,
     * unless a team member, a client contact or another lead uses it (one email = one person). Returns the contact id or 0.
     */
    function get_lead_contact_id_of_email($lead_id, $email, $name = "") {
        $lead_id = get_only_numeric_value($lead_id);
        $email = trim((string) $email);
        if (!$lead_id || !$email) {
            return 0;
        }

        $contact_info = $this->Users_model->get_one_where_bound(array("email" => $email, "user_type" => "lead", "client_id" => (int) $lead_id, "deleted" => 0));
        if ($contact_info->id) {
            return $contact_info->id;
        }

        if ($this->Users_model->is_email_exists($email) || model('App\Models\Clients_model')->get_lead_by_contact_email($email)) {
            return 0;
        }

        $name_parts = trim((string) $name) ? explode(" ", trim((string) $name), 2) : array();
        $has_contact = $this->Users_model->get_one_where(array("user_type" => "lead", "client_id" => $lead_id, "deleted" => 0))->id;
        $contact_data = clean_data(array(
            "first_name" => get_array_value($name_parts, 0) ? get_array_value($name_parts, 0) : "",
            "last_name" => get_array_value($name_parts, 1) ? get_array_value($name_parts, 1) : "",
            "email" => $email,
            "client_id" => $lead_id,
            "user_type" => "lead",
            "is_primary_contact" => $has_contact ? 0 : 1,
            "created_at" => get_current_utc_time()
        ));

        $contact_id = $this->Users_model->ci_save($contact_data);
        return $contact_id ? $contact_id : 0;
    }

    private function _get_unlinked_ticket_with_email($ticket_id) {
        $ticket_info = $ticket_id ? $this->Tickets_model->get_one($ticket_id) : null;
        if (!$ticket_info || !$ticket_info->id || $ticket_info->client_id || !trim((string) $ticket_info->creator_email)) {
            return null;
        }
        return $ticket_info;
    }

    private function _is_own_email_address($email_address) {
        foreach (array("imap_email", "gmail_imap_email", "outlook_imap_email", "email_sent_from_address") as $setting_name) {
            $own_email = trim((string) get_setting($setting_name));
            if ($own_email && strcasecmp($own_email, $email_address) === 0) {
                return true;
            }
        }

        return false;
    }

    // out-of-office replies, bounces and other automatic emails (RFC 3834 Auto-Submitted and the common headers)
    private function _is_auto_generated_email($raw_headers, $email_address) {
        $local_part = strtolower((string) strstr($email_address, "@", true));
        if (in_array($local_part, array("mailer-daemon", "postmaster"), true)) {
            return true;
        }

        $headers = preg_replace("/\r?\n[ \t]+/", " ", (string) $raw_headers); //unfold
        if (!$headers) {
            return false;
        }

        if (preg_match('/^Auto-Submitted:\s*(\S+)/im', $headers, $matches) && strtolower(trim($matches[1], " ;")) !== "no") {
            return true;
        }

        if (preg_match('/^(X-Autoreply|X-Autorespond):/im', $headers)) {
            return true;
        }

        return preg_match('/^Precedence:\s*(bulk|junk|auto_reply|list)\b/im', $headers) ? true : false;
    }

    /*
     * passed = the receiving server's DMARC, DKIM or SPF check passed for the sender's domain,
     * failed = it has a result but nothing passed for that domain, unknown = no result.
     * Only the topmost Authentication-Results header is used: it's added by the receiving server, lower ones can come from the sender.
     */
    function get_email_authentication($raw_headers = "", $from_email = "", $given_result = "") {
        if (in_array($given_result, array("passed", "failed", "unknown"), true)) {
            return $given_result;
        }

        $domain = strtolower(trim((string) substr((string) strrchr((string) $from_email, "@"), 1)));
        if (!$raw_headers || !$domain) {
            return "unknown";
        }

        $headers = preg_replace("/\r?\n[ \t]+/", " ", (string) $raw_headers); //unfold
        if (!preg_match('/^Authentication-Results:\s*(.*)$/im', $headers, $matches)) {
            return "unknown";
        }

        $result = strtolower($matches[1]);

        if (preg_match('/\bdmarc=(\w+)/', $result, $dmarc)) {
            $header_from = preg_match('/\bdmarc=pass[^;]*?header\.from=([^\s;]+)/', $result, $from_matches) ? trim($from_matches[1], " ;\"'") : $domain;
            if ($dmarc[1] === "pass" && $this->_is_same_domain($header_from, $domain)) {
                return "passed";
            }

            if ($dmarc[1] === "fail") {
                return "failed"; //the sender's domain policy says it isn't theirs
            }
        }

        if (preg_match_all('/\bdkim=(\w+)[^;]*?header\.[di]=@?([^\s;]+)/', $result, $dkim_results, PREG_SET_ORDER)) {
            foreach ($dkim_results as $dkim) {
                if ($dkim[1] === "pass" && $this->_is_same_domain(trim($dkim[2], " ;\"'"), $domain)) {
                    return "passed";
                }
            }
        }

        // spf checks the envelope sender: it counts when that is the same domain as the From address
        if (preg_match_all('/\bspf=(\w+)[^;]*?smtp\.mailfrom=([^\s;]+)/', $result, $spf_results, PREG_SET_ORDER)) {
            foreach ($spf_results as $spf) {
                $mailfrom_domain = trim($spf[2], " ;\"'<>");
                $mailfrom_domain = str_contains($mailfrom_domain, "@") ? substr($mailfrom_domain, strrpos($mailfrom_domain, "@") + 1) : $mailfrom_domain;
                if ($spf[1] === "pass" && $this->_is_same_domain($mailfrom_domain, $domain)) {
                    return "passed";
                }
            }
        }

        return preg_match('/\b(dkim|dmarc|spf)=/', $result) ? "failed" : "unknown";
    }

    // signed by the sender's domain or its parent domain (mail.example.com is signed by example.com)
    private function _is_same_domain($signing_domain, $sender_domain) {
        $signing_domain = strtolower($signing_domain);
        if (!$signing_domain) {
            return false;
        }

        return $signing_domain === $sender_domain || str_ends_with($sender_domain, "." . $signing_domain);
    }

    private function _cut_html_by_separator($html) {
        // Remove tagged version
        $html = preg_replace(
            '/<[^>]*>\s*##-\s*please\s*type\s*your\s*reply\s*above\s*this\s*line\s*-##\s*<\/[^>]*>.*$/is',
            '',
            $html
        );

        // Fallback if plain text version exists
        $html = preg_replace(
            '/##-\s*please\s*type\s*your\s*reply\s*above\s*this\s*line\s*-##.*$/is',
            '',
            $html
        );

        return trim($html);
    }

    // save tickets comment
    private function _save_tickets_comment($ticket_id, $data, $client_info, $is_reply = false) {
        $description = $is_reply ? get_array_value($data, "email_reply_content") : get_array_value($data, "email_content");
        $description = $this->_cut_html_by_separator($description); // remove the content after ##- Please type your reply above this line -##

        $email_authentication = get_array_value($data, "email_authentication");
        $comment_data = array(
            "description" => $description,
            "ticket_id" => $ticket_id,
            "created_by" => $client_info->id ? $client_info->id : 0,
            "created_at" => get_current_utc_time(),
            "email_authentication" => in_array($email_authentication, array("passed", "failed"), true) ? $email_authentication : "",
            "email_subject" => mb_substr(trim((string) get_array_value($data, "email_subject")), 0, 1000)
        );

        $comment_data = clean_data($comment_data);

        // <id@domain> looks like a tag to clean_data(), it's checked here instead (never shown, only sent in the email headers)
        $email_message_id = (string) get_array_value($data, "email_message_id");
        $comment_data["email_message_id"] = preg_match('/^<[^<>\s]{1,253}>$/', $email_message_id) ? $email_message_id : "";

        $files_data = get_array_value($data, "email_attachments");
        $comment_data["files"] = $files_data ? serialize($files_data) : "";

        // add client_replied status when it's a reply
        if ($is_reply) {
            $ticket_data = array(
                "status" => "client_replied",
                "last_activity_at" => get_current_utc_time(),
                "client_last_activity_at" => get_current_utc_time()
            );

            $this->Tickets_model->ci_save($ticket_data, $ticket_id);
        }

        $ticket_comment_id = $this->Ticket_comments_model->ci_save($comment_data);

        if (!$is_reply && !get_array_value($data, "is_auto_generated")) {
            add_auto_reply_to_ticket($ticket_id);
        }

        return $ticket_comment_id;
    }

    /*
     * An email which couldn't be imported after Email_import_tracker::MAX_ATTEMPTS: a ticket from its headers tells the team to check the mailbox.
     * $info: email_subject, email_from, email_to, email_cc, email_date (all optional). No client or creator email, so nothing is sent to the sender.
     */
    function create_import_failed_ticket($info = array()) {
        $subject = trim((string) get_array_value($info, "email_subject"));

        $details = "";
        foreach (array("from" => "email_from", "to" => "email_to", "cc" => "email_cc", "subject" => "email_subject", "date" => "email_date") as $lang_key => $key) {
            $value = trim((string) get_array_value($info, $key));
            if ($value !== "") {
                $details .= "<li><b>" . app_lang($lang_key) . ":</b> " . htmlspecialchars(mb_substr($value, 0, 1000), ENT_QUOTES, "UTF-8") . "</li>";
            }
        }

        $now = get_current_utc_time();
        $ticket_data = array(
            "title" => mb_substr(app_lang("email_could_not_be_imported") . ($subject !== "" ? ": " . $subject : ""), 0, 250),
            "created_at" => $now,
            "client_id" => 0,
            "created_by" => 0,
            "requested_by" => 0,
            "last_activity_at" => $now
        );
        $ticket_data = clean_data(array_merge($ticket_data, get_next_display_id("ticket")));

        $ticket_id = $this->Tickets_model->ci_save($ticket_data);
        if (!$ticket_id) {
            return false;
        }

        // fixed markup + htmlspecialchars values: not passed to clean_data(), its xss_clean decodes the entities (<e@x.test> becomes a tag)
        $comment_data = array(
            "description" => "<p><b>" . app_lang("email_could_not_be_imported_details") . "</b></p>" . ($details ? "<ul>" . $details . "</ul>" : ""),
            "ticket_id" => (int) $ticket_id,
            "created_by" => 0,
            "created_at" => $now
        );
        $ticket_comment_id = $this->Ticket_comments_model->ci_save($comment_data);

        log_notification("ticket_created", array("ticket_id" => $ticket_id, "ticket_comment_id" => $ticket_comment_id), "0");

        return $ticket_id;
    }

    // the ticket's creator, contacts of the ticket's client and cc'd emails can reply to a ticket
    private function _can_reply_to_ticket($ticket_id, $email_address = "", $client_info = null) {
        if (!$email_address) {
            return false;
        }

        $ticket_info = $this->Tickets_model->get_one($ticket_id);
        if (!$ticket_info->id) {
            return false;
        }

        if ($ticket_info->creator_email && strcasecmp(trim($ticket_info->creator_email), trim($email_address)) === 0) {
            return true;
        }

        if ($client_info && $client_info->id && $ticket_info->client_id && $client_info->client_id == $ticket_info->client_id) {
            return true;
        }

        $cc_items = $ticket_info->cc_contacts_and_emails ? explode(",", $ticket_info->cc_contacts_and_emails) : array();
        foreach ($cc_items as $cc_item) {
            $cc_item = trim($cc_item);
            if ($cc_item && !is_numeric($cc_item) && strcasecmp($cc_item, trim($email_address)) === 0) {
                return true;
            }
        }

        return false;
    }

    /*
     * Message ids of an email from its raw headers: message_id = its Message-ID, parent_ids = In-Reply-To + References.
     * Plugins can pass them in the data instead (email_message_id, email_parent_message_ids array).
     */
    function get_email_thread_ids($raw_headers = "", $data = array()) {
        $headers = preg_replace("/\r?\n[ \t]+/", " ", is_string($raw_headers) ? $raw_headers : ""); //unfold

        $get_ids = function ($header_name) use ($headers) {
            if (!$headers || !preg_match_all('/^' . $header_name . ':\s*(.*)$/im', $headers, $matches)) {
                return array();
            }

            preg_match_all('/<[^<>\s]+>/', implode(" ", $matches[1]), $id_matches);
            return $id_matches[0];
        };

        $message_id = trim((string) get_array_value($data, "email_message_id"));
        if (!$message_id) {
            $message_ids = $get_ids("Message-ID");
            $message_id = $message_ids ? $message_ids[0] : "";
        }
        if ($message_id && !str_starts_with($message_id, "<")) {
            $message_id = "<" . $message_id . ">";
        }

        $parent_ids = get_array_value($data, "email_parent_message_ids");
        if (!is_array($parent_ids)) {
            $parent_ids = array_merge($get_ids("In-Reply-To"), $get_ids("References"));
        }

        $parent_ids = array_values(array_unique(array_filter(array_map(function ($id) {
            return mb_substr(trim((string) $id), 0, 255);
        }, $parent_ids))));

        return array(
            "message_id" => strlen($message_id) <= 255 ? $message_id : "",
            "parent_ids" => array_diff($parent_ids, array($message_id))
        );
    }

    // the ticket of a reply: first the thread's message id, then the emails it replies to (In-Reply-To/References), then a #id in the subject ("Re: Ticket #12 - Title")
    // only a ticket the sender can reply to is returned. The reference id is cleared when it belongs to a ticket the sender can't reply to.
    private function _get_parent_ticket_id($subject, &$reference_id, $email_address, $client_info, $parent_message_ids = array()) {
        if ($reference_id) {
            $existing_ticket_info = $this->Tickets_model->get_one_where_bound(array("message_id" => (string) $reference_id, "deleted" => 0)); // bound: long References lists and ids like <CA+0xA@...> fail _get_clean_value
            if ($existing_ticket_info->id) {
                if ($this->_can_reply_to_ticket($existing_ticket_info->id, $email_address, $client_info)) {
                    return $existing_ticket_info->id;
                }

                $reference_id = ""; //the new ticket shouldn't take another ticket's thread
                return false;
            }
        }

        $ticket_id = $this->Ticket_comments_model->get_ticket_id_of_email_message_ids($parent_message_ids);
        if ($ticket_id && $this->_can_reply_to_ticket($ticket_id, $email_address, $client_info)) {
            return $ticket_id;
        }

        if (!$subject || !preg_match_all('/#(\d+)\b/', $subject, $matches)) {
            return $this->_get_parent_ticket_id_by_subject($subject, $email_address, $client_info);
        }

        // the subject can have other numbers too (like "Order #A55 - Ticket #12"), use the first ticket the sender can reply to
        foreach (array_unique($matches[1]) as $ticket_id) {
            $ticket_id = (int) $ticket_id;
            if (!$ticket_id) {
                continue;
            }

            $existing_ticket_info = $this->Tickets_model->get_one_where(array("id" => $ticket_id, "deleted" => 0));
            if ($existing_ticket_info->id && $this->_can_reply_to_ticket($ticket_id, $email_address, $client_info)) {
                return $ticket_id;
            }
        }

        return $this->_get_parent_ticket_id_by_subject($subject, $email_address, $client_info);
    }

    /*
     * A reply ("Re: <subject>") whose thread headers don't match: the ticket emails of a mail thread have the client's subject and no #id,
     * and some senders (Microsoft Outlook, plugin protocols) can't set In-Reply-To/References, so the reply only has our unknown message id.
     * The sender's most recent mail-thread ticket with the same subject (without Re:/Fwd:) is the parent.
     */
    private function _get_parent_ticket_id_by_subject($subject, $email_address, $client_info) {
        $is_reply = false;
        $base_subject = mb_strtolower(get_email_base_subject($subject, $is_reply));
        if (!$is_reply || $base_subject === "") {
            return false;
        }

        $client_id = ($client_info && $client_info->id) ? $client_info->client_id : 0;
        $tickets = $this->Ticket_comments_model->get_email_thread_subjects_of_sender($email_address, $client_id);
        foreach ($tickets as $ticket_id => $subjects) {
            foreach ($subjects as $ticket_subject) {
                if (mb_strtolower(get_email_base_subject($ticket_subject)) === $base_subject) {
                    if ($this->_can_reply_to_ticket($ticket_id, $email_address, $client_info)) {
                        return $ticket_id;
                    }
                    break;
                }
            }
        }

        return false;
    }
}
