<?php

namespace App\Controllers;

use App\Libraries\Cron_job;

class Cron extends App_Controller {

    private $cron_job;

    function __construct() {
        parent::__construct();
        $this->cron_job = new Cron_job();
    }

    function index() {
        ini_set('max_execution_time', 300); //execute maximum 300 seconds 

        $last_cron_job_time = get_setting('last_cron_job_time');

        $minimum_cron_interval_seconds = get_setting('minimum_cron_interval_seconds');
        if (!$minimum_cron_interval_seconds) {
            $minimum_cron_interval_seconds = 300; //5 minutes
        }

        $current_time = strtotime(get_current_utc_time());

        //the saved time is the start of the last run: a server cron called at the same interval (like every minute)
        //comes exactly on time or a few seconds early, it shouldn't skip every second call (= emails piped every 2 minutes)
        $next_run_at = (int) $last_cron_job_time + $minimum_cron_interval_seconds - min(15, floor($minimum_cron_interval_seconds / 10));

        if ($last_cron_job_time == "" || $current_time >= $next_run_at) {
            //don't let two cron requests run at the same time (a slow run + the next server cron call),
            //otherwise recurring invoices/tasks could be created twice
            $lock = $this->_get_cron_lock();
            if (!$lock) {
                echo "Cron job is already running.";
                return;
            }

            $this->cron_job->run();
            app_hooks()->do_action("app_hook_after_cron_run");
            $this->Settings_model->save_setting("last_cron_job_time", $current_time);

            $this->_release_cron_lock($lock);
            echo "Cron job executed.";
        } else {
            $start = new \DateTime(date("Y-m-d H:i:s", $next_run_at));
            $end = new \DateTime();
            $diff = $end->diff($start);
            $format = "%i minutes, %s seconds.";

            if ($diff->i <= 0) {
                $format = "%s seconds.";
            }
            echo "Please try after " . $end->diff($start)->format($format);
        }
    }

    //file lock in the (tenant) writable folder, released automatically if the process dies
    private function _get_cron_lock() {
        $lock = @fopen(WRITEPATH . "cron_job.lock", "c");
        if (!$lock) {
            return true; //can't create the lock file, run without lock as before
        }

        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return false;
        }

        return $lock;
    }

    private function _release_cron_lock($lock) {
        if (is_resource($lock)) {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }
}

/* End of file Cron.php */
/* Location: ./app/controllers/Cron.php */