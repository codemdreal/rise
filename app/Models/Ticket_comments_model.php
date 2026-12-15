<?php

namespace App\Models;

class Ticket_comments_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'ticket_comments';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $tickets_table = $this->db->prefixTable('tickets');
        $ticket_comments_table = $this->db->prefixTable('ticket_comments');
        $users_table = $this->db->prefixTable('users');
        $pin_comments_table = $this->db->prefixTable('pin_comments');

        $where = "";
        $sort = "ASC";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $ticket_comments_table.id=$id";
        }

        $ticket_id = $this->_get_clean_value($options, "ticket_id");
        if ($ticket_id) {
            $where .= " AND $ticket_comments_table.ticket_id=$ticket_id";
        }

        $after_id = $this->_get_clean_value($options, "after_id");
        if ($after_id) {
            $where .= " AND $ticket_comments_table.id>$after_id";
        }

        $sort_decending = $this->_get_clean_value($options, "sort_as_decending");
        if ($sort_decending) {
            $sort = "DESC";
        }

        $is_note = $this->_get_clean_value($options, "is_note");
        if (!is_null($is_note)) {
            $where .= " AND $ticket_comments_table.is_note=$is_note";
        }

        $created_by = $this->_get_clean_value($options, "created_by");
        if (!is_null($created_by)) {
            $where .= " AND $ticket_comments_table.created_by=$created_by";
        }

        $extra_select = "";
        $login_user_id = $this->_get_clean_value($options, "login_user_id");
        if ($login_user_id) {
            $extra_select = ", (SELECT count($pin_comments_table.id) FROM $pin_comments_table WHERE $pin_comments_table.ticket_comment_id=$ticket_comments_table.id AND $pin_comments_table.deleted=0 AND $pin_comments_table.pinned_by=$login_user_id) as pinned_comment_status";
        }

        $sql = "SELECT $ticket_comments_table.*, CONCAT($users_table.first_name, ' ',$users_table.last_name) AS created_by_user, $users_table.image as created_by_avatar, $users_table.user_type, $tickets_table.creator_name, $tickets_table.creator_email $extra_select
        FROM $ticket_comments_table
        LEFT JOIN $users_table ON $users_table.id= $ticket_comments_table.created_by
        LEFT JOIN $tickets_table ON $tickets_table.id= $ticket_comments_table.ticket_id
        WHERE $ticket_comments_table.deleted=0 $where
        ORDER BY $ticket_comments_table.created_at $sort";

        return $this->db->query($sql);
    }

    //the ticket of an email reply: a comment saved from one of the emails in its In-Reply-To/References headers
    function get_ticket_id_of_email_message_ids($message_ids = array()) {
        $message_ids = is_array($message_ids) ? array_slice(array_filter(array_map("trim", $message_ids)), -50) : array();
        if (!$message_ids) {
            return 0;
        }

        $ticket_comments_table = $this->db->prefixTable('ticket_comments');
        $tickets_table = $this->db->prefixTable('tickets');

        $escaped_ids = array();
        foreach ($message_ids as $message_id) {
            $escaped_ids[] = $this->db->escape(mb_substr($message_id, 0, 255));
        }
        $escaped_ids = implode(",", $escaped_ids);

        $sql = "SELECT $ticket_comments_table.ticket_id
        FROM $ticket_comments_table
        INNER JOIN $tickets_table ON $tickets_table.id=$ticket_comments_table.ticket_id AND $tickets_table.deleted=0
        WHERE $ticket_comments_table.deleted=0 AND $ticket_comments_table.email_message_id IN($escaped_ids)
        ORDER BY $ticket_comments_table.id DESC
        LIMIT 1";

        $row = $this->db->query($sql)->getRow();
        return $row ? (int) $row->ticket_id : 0;
    }

    /*
     * Recent tickets of an email sender that have a mail thread (email piping): array(ticket_id => array of subjects: title + email subjects).
     * Replies without matching thread headers are found by the subject (Ticket::_get_parent_ticket_id).
     */
    function get_email_thread_subjects_of_sender($email, $client_id = 0, $limit = 20) {
        $email = trim((string) $email);
        $client_id = (int) $client_id;
        if (!$email) {
            return array();
        }

        $ticket_comments_table = $this->db->prefixTable('ticket_comments');
        $tickets_table = $this->db->prefixTable('tickets');
        $limit = max(1, (int) $limit);

        $sender_where = "$tickets_table.creator_email=" . $this->db->escape($email);
        if ($client_id) {
            $sender_where .= " OR $tickets_table.client_id=$client_id";
        }

        $tickets = $this->db->query("SELECT $tickets_table.id, $tickets_table.title
            FROM $tickets_table
            WHERE $tickets_table.deleted=0 AND ($sender_where)
                AND EXISTS (SELECT 1 FROM $ticket_comments_table WHERE $ticket_comments_table.ticket_id=$tickets_table.id AND $ticket_comments_table.deleted=0 AND $ticket_comments_table.email_message_id!='')
            ORDER BY $tickets_table.last_activity_at DESC, $tickets_table.id DESC
            LIMIT $limit")->getResult();

        $result = array();
        foreach ($tickets as $ticket) {
            $result[$ticket->id] = array($ticket->title);
        }

        if ($result) {
            $ticket_ids = implode(",", array_keys($result));
            $comments = $this->db->query("SELECT $ticket_comments_table.ticket_id, $ticket_comments_table.email_subject
                FROM $ticket_comments_table
                WHERE $ticket_comments_table.deleted=0 AND $ticket_comments_table.ticket_id IN($ticket_ids) AND $ticket_comments_table.email_subject!=''")->getResult();
            foreach ($comments as $comment) {
                $result[$comment->ticket_id][] = $comment->email_subject;
            }
        }

        return $result;
    }

    //the emails of a ticket that came by email piping: message ids (oldest first) + the subject of the last one
    function get_email_thread_info($ticket_id) {
        $ticket_id = (int) $ticket_id;
        $ticket_comments_table = $this->db->prefixTable('ticket_comments');

        $sql = "SELECT $ticket_comments_table.email_message_id, $ticket_comments_table.email_subject
        FROM $ticket_comments_table
        WHERE $ticket_comments_table.deleted=0 AND $ticket_comments_table.ticket_id=$ticket_id AND $ticket_comments_table.email_message_id!=''
        ORDER BY $ticket_comments_table.id ASC";

        $message_ids = array();
        $subject = "";
        foreach ($this->db->query($sql)->getResult() as $row) {
            $message_ids[] = $row->email_message_id;
            if (trim((string) $row->email_subject) !== "") {
                $subject = $row->email_subject;
            }
        }

        return array("message_ids" => $message_ids, "subject" => $subject);
    }
}
