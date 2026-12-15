<?php

namespace App\Models;

class Verification_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'verification';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $verification_table = $this->db->prefixTable("verification");

        $where = "";

        $code = $this->_get_clean_value($options, "code");
        if ($code) {
            $where .= " AND $verification_table.code='$code'";
        }

        $type = $this->_get_clean_value($options, "type");
        if ($type) {
            $where .= " AND $verification_table.type='$type'";
        }

        $sql = "SELECT $verification_table.*
        FROM $verification_table
        WHERE $verification_table.deleted=0 $where";
        return $this->db->query($sql);
    }

    //online payment verification row, including a completed one (soft deleted by claim_online_payment)
    function get_online_payment_verification($code = "") {
        if (!(is_string($code) && preg_match('/^[A-Za-z0-9]{6,50}$/', $code))) {
            return null;
        }

        $row = $this->db_builder->getWhere(array("code" => $code, "type" => "invoice_payment"), 1)->getRow();
        return $row ? $row : null;
    }

    //mark an online payment as being processed, only one request (redirect/webhook) can claim it
    function claim_online_payment($id = 0) {
        $verification_table = $this->db->prefixTable("verification");
        $id = $this->_get_clean_numeric_value($id, "id");
        if (!$id) {
            return false;
        }

        $this->db->query("UPDATE $verification_table SET $verification_table.deleted=1 WHERE $verification_table.id=$id AND $verification_table.deleted=0");
        return $this->db->affectedRows() === 1;
    }

    function release_online_payment($id = 0) {
        $verification_table = $this->db->prefixTable("verification");
        $id = $this->_get_clean_numeric_value($id, "id");
        if ($id) {
            $this->db->query("UPDATE $verification_table SET $verification_table.deleted=0 WHERE $verification_table.id=$id");
        }
    }

    //online payments not completed yet (also claimed ones whose processing died), untouched for $idle_minutes, least recently checked first
    //(created_at is a timestamp updated on every change, compared in the database's own time zone)
    function get_unfinished_online_payments($idle_minutes = 10, $limit = 200) {
        $verification_table = $this->db->prefixTable("verification");
        $idle_minutes = (int) $idle_minutes;
        $limit = (int) $limit;
        $sql = "SELECT $verification_table.id, $verification_table.code, $verification_table.params
        FROM $verification_table
        WHERE $verification_table.type='invoice_payment' AND $verification_table.created_at<=(NOW() - INTERVAL $idle_minutes MINUTE)
            AND $verification_table.params LIKE '%\"payment_version\"%' AND $verification_table.params NOT LIKE '%\"completed_redirect_to\"%'
            AND $verification_table.params NOT LIKE '%\"recheck_stopped\"%'
        ORDER BY $verification_table.created_at ASC, $verification_table.id ASC
        LIMIT $limit";
        return $this->db->query($sql);
    }

    //database lock while a request processes an online payment, returns the lock name ("" when another request holds it)
    //the database releases it when the request dies (ex: the server restarts), so a retry can complete that payment
    function lock_online_payment($id = 0, $wait_seconds = 10) {
        $id = $this->_get_clean_numeric_value($id, "id");
        if (!$id) {
            return "";
        }

        try {
            $lock_name = "rise_payment_" . md5($this->db->database . $this->db->getPrefix() . $id);
            $row = $this->db->query("SELECT GET_LOCK(" . $this->db->escape($lock_name) . ", " . ((int) $wait_seconds) . ") AS locked")->getRow();
            return ($row && $row->locked == 1) ? $lock_name : "";
        } catch (\Throwable $ex) {
            log_message("error", "Online payment lock failed: " . $ex->getMessage());
        }

        return "";
    }

    function unlock_online_payment($lock_name = "") {
        if (!$lock_name) {
            return;
        }

        try {
            $this->db->query("SELECT RELEASE_LOCK(" . $this->db->escape($lock_name) . ")");
        } catch (\Throwable $ex) {
            log_message("error", "Online payment unlock failed: " . $ex->getMessage());
        }
    }

    function update_params($id = 0, $params = "") {
        $id = $this->_get_clean_numeric_value($id, "id");
        if ($id) {
            $this->db_builder->where("id", $id)->update(array("params" => $params));
        }
    }

    //delete all reset password codes of an email (params is a json string)
    function delete_reset_password_codes_of_email($email) {
        if (!$email) {
            return false;
        }

        $verification_table = $this->db->prefixTable("verification");
        $email_param = substr(json_encode(array("email" => $email)), 1, -1); //"email":"..."
        $email_param = $this->db->escapeLikeString($email_param);

        $sql = "DELETE FROM $verification_table WHERE $verification_table.type='reset_password' AND $verification_table.params LIKE '%$email_param%' ESCAPE '!'";
        return $this->db->query($sql);
    }
}
