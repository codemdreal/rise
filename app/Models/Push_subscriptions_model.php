<?php

namespace App\Models;

//browser push subscriptions for Web Push (Libraries/Web_push.php); one row per browser, bound to the last signed in user
class Push_subscriptions_model extends Crud_model {

    protected $table = null;

    const MAX_PER_USER = 10;

    function __construct() {
        $this->table = 'push_subscriptions';
        parent::__construct($this->table);
    }

    static function get_endpoint_hash($endpoint) {
        return hash("sha256", (string) $endpoint);
    }

    function save_subscription($user_id, $endpoint, $p256dh, $auth, $user_agent = "") {
        $table = 'push_subscriptions'; //builder adds the prefix
        $user_id = (int) $user_id;
        $now = get_current_utc_time();

        $data = array(
            "user_id" => $user_id,
            "endpoint" => $endpoint,
            "endpoint_hash" => self::get_endpoint_hash($endpoint),
            "p256dh" => $p256dh,
            "auth" => $auth,
            "user_agent" => mb_substr((string) $user_agent, 0, 255),
            "updated_at" => $now
        );

        $builder = $this->db->table($table);
        $existing = $builder->where("endpoint_hash", $data["endpoint_hash"])->get()->getRow();
        if ($existing) {
            //the same browser: another user may have signed in
            $this->db->table($table)->where("id", $existing->id)->update($data);
        } else {
            $data["created_at"] = $now;
            $this->db->table($table)->insert($data);
        }

        //keep a few browsers per user
        $ids = $this->db->table($table)->select("id")->where("user_id", $user_id)->orderBy("updated_at", "DESC")->get()->getResult();
        if (count($ids) > self::MAX_PER_USER) {
            $old_ids = array();
            foreach (array_slice($ids, self::MAX_PER_USER) as $row) {
                $old_ids[] = (int) $row->id;
            }
            $this->db->table($table)->whereIn("id", $old_ids)->delete();
        }

        return true;
    }

    function delete_subscription($endpoint, $user_id = 0) {
        $builder = $this->db->table('push_subscriptions')->where("endpoint_hash", self::get_endpoint_hash($endpoint));
        if ($user_id) {
            $builder->where("user_id", (int) $user_id);
        }
        return $builder->delete();
    }

    function delete_subscription_by_id($id) {
        return $this->db->table('push_subscriptions')->where("id", (int) $id)->delete();
    }

    function delete_user_subscriptions($user_id) {
        return $this->db->table('push_subscriptions')->where("user_id", (int) $user_id)->delete();
    }

    function get_user_subscriptions($user_ids) {
        $user_ids = array_values(array_filter(array_map("intval", is_array($user_ids) ? $user_ids : explode(",", (string) $user_ids))));
        if (!$user_ids) {
            return array();
        }

        return $this->db->table('push_subscriptions')->whereIn("user_id", $user_ids)->get()->getResult();
    }

    //all keys were replaced: old subscriptions can't be used anymore
    function delete_all() {
        return $this->db->table('push_subscriptions')->emptyTable();
    }
}
