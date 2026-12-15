<?php

namespace App\Libraries;

/*
 * Runs the notification processor inside the current PHP process (no HTTP request to the app itself).
 * Used by log_notification() when App config $notification_processing_mode is "direct" or "after_response".
 *
 * after_response: notifications are queued and processed in a shutdown function, after the response
 * has been sent to the browser:
 * - PHP-FPM / FastCGI (nginx, Apache + FPM, most VPS/AWS, many shared hosts): fastcgi_finish_request()
 * - LiteSpeed / OpenLiteSpeed (common on shared hosting): litespeed_finish_request()
 * - others (Apache mod_php, CGI): the output is flushed, then the notifications are processed at the
 *   end of the same request. Works everywhere, the browser may wait like the "direct" mode.
 * The session is closed first, so other requests of the same user aren't blocked by the session lock.
 */

class Notification_dispatcher {

    private static $queue = array();
    private static $callbacks = array();
    private static $shutdown_registered = false;

    //process one notification now, in this process
    public static function process_now($data) {
        $notification_processor = new \App\Controllers\Notification_processor();
        $notification_processor->create_notification($data);
    }

    //queue the notification and process it after the response is sent
    public static function process_after_response($data) {
        if (is_cli()) {
            //cron or command line: there is no browser waiting
            self::process_now($data);
            return;
        }

        self::_register_shutdown();
        self::$queue[] = $data;
    }

    //run any other background work (like a pusher event) after the response is sent, with the same rules
    public static function run_after_response($callback) {
        if (is_cli()) {
            $callback();
            return;
        }

        self::_register_shutdown();
        self::$callbacks[] = $callback;
    }

    private static function _register_shutdown() {
        if (!self::$shutdown_registered) {
            self::$shutdown_registered = true;
            register_shutdown_function(array(self::class, "process_queue"));
        }
    }

    //shutdown function
    public static function process_queue() {
        $queue = self::$queue;
        $callbacks = self::$callbacks;
        self::$queue = array();
        self::$callbacks = array();

        if (!$queue && !$callbacks) {
            return;
        }

        ignore_user_abort(true); //keep running if the user closes the page
        self::_finish_response();

        foreach ($queue as $data) {
            try {
                self::process_now($data);
            } catch (\Throwable $e) {
                log_message('error', 'Notification processing error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            }
        }

        foreach ($callbacks as $callback) {
            try {
                $callback();
            } catch (\Throwable $e) {
                log_message('error', 'After response task error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            }
        }
    }

    private static function _finish_response() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        if (function_exists("fastcgi_finish_request")) {
            fastcgi_finish_request();
            return;
        }

        if (function_exists("litespeed_finish_request")) {
            litespeed_finish_request();
            return;
        }

        while (ob_get_level() > 0) {
            @ob_end_flush();
        }
        @flush();
    }
}
