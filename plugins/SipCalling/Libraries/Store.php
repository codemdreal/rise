<?php
namespace SipCalling\Libraries;

/**
 * Storage for the SIP Calling plugin.
 * Tables: sip_calling_settings, sip_call_logs, sip_calling_user_permissions.
 * The trunk password is stored AES-256-GCM encrypted; the key lives in
 * writable/sip_calling.key (0600), generated on first use, never in the DB.
 */
class Store {
    private $db; private $prefix; private $ensured = false;
    public function __construct($db = null) { $this->db = $db ?: db_connect('default'); $this->prefix = $this->db->getPrefix(); }
    public function settingsTable() { return $this->prefix . 'sip_calling_settings'; }
    public function logsTable() { return $this->prefix . 'sip_call_logs'; }
    public function userPermTable() { return $this->prefix . 'sip_calling_user_permissions'; }

    public function ensureInstalled() {
        if ($this->ensured) return; $this->ensured = true;
        if (!$this->db->tableExists($this->settingsTable())) $this->install();
    }
    public function install() {
        $s = $this->settingsTable(); $l = $this->logsTable(); $u = $this->userPermTable();
        $this->db->query("CREATE TABLE IF NOT EXISTS `$s` (`setting_key` VARCHAR(80) NOT NULL,`setting_value` TEXT NULL,PRIMARY KEY(`setting_key`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$l` (`id` INT UNSIGNED NOT NULL AUTO_INCREMENT,`user_id` INT UNSIGNED NOT NULL DEFAULT 0,`direction` VARCHAR(10) NOT NULL DEFAULT 'outbound',`number` VARCHAR(64) NOT NULL DEFAULT '',`contact_name` VARCHAR(190) NOT NULL DEFAULT '',`context_type` VARCHAR(30) NOT NULL DEFAULT '',`context_id` INT UNSIGNED NOT NULL DEFAULT 0,`status` VARCHAR(30) NOT NULL DEFAULT 'started',`duration_seconds` INT UNSIGNED NOT NULL DEFAULT 0,`note` TEXT NULL,`started_at` DATETIME NOT NULL,`ended_at` DATETIME NULL,PRIMARY KEY(`id`),KEY `user_id`(`user_id`),KEY `started_at`(`started_at`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $this->db->query("CREATE TABLE IF NOT EXISTS `$u` (`user_id` INT UNSIGNED NOT NULL,`permission` VARCHAR(10) NOT NULL DEFAULT 'inherit',PRIMARY KEY(`user_id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    }
    public function uninstall() {
        foreach (array($this->settingsTable(), $this->logsTable(), $this->userPermTable()) as $t)
            $this->db->query("DROP TABLE IF EXISTS `$t`");
    }

    public function get($k, $d = '') {
        $this->ensureInstalled();
        $r = $this->db->table($this->settingsTable())->where('setting_key', $k)->get()->getRow();
        return $r ? (string) $r->setting_value : $d;
    }
    public function set($k, $v) {
        $this->ensureInstalled();
        if ($this->db->table($this->settingsTable())->where('setting_key', $k)->countAllResults() > 0)
            $this->db->table($this->settingsTable())->where('setting_key', $k)->update(array('setting_value' => (string) $v));
        else
            $this->db->table($this->settingsTable())->insert(array('setting_key' => $k, 'setting_value' => (string) $v));
    }
    public function enabled() { return $this->get('enabled', '1') === '1'; }

    /* ---------- credential encryption ---------- */
    private function key() {
        $dir = defined('WRITEPATH') ? WRITEPATH : sys_get_temp_dir() . '/';
        $file = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . 'sip_calling.key';
        if (is_file($file)) {
            $k = base64_decode(trim((string) file_get_contents($file)), true);
            if ($k !== false && strlen($k) === 32) return $k;
        }
        $k = random_bytes(32);
        if (@file_put_contents($file, base64_encode($k), LOCK_EX) !== false) @chmod($file, 0600);
        return $k;
    }
    public function encrypt($plain) {
        if ($plain === '' || $plain === null) return '';
        $iv = random_bytes(12); $tag = '';
        $ct = openssl_encrypt((string) $plain, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag);
        return 'gcm1:' . base64_encode($iv . $tag . $ct);
    }
    public function decrypt($stored) {
        if (!$stored || strpos($stored, 'gcm1:') !== 0) return '';
        $raw = base64_decode(substr($stored, 5), true);
        if ($raw === false || strlen($raw) < 29) return '';
        $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
        return $pt === false ? '' : $pt;
    }

    /* ---------- trunk config ---------- */
    /**
     * Prefilled Callix trunk defaults (from the provider SIP details), so the
     * admin only has to enter the password. A saved non-empty value always
     * wins over these defaults.
     */
    public static function defaults() {
        return array(
            'name' => 'Callix',
            'host' => '123.0.31.250',
            'port' => 5060,
            'username' => '09644661205',
            'caller_id' => '09644661205',
            'transport' => 'udp',
            'codecs' => 'G.711a,G.711u,G.729',
            'dtmf' => 'RFC2833',
            'channels' => 3,
            'registration' => true,
            'domain' => '123.0.31.250',
            'websocket_url' => 'wss://sip.189-31-43-169.sslip.io/ws',
            'gateway_extension' => '1001',
            'gateway_domain' => 'sip.189-31-43-169.sslip.io',
            'stun' => 'stun:stun.l.google.com:19302',
        );
    }
    private function pref($key, $default) {
        $v = $this->get($key, '');
        return $v !== '' ? $v : (string) $default;
    }
    public function trunk($withPassword = false) {
        $d = self::defaults();
        $reg = $this->get('trunk_registration', '');
        $t = array(
            'name' => $this->pref('trunk_name', $d['name']),
            'host' => $this->pref('trunk_host', $d['host']),
            'port' => (int) $this->pref('trunk_port', $d['port']),
            'username' => $this->pref('trunk_username', $d['username']),
            'caller_id' => $this->pref('trunk_caller_id', $d['caller_id']),
            'transport' => $this->pref('trunk_transport', $d['transport']),
            'codecs' => $this->pref('trunk_codecs', $d['codecs']),
            'dtmf' => $this->pref('trunk_dtmf', $d['dtmf']),
            'channels' => (int) $this->pref('trunk_channels', $d['channels']),
            'registration' => $reg === '' ? $d['registration'] : $reg === '1',
            'domain' => $this->pref('trunk_domain', $d['domain']),
            'websocket_url' => $this->pref('trunk_websocket_url', $d['websocket_url']),
            'gateway_extension' => $d['gateway_extension'],
            'gateway_domain' => $d['gateway_domain'],
            'stun' => $this->pref('trunk_stun', $d['stun']),
            'has_password' => $this->get('trunk_password_enc', '') !== '',
        );
        if ($withPassword) $t['password'] = $this->decrypt($this->get('trunk_password_enc', ''));
        if (!$t['domain']) $t['domain'] = $t['host'];
        return $t;
    }
    public function saveTrunk($in) {
        $map = array('name' => 'trunk_name', 'host' => 'trunk_host', 'username' => 'trunk_username',
            'caller_id' => 'trunk_caller_id', 'codecs' => 'trunk_codecs', 'domain' => 'trunk_domain',
            'websocket_url' => 'trunk_websocket_url', 'stun' => 'trunk_stun');
        foreach ($map as $k => $sk) if (array_key_exists($k, $in)) $this->set($sk, trim((string) $in[$k]));
        if (isset($in['port'])) $this->set('trunk_port', (string) max(1, min(65535, (int) $in['port'])));
        if (isset($in['transport'])) $this->set('trunk_transport', in_array($in['transport'], array('udp', 'tcp', 'tls'), true) ? $in['transport'] : 'udp');
        if (isset($in['dtmf'])) $this->set('trunk_dtmf', in_array($in['dtmf'], array('RFC2833', 'SIP INFO', 'In-band'), true) ? $in['dtmf'] : 'RFC2833');
        if (isset($in['channels'])) $this->set('trunk_channels', (string) max(1, min(100, (int) $in['channels'])));
        if (array_key_exists('registration', $in)) $this->set('trunk_registration', $in['registration'] ? '1' : '0');
        if (!empty($in['password'])) $this->set('trunk_password_enc', $this->encrypt((string) $in['password']));
    }

    /* ---------- permissions ---------- */
    /** Pure decision logic (unit-tested): admin always; per-user deny wins; per-user allow wins; else role flag. */
    public static function decide($isAdmin, $roleCanCall, $userPerm) {
        if ($isAdmin) return true;
        if ($userPerm === 'deny') return false;
        if ($userPerm === 'allow') return true;
        return (bool) $roleCanCall;
    }
    public function userPermission($uid) {
        $this->ensureInstalled();
        $r = $this->db->table($this->userPermTable())->where('user_id', (int) $uid)->get()->getRow();
        return $r ? (string) $r->permission : 'inherit';
    }
    public function setUserPermission($uid, $perm) {
        $this->ensureInstalled();
        $perm = in_array($perm, array('allow', 'deny', 'inherit'), true) ? $perm : 'inherit';
        if ($this->db->table($this->userPermTable())->where('user_id', (int) $uid)->countAllResults() > 0)
            $this->db->table($this->userPermTable())->where('user_id', (int) $uid)->update(array('permission' => $perm));
        else
            $this->db->table($this->userPermTable())->insert(array('user_id' => (int) $uid, 'permission' => $perm));
    }
    /** $access = Users_model->get_access_info() row (is_admin, permissions serialized). */
    public function canCall($uid, $access) {
        if (!$uid || !$access) return false;
        $perms = array();
        if (!empty($access->permissions)) {
            if (is_array($access->permissions)) $perms = $access->permissions;
            else { $p = @unserialize($access->permissions); if (is_array($p)) $perms = $p; }
        }
        $roleCan = !empty($perms['can_use_calling']);
        return self::decide(!empty($access->is_admin), $roleCan, $this->userPermission($uid));
    }
    public function staffUsers() {
        $this->ensureInstalled();
        $users = $this->db->prefixTable('users');
        $roles = $this->db->prefixTable('roles');
        $sql = "SELECT $users.id,$users.first_name,$users.last_name,$users.email,$users.is_admin,$roles.title AS role_title "
             . "FROM $users LEFT JOIN $roles ON $roles.id=$users.role_id "
             . "WHERE $users.deleted=0 AND $users.user_type='staff' AND $users.status='active' ORDER BY $users.first_name,$users.last_name";
        return $this->db->query($sql)->getResult();
    }

    /* ---------- call log ---------- */
    public static function cleanNumber($n) {
        $n = trim((string) $n);
        $plus = (isset($n[0]) && $n[0] === '+') ? '+' : '';
        return $plus . preg_replace('/[^0-9]/', '', $n);
    }
    public function logStart($uid, $direction, $number, $name, $ctxType, $ctxId) {
        $this->ensureInstalled();
        $this->db->table($this->logsTable())->insert(array(
            'user_id' => (int) $uid,
            'direction' => $direction === 'inbound' ? 'inbound' : 'outbound',
            'number' => substr(self::cleanNumber($number), 0, 64),
            'contact_name' => substr((string) $name, 0, 190),
            'context_type' => substr((string) $ctxType, 0, 30),
            'context_id' => (int) $ctxId,
            'status' => 'started', 'started_at' => date('Y-m-d H:i:s'),
        ));
        return (int) $this->db->insertID();
    }
    public function logEnd($uid, $id, $status, $duration, $note = null) {
        $this->ensureInstalled();
        $allowed = array('answered', 'no_answer', 'busy', 'rejected', 'failed', 'cancelled', 'missed');
        $data = array(
            'status' => in_array($status, $allowed, true) ? $status : 'answered',
            'duration_seconds' => max(0, (int) $duration),
            'ended_at' => date('Y-m-d H:i:s'),
        );
        if ($note !== null) $data['note'] = substr((string) $note, 0, 2000);
        return $this->db->table($this->logsTable())->where('id', (int) $id)->where('user_id', (int) $uid)->update($data);
    }
    public function logNote($uid, $id, $note, $isAdmin = false) {
        $this->ensureInstalled();
        $b = $this->db->table($this->logsTable())->where('id', (int) $id);
        if (!$isAdmin) $b->where('user_id', (int) $uid);
        return $b->update(array('note' => substr((string) $note, 0, 2000)));
    }
    public function logs($uid, $isAdmin, $limit = 100) {
        $this->ensureInstalled();
        $users = $this->db->prefixTable('users');
        $b = $this->db->table($this->logsTable() . ' AS l')
            ->select("l.*, CONCAT($users.first_name,' ',$users.last_name) AS agent_name")
            ->join($users, "$users.id=l.user_id", 'left')
            ->orderBy('l.id', 'DESC')->limit((int) $limit);
        if (!$isAdmin) $b->where('l.user_id', (int) $uid);
        return $b->get()->getResult();
    }
    public function logsForContext($ctxType, $ctxId, $limit = 20) {
        $this->ensureInstalled();
        return $this->db->table($this->logsTable())->where('context_type', (string) $ctxType)
            ->where('context_id', (int) $ctxId)->orderBy('id', 'DESC')->limit((int) $limit)->get()->getResult();
    }
}
