<?php

namespace App\Libraries;

/*
 * Keeps an email importer (general IMAP, Outlook, Gmail, plugin protocols) going when one email fails:
 * - counts the import attempts of each email in a setting (saved before processing, so a PHP fatal/time limit is counted too)
 * - after MAX_ATTEMPTS the email is given up: the importer creates a notice ticket (Ticket::create_import_failed_ticket) and marks the email as read
 * - refresh_db_connection() reopens the shared db connection, the MySQL idle timeout can close it while big emails are downloaded
 *
 * Usage: $tracker = new Email_import_tracker("general_imap");
 *        foreach (...) { if ($tracker->is_given_up($id)) {notice ticket; mark read; $tracker->done($id); continue;}
 *                         $tracker->start($id); try { import; $tracker->done($id); } catch (\Throwable $e) { $tracker->failed($id, $e); } }
 *        $tracker->keep_only($ids_still_unread); //optional, drops emails that were read meanwhile
 */
class Email_import_tracker {

    const MAX_ATTEMPTS = 3;
    const MAX_TRACKED_EMAILS = 200;

    private $Settings_model;
    private $setting_name;
    private $attempts = array();

    public function __construct($source = "general_imap") {
        $source = preg_replace('/[^a-z0-9_]/', '', strtolower((string) $source));
        $this->setting_name = "email_import_failed_attempts_" . ($source ? $source : "general_imap");
        $this->Settings_model = model("App\Models\Settings_model");

        //read from the db, get_setting() caches the settings from the start of the request
        $attempts = json_decode((string) $this->Settings_model->get_setting($this->setting_name), true);
        $this->attempts = is_array($attempts) ? $attempts : array();
    }

    private function _key($email_id) {
        return mb_substr(trim((string) $email_id), 0, 255);
    }

    private function _save() {
        if (count($this->attempts) > self::MAX_TRACKED_EMAILS) {
            $this->attempts = array_slice($this->attempts, -self::MAX_TRACKED_EMAILS, null, true);
        }

        try {
            $this->Settings_model->save_setting($this->setting_name, $this->attempts ? json_encode($this->attempts) : "");
        } catch (\Throwable $exc) {
            log_message('error', "Email import: could not save the import attempts: " . $exc->getMessage());
        }
    }

    function get_attempts($email_id) {
        return (int) get_array_value($this->attempts, $this->_key($email_id));
    }

    //the email failed (or stopped PHP) MAX_ATTEMPTS times, don't import it again
    function is_given_up($email_id) {
        return $this->get_attempts($email_id) >= self::MAX_ATTEMPTS;
    }

    //call before importing an email, it's saved now in case PHP stops while importing
    function start($email_id) {
        $key = $this->_key($email_id);
        $this->attempts[$key] = $this->get_attempts($email_id) + 1;
        $this->_save();
        return $this->attempts[$key];
    }

    //imported or given up, nothing to retry
    function done($email_id) {
        $key = $this->_key($email_id);
        if (array_key_exists($key, $this->attempts)) {
            unset($this->attempts[$key]);
            $this->_save();
        }
    }

    function failed($email_id, $exc = null, $source_title = "Email import") {
        log_message('error', $source_title . ": could not import the email " . $this->_key($email_id) . " (attempt " . $this->get_attempts($email_id) . " of " . self::MAX_ATTEMPTS . "): " . ($exc ? $exc : ""));
        self::refresh_db_connection();
    }

    function has_pending($email_id) {
        return array_key_exists($this->_key($email_id), $this->attempts);
    }

    function get_pending_ids() {
        return array_keys($this->attempts);
    }

    //forget the emails which aren't waiting anymore (read manually or deleted from the mailbox)
    function keep_only($email_ids = array()) {
        $keys = array_flip(array_map(array($this, "_key"), is_array($email_ids) ? $email_ids : array()));
        $attempts = array_intersect_key($this->attempts, $keys);
        if (count($attempts) !== count($this->attempts)) {
            $this->attempts = $attempts;
            $this->_save();
        }
    }

    /*
     * Reopen the shared db connection when the MySQL idle timeout closed it.
     * A live connection is kept: the db session handler holds a GET_LOCK on it, closing it breaks the session's lock release.
     * Checked on the driver directly: reconnect()'s ping logs a "MySQL server has gone away" error each time it finds a dead connection.
     * The sql_mode of Crud_model is set once per connection, it's lost on reconnect.
     */
    static function refresh_db_connection() {
        try {
            $db = db_connect('default');
            if ($db->transDepth > 0) {
                return; //never drop an open transaction
            }

            $conn = $db->connID;
            if (!($conn instanceof \mysqli)) {
                $db->reconnect(); //other drivers
                return;
            }

            try {
                if (@$conn->query("SELECT 1") !== false) {
                    return; //alive
                }
            } catch (\Throwable $exc) {
                //dead: mysqli_sql_exception "MySQL server has gone away"
            }

            $db->close();
            $db->initialize();
            $db->query("SET sql_mode = ''");
        } catch (\Throwable $exc) {
            log_message('error', "Email import: could not reconnect to the database: " . $exc->getMessage());
        }
    }
}
