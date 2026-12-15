<?php

namespace App\Models;

class Ci_sessions_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'ci_sessions';
        parent::__construct($this->table);
    }

    function delete_session_by_date($date) {
        $date = $this->_get_clean_value($date);
        $ci_sessions_table = $this->db->prefixTable("ci_sessions");

        //compare the raw column (not DATE(timestamp)) so the timestamp index is used,
        //and delete in small batches to avoid long table locks on big session tables
        $before = add_period_to_date($date, 1, "days") . " 00:00:00";
        $batch_size = 5000;

        do {
            $sql = "DELETE FROM $ci_sessions_table WHERE $ci_sessions_table.timestamp<'$before' LIMIT $batch_size";
            $this->db->query($sql);
            $deleted_rows = $this->db->affectedRows();
        } while ($deleted_rows >= $batch_size);
    }

}
