<?php

namespace App\Models;

class Automation_settings_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = 'automation_settings';
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $automation_settings_table = $this->db->prefixTable('automation_settings');
        $where = "";
        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where = " AND $automation_settings_table.id=$id";
        }

        $related_to = $this->_get_clean_value($options, "related_to");
        if ($related_to) {
            $where .= " AND $automation_settings_table.related_to='$related_to'";
        }

        $event_name = $this->_get_clean_value($options, "event_name");
        if ($event_name) {
            $where .= " AND $automation_settings_table.event_name='$event_name'";
        }

        $status = $this->_get_clean_value($options, "status");
        if ($status) {
            $where .= " AND $automation_settings_table.status='$status'";
        }

        $sql = "SELECT $automation_settings_table.*
        FROM $automation_settings_table
        WHERE $automation_settings_table.deleted=0 $where";
        return $this->db->query($sql);
    }

    function save_setting($data, $id = 0) {
        $saved_id = parent::ci_save($data, $id);
        $this->sync_automation_settings();
        return $saved_id;
    }

    function delete_setting($options) {
        $id = $this->_get_clean_value($options, "id");
        $undo = $this->_get_clean_value($options, "undo");
        $info = $this->get_one($id);
        if (!$info || !$info->id) {
            return false;
        }

        $success = parent::delete($id, $undo ? true : false);
        $this->sync_automation_settings();
        return $success;
    }

    // setting "automation_settings" = events which have an active automation (only those events are checked)
    // rebuilt from the rows, so it can't miss an event after edit, status change, delete or undo
    function sync_automation_settings() {
        $automation_settings_table = $this->db->prefixTable('automation_settings');
        $rows = $this->db->query("SELECT DISTINCT $automation_settings_table.event_name FROM $automation_settings_table WHERE $automation_settings_table.deleted=0 AND $automation_settings_table.status='active'")->getResult();

        $events = array();
        foreach ($rows as $row) {
            $events[] = trim($row->event_name);
        }

        $Settings_model = new Settings_model();
        return $Settings_model->save_setting("automation_settings", implode(",", $events));
    }
}
