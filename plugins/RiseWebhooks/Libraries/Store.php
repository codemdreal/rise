<?php

namespace RiseWebhooks\Libraries;

/**
 * Storage for the Rise Webhooks plugin: incoming endpoints + receive log,
 * outgoing subscriptions + delivery log. App DB connection + table prefix.
 */
class Store {

    private $db;
    private $prefix;

    public function __construct($db = null) {
        $this->db = $db ?: db_connect('default');
        $this->prefix = $this->db->getPrefix();
    }

    public function incomingTable() { return $this->prefix . 'webhook_incoming'; }
    public function incomingLogTable() { return $this->prefix . 'webhook_incoming_log'; }
    public function outgoingTable() { return $this->prefix . 'webhook_outgoing'; }
    public function deliveriesTable() { return $this->prefix . 'webhook_deliveries'; }

    private $ensured = false;

    public function ensureInstalled() {
        if ($this->ensured) {
            return;
        }
        $this->ensured = true;
        if (!$this->db->tableExists($this->incomingTable())) {
            $this->install();
        }
    }

    public function install() {
        $i = $this->incomingTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$i` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(160) NOT NULL DEFAULT '',
            `token_hash` CHAR(64) NOT NULL,
            `action` VARCHAR(20) NOT NULL DEFAULT 'none',
            `mapping` TEXT NULL,
            `enabled` TINYINT NOT NULL DEFAULT 1,
            `receive_count` INT UNSIGNED NOT NULL DEFAULT 0,
            `last_received_at` DATETIME NULL,
            `created_by` INT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            UNIQUE KEY `token_hash` (`token_hash`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $il = $this->incomingLogTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$il` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `endpoint_id` INT UNSIGNED NULL,
            `payload` MEDIUMTEXT NULL,
            `result` VARCHAR(255) NOT NULL DEFAULT '',
            `created_id` INT UNSIGNED NULL,
            `ip` VARCHAR(64) NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`),
            KEY `endpoint_id` (`endpoint_id`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $o = $this->outgoingTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$o` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(160) NOT NULL DEFAULT '',
            `url` VARCHAR(1000) NOT NULL,
            `secret` VARCHAR(128) NOT NULL,
            `events` TEXT NOT NULL,
            `enabled` TINYINT NOT NULL DEFAULT 1,
            `created_by` INT UNSIGNED NULL,
            `created_at` DATETIME NOT NULL,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $d = $this->deliveriesTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$d` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `subscription_id` INT UNSIGNED NOT NULL,
            `event` VARCHAR(80) NOT NULL,
            `payload` MEDIUMTEXT NOT NULL,
            `status` VARCHAR(20) NOT NULL DEFAULT 'pending',
            `attempts` INT UNSIGNED NOT NULL DEFAULT 0,
            `next_retry_at` DATETIME NULL,
            `response_code` INT NULL,
            `response_body` TEXT NULL,
            `created_at` DATETIME NOT NULL,
            `delivered_at` DATETIME NULL,
            PRIMARY KEY (`id`),
            KEY `subscription_id` (`subscription_id`, `created_at`),
            KEY `retry` (`status`, `next_retry_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }

    public function uninstall() {
        foreach (array($this->deliveriesTable(), $this->outgoingTable(), $this->incomingLogTable(), $this->incomingTable()) as $t) {
            $this->db->query("DROP TABLE IF EXISTS `$t`");
        }
    }

    // ---- incoming -------------------------------------------------------

