<?php

namespace App\Libraries;

/*
 * Limits repeated requests of public forms (sign in, password reset, sign up, visitor checkout...)
 * by a key (ex: the IP address or the email). Counters live in the app cache (fixed time window).
 *
 * Request_limiter::is_blocked("signin", "ip", $ip, 30)  //true after 30 hits in the window
 * Request_limiter::hit("signin", "ip", $ip)             //count one hit (ex: a failed sign in)
 * Request_limiter::reset("signin", "email", $email)     //clear the counter (ex: after a successful sign in)
 *
 * On by default. To turn it off, add this line to app/Config/App.php (it isn't there by default):
 * public $disable_request_limiter = true;
 */

class Request_limiter {

    const DEFAULT_WINDOW = 900; //15 minutes

    //install level config only (app/Config/App.php), a settings table value can't turn it off
    public static function is_enabled() {
        $app_config = config('App');
        return !(isset($app_config->disable_request_limiter) && $app_config->disable_request_limiter);
    }

    private static function _get_cache_key($action, $key_type, $key) {
        //only hex in the cache key (file cache names can't have reserved characters)
        return "request_limiter_" . sha1($action . "|" . $key_type . "|" . strtolower(trim((string) $key)));
    }

    private static function _get_counter($cache_key) {
        $counter = cache()->get($cache_key);
        if (is_array($counter) && isset($counter["count"], $counter["expires_at"]) && $counter["expires_at"] > time()) {
            return $counter;
        }

        return null;
    }

    public static function is_blocked($action, $key_type, $key, $max_hits) {
        if (!$key || !self::is_enabled()) {
            return false;
        }

        $counter = self::_get_counter(self::_get_cache_key($action, $key_type, $key));
        return $counter && $counter["count"] >= $max_hits;
    }

    public static function hit($action, $key_type, $key, $window = self::DEFAULT_WINDOW) {
        if (!$key || !self::is_enabled()) {
            return 0;
        }

        $cache_key = self::_get_cache_key($action, $key_type, $key);
        $counter = self::_get_counter($cache_key);
        if (!$counter) {
            $counter = array("count" => 0, "expires_at" => time() + $window);
        }

        $counter["count"]++;
        cache()->save($cache_key, $counter, max(1, $counter["expires_at"] - time()));

        return $counter["count"];
    }

    public static function reset($action, $key_type, $key) {
        if ($key) {
            cache()->delete(self::_get_cache_key($action, $key_type, $key));
        }
    }

    //count a hit and tell if the limit is passed (for actions limited on every request, ex: sending a reset email)
    public static function hit_and_check($action, $key_type, $key, $max_hits, $window = self::DEFAULT_WINDOW) {
        if (self::is_blocked($action, $key_type, $key, $max_hits)) {
            return false;
        }

        self::hit($action, $key_type, $key, $window);
        return true;
    }

    public static function get_ip_address() {
        return \Config\Services::request()->getIPAddress();
    }

    public static function get_blocked_message() {
        return app_lang("too_many_attempts");
    }
}
