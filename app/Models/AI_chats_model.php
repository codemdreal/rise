<?php

namespace App\Models;

class AI_chats_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'ai_chats';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $ai_chats_table = $this->db->prefixTable('ai_chats');
        $users_table = $this->db->prefixTable('users');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $ai_chats_table.id=$id";
        }

        $chat_id = $this->_get_clean_value($options, "chat_id");
        if ($chat_id) {
            $where .= " AND $ai_chats_table.id=$chat_id";
        }

        $user_id = $this->_get_clean_value($options, "user_id");
        if ($user_id) {
            $where .= " AND $ai_chats_table.created_by=$user_id";
        }

        $ai_agent_id = $this->_get_clean_value($options, "ai_agent_id");
        if ($ai_agent_id) {
            $where .= " AND $ai_chats_table.ai_agent_id=$ai_agent_id";
        }

        $last_message_id = $this->_get_clean_value($options, "last_message_id");
        if ($last_message_id) {
            $where .= " AND $ai_chats_table.id>$last_message_id";
        }

        $limit = $this->_get_clean_value($options, "limit");
        $limit = $limit ? $limit : "30";
        $offset = $this->_get_clean_value($options, "offset");
        $offset = $offset ? $offset : "0";

        $sql = "SELECT * FROM (SELECT $ai_chats_table.*, CONCAT($users_table.first_name, ' ', $users_table.last_name) AS user_name
            FROM $ai_chats_table
            LEFT JOIN $users_table ON $users_table.id = $ai_chats_table.created_by
            WHERE $ai_chats_table.deleted = 0 $where
            ORDER BY $ai_chats_table.id DESC
            LIMIT $offset, $limit
        ) AS new_chat
        ORDER BY id ASC";

        $query = $this->db->query($sql);

        $data = new \stdClass();
        $data->result = $query->getResult();
        $data->row = $query->getRow();
        $data->found_rows = 0;

        if ($chat_id) {
            $data->found_rows = $this->db->query("SELECT COUNT(id) AS found_rows FROM $ai_chats_table WHERE $ai_chats_table.id = $chat_id")->getRow()->found_rows;
        }

        return $data;
    }

    //chats of clients and public visitors (created_by=0) with the customer, assignee and last activity
    function get_customer_chats($options = array()) {
        $ai_chats_table = $this->db->prefixTable('ai_chats');
        $ai_agents_table = $this->db->prefixTable('ai_agents');
        $ai_chat_messages_table = $this->db->prefixTable('ai_chat_messages');
        $users_table = $this->db->prefixTable('users');
        $clients_table = $this->db->prefixTable('clients');

        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $ai_chats_table.id=$id";
        }

        $status = $this->_get_clean_value($options, "status");
        if ($status) {
            $where .= " AND $ai_chats_table.status='$status'";
        }

        $assigned_to = $this->_get_clean_numeric_value(get_array_value($options, "assigned_to"));
        if ($assigned_to) {
            $where .= " AND $ai_chats_table.assigned_to=$assigned_to";
        }

        $ai_agent_id = $this->_get_clean_value($options, "ai_agent_id");
        if ($ai_agent_id) {
            $where .= " AND $ai_chats_table.ai_agent_id=$ai_agent_id";
        }

        $chat_type = $this->_get_clean_value($options, "chat_type");
        if ($chat_type === "public") {
            $where .= " AND $ai_chats_table.created_by=0";
        } else if ($chat_type === "client") {
            $where .= " AND $ai_chats_table.created_by!=0";
        }

        $sql = "SELECT $ai_chats_table.*, $ai_agents_table.title AS ai_agent_name, $ai_agents_table.ai_service AS ai_agent_service, $ai_agents_table.image AS ai_agent_image,
            CONCAT($users_table.first_name, ' ', $users_table.last_name) AS customer_name, $users_table.image AS customer_image, $users_table.client_id, $clients_table.company_name,
            CONCAT(assigned_table.first_name, ' ', assigned_table.last_name) AS assigned_to_user, assigned_table.image AS assigned_to_avatar,
            (SELECT MAX($ai_chat_messages_table.created_at) FROM $ai_chat_messages_table WHERE $ai_chat_messages_table.chat_id=$ai_chats_table.id AND $ai_chat_messages_table.deleted=0) AS last_activity_at,
            (SELECT COUNT($ai_chat_messages_table.id) FROM $ai_chat_messages_table WHERE $ai_chat_messages_table.chat_id=$ai_chats_table.id AND $ai_chat_messages_table.deleted=0 AND $ai_chat_messages_table.ai_agent_id=0 AND $ai_chat_messages_table.user_id=$ai_chats_table.created_by) AS total_customer_messages,
            (SELECT last_message.ai_agent_id=0 AND last_message.user_id=$ai_chats_table.created_by FROM $ai_chat_messages_table AS last_message WHERE last_message.chat_id=$ai_chats_table.id AND last_message.deleted=0 ORDER BY last_message.id DESC LIMIT 1) AS customer_wrote_last
        FROM $ai_chats_table
        LEFT JOIN $ai_agents_table ON $ai_agents_table.id=$ai_chats_table.ai_agent_id
        LEFT JOIN $users_table ON $users_table.id=$ai_chats_table.created_by
        LEFT JOIN $clients_table ON $clients_table.id=$users_table.client_id
        LEFT JOIN $users_table AS assigned_table ON assigned_table.id=$ai_chats_table.assigned_to
        WHERE $ai_chats_table.deleted=0 AND ($ai_chats_table.created_by=0 OR $users_table.user_type='client') $where
        ORDER BY last_activity_at DESC";

        return $this->db->query($sql);
    }

    //changes when a client/public chat is added, gets a message or changes status/assignee (review list auto refresh)
    function get_customer_chats_signature($assigned_to = 0) {
        $ai_chats_table = $this->db->prefixTable('ai_chats');
        $ai_chat_messages_table = $this->db->prefixTable('ai_chat_messages');
        $users_table = $this->db->prefixTable('users');

        $where = "";
        $assigned_to = $this->_get_clean_numeric_value($assigned_to);
        if ($assigned_to) {
            $where .= " AND $ai_chats_table.assigned_to=$assigned_to";
        }

        $sql = "SELECT COUNT($ai_chats_table.id) AS total, SUM(CRC32(CONCAT($ai_chats_table.id, '-', $ai_chats_table.status, '-', $ai_chats_table.assigned_to))) AS state,
            MAX((SELECT MAX($ai_chat_messages_table.id) FROM $ai_chat_messages_table WHERE $ai_chat_messages_table.chat_id=$ai_chats_table.id AND $ai_chat_messages_table.deleted=0)) AS last_message_id
        FROM $ai_chats_table
        LEFT JOIN $users_table ON $users_table.id=$ai_chats_table.created_by
        WHERE $ai_chats_table.deleted=0 AND ($ai_chats_table.created_by=0 OR $users_table.user_type='client') $where";

        $row = $this->db->query($sql)->getRow();
        return md5($row->total . "|" . $row->state . "|" . $row->last_message_id);
    }

    //transferred chats of a team member which wait for a reply (the customer wrote last)
    function count_waiting_chats($user_id) {
        $ai_chats_table = $this->db->prefixTable('ai_chats');
        $ai_chat_messages_table = $this->db->prefixTable('ai_chat_messages');
        $user_id = $this->_get_clean_numeric_value($user_id);

        $sql = "SELECT COUNT($ai_chats_table.id) AS total
        FROM $ai_chats_table
        WHERE $ai_chats_table.deleted=0 AND $ai_chats_table.status='transferred' AND $ai_chats_table.assigned_to=$user_id
            AND (SELECT last_message.ai_agent_id=0 AND last_message.user_id=$ai_chats_table.created_by FROM $ai_chat_messages_table AS last_message WHERE last_message.chat_id=$ai_chats_table.id AND last_message.deleted=0 ORDER BY last_message.id DESC LIMIT 1)";

        return $this->db->query($sql)->getRow()->total;
    }

    function get_ai_chat_list($options = array()) {
        $ai_chats_table = $this->db->prefixTable('ai_chats');
        $ai_agents_table = $this->db->prefixTable('ai_agents');

        $login_user_id = $this->_get_clean_value($options, "login_user_id");

        $where = "";
        $accessible_ai_agents = $this->_get_clean_value($options, "accessible_ai_agents");
        if ($accessible_ai_agents) {
            $where .= " AND FIND_IN_SET($ai_chats_table.ai_agent_id, '$accessible_ai_agents')";
        }

        $sql = "SELECT $ai_chats_table.*, $ai_agents_table.title as ai_agent_name, $ai_agents_table.ai_service as ai_agent_service, $ai_agents_table.image as ai_agent_image
        FROM $ai_chats_table
        LEFT JOIN $ai_agents_table ON $ai_agents_table.id = $ai_chats_table.ai_agent_id
        WHERE $ai_chats_table.deleted=0 AND $ai_chats_table.created_by=$login_user_id $where
        GROUP BY $ai_chats_table.id
        ORDER BY $ai_chats_table.created_at DESC";

        return $this->db->query($sql);
    }
}
