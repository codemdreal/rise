<?php

namespace App\Models;

//short lived per-user events for the live updates poller (Libraries/Live_events.php)
class Live_events_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'live_events';
        parent::__construct($this->table);
    }

    //$rows = array of array(user_id, event, data json)
    function insert_events($rows) {
        if (!$rows) {
            return false;
        }

        $now = get_current_utc_time();
        foreach (array_chunk($rows, 500) as $chunk) {
            $batch = array();
            foreach ($chunk as $row) {
                $batch[] = array(
                    "user_id" => (int) get_array_value($row, "user_id"),
                    "event" => get_array_value($row, "event"),
                    "data" => get_array_value($row, "data"),
                    "created_at" => $now
                );
            }
            $this->db->table('live_events')->insertBatch($batch);
        }

        return true;
    }

    function get_last_id() {
        $live_events_table = $this->db->prefixTable('live_events');
        $row = $this->db->query("SELECT MAX($live_events_table.id) AS last_id FROM $live_events_table")->getRow();
        return $row && $row->last_id ? (int) $row->last_id : 0;
    }

    function get_user_events($user_id, $after_id, $limit = 100) {
        $live_events_table = $this->db->prefixTable('live_events');
        $user_id = (int) $user_id;
        $after_id = (int) $after_id;
        $limit = (int) $limit;

        $sql = "SELECT $live_events_table.id, $live_events_table.event, $live_events_table.data
        FROM $live_events_table
        WHERE $live_events_table.user_id=$user_id AND $live_events_table.id>$after_id
        ORDER BY $live_events_table.id ASC
        LIMIT $limit";

        return $this->db->query($sql)->getResult();
    }

    //the events are only needed for a few minutes (the poller catches up with a full refresh after a long break)
    function delete_old_events($older_than_minutes = 60) {
        $live_events_table = $this->db->prefixTable('live_events');
        $date = $this->db->escape(gmdate("Y-m-d H:i:s", time() - ((int) $older_than_minutes * 60)));
        return $this->db->query("DELETE FROM $live_events_table WHERE $live_events_table.created_at<$date LIMIT 5000");
    }
}