    /** Returns [id, plain token]. Plain token shown once, hash stored. */
    public function createIncoming($name, $action, $mappingJson, $userId) {
        $this->ensureInstalled();
        $token = 'whin_' . bin2hex(random_bytes(24));
        $this->db->table($this->incomingTable())->insert(array(
            'name' => $name,
            'token_hash' => hash('sha256', $token),
            'action' => $action,
            'mapping' => $mappingJson,
            'enabled' => 1,
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return array((int) $this->db->insertID(), $token);
    }

    public function findIncomingByToken($token) {
        $this->ensureInstalled();
        if (!is_string($token) || $token === '') {
            return null;
        }
        return $this->db->table($this->incomingTable())
            ->where('token_hash', hash('sha256', $token))->get(1)->getRow();
    }

    public function listIncoming() {
        $this->ensureInstalled();
        return $this->db->table($this->incomingTable())->orderBy('id', 'DESC')->get()->getResult();
    }

    public function setIncomingEnabled($id, $enabled) {
        $this->db->table($this->incomingTable())->where('id', (int) $id)
            ->update(array('enabled' => $enabled ? 1 : 0));
    }

    public function deleteIncoming($id) {
        $this->db->table($this->incomingTable())->where('id', (int) $id)->delete();
    }

    public function logIncoming($endpointId, $payload, $result, $createdId, $ip) {
        $this->db->table($this->incomingLogTable())->insert(array(
            'endpoint_id' => $endpointId ? (int) $endpointId : null,
            'payload' => is_string($payload) ? substr($payload, 0, 60000) : json_encode($payload),
            'result' => substr((string) $result, 0, 255),
            'created_id' => $createdId ? (int) $createdId : null,
            'ip' => $ip,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        if ($endpointId) {
            $this->db->query(
                "UPDATE `{$this->incomingTable()}` SET receive_count = receive_count + 1, last_received_at = ? WHERE id = ?",
                array(date('Y-m-d H:i:s'), (int) $endpointId)
            );
        }
    }

    public function recentIncomingLog($limit = 30) {
        $this->ensureInstalled();
        return $this->db->table($this->incomingLogTable())->orderBy('id', 'DESC')->get($limit)->getResult();
    }

    // ---- outgoing -------------------------------------------------------

    /** Returns [id, secret]. Secret is shown to admin (needed to verify). */
    public function createOutgoing($name, $url, array $events, $userId) {
        $this->ensureInstalled();
        $secret = 'whsec_' . bin2hex(random_bytes(24));
        $this->db->table($this->outgoingTable())->insert(array(
            'name' => $name,
            'url' => $url,
            'secret' => $secret,
            'events' => json_encode(array_values($events)),
            'enabled' => 1,
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return array((int) $this->db->insertID(), $secret);
    }

    public function listOutgoing() {
        $this->ensureInstalled();
        return $this->db->table($this->outgoingTable())->orderBy('id', 'DESC')->get()->getResult();
    }

    public function getOutgoing($id) {
        $this->ensureInstalled();
        return $this->db->table($this->outgoingTable())->where('id', (int) $id)->get(1)->getRow();
    }

    public function subscriptionsFor($event) {
        $this->ensureInstalled();
        $out = array();
        foreach ($this->db->table($this->outgoingTable())->where('enabled', 1)->get()->getResult() as $row) {
            $events = json_decode((string) $row->events, true);
            if (is_array($events) && (in_array($event, $events, true) || in_array('*', $events, true))) {
                $out[] = $row;
            }
        }
        return $out;
    }

    public function setOutgoingEnabled($id, $enabled) {
        $this->db->table($this->outgoingTable())->where('id', (int) $id)
            ->update(array('enabled' => $enabled ? 1 : 0));
    }

    public function deleteOutgoing($id) {
        $this->db->table($this->outgoingTable())->where('id', (int) $id)->delete();
        $this->db->table($this->deliveriesTable())->where('subscription_id', (int) $id)->delete();
    }

    // ---- deliveries -----------------------------------------------------

    public function createDelivery($subscriptionId, $event, $payloadJson) {
        $this->db->table($this->deliveriesTable())->insert(array(
            'subscription_id' => (int) $subscriptionId,
            'event' => $event,
            'payload' => $payloadJson,
            'status' => 'pending',
            'attempts' => 0,
            'created_at' => date('Y-m-d H:i:s'),
        ));
        return (int) $this->db->insertID();
    }

    public function updateDelivery($id, array $data) {
        $this->db->table($this->deliveriesTable())->where('id', (int) $id)->update($data);
    }

    public function dueRetries($limit = 20) {
        $this->ensureInstalled();
        return $this->db->table($this->deliveriesTable())
            ->where('status', 'retrying')
            ->where('next_retry_at <=', date('Y-m-d H:i:s'))
            ->orderBy('next_retry_at')->get($limit)->getResult();
    }

    public function recentDeliveries($limit = 30) {
        $this->ensureInstalled();
        return $this->db->table($this->deliveriesTable())->orderBy('id', 'DESC')->get($limit)->getResult();
    }
}
