<?php
namespace SipCalling\Controllers;
use App\Controllers\Security_Controller;
use SipCalling\Libraries\Store;

class Sip_calling_settings extends Security_Controller {
    private $store;
    public function __construct() {
        parent::__construct();
        if (!$this->login_user->is_admin) app_redirect('forbidden');
        $this->store = new Store(); $this->store->ensureInstalled();
    }
    public function index() {
        $users = $this->store->staffUsers();
        foreach ($users as $u) $u->sip_permission = $this->store->userPermission($u->id);
        return $this->template->rander('SipCalling\Views\settings', array(
            'enabled' => $this->store->enabled(),
            'trunk' => $this->store->trunk(false),
            'users' => $users,
            'message' => session()->getFlashdata('sip_message'),
            'login_user' => $this->login_user,
        ));
    }
    public function save() {
        $this->store->set('enabled', $this->request->getPost('enabled') ? '1' : '0');
        $this->store->saveTrunk(array(
            'name' => $this->request->getPost('trunk_name'),
            'host' => $this->request->getPost('trunk_host'),
            'port' => $this->request->getPost('trunk_port'),
            'username' => $this->request->getPost('trunk_username'),
            'password' => $this->request->getPost('trunk_password'),
            'caller_id' => $this->request->getPost('trunk_caller_id'),
            'transport' => $this->request->getPost('trunk_transport'),
            'codecs' => $this->request->getPost('trunk_codecs'),
            'dtmf' => $this->request->getPost('trunk_dtmf'),
            'channels' => $this->request->getPost('trunk_channels'),
            'registration' => $this->request->getPost('trunk_registration') === '1',
            'domain' => $this->request->getPost('trunk_domain'),
            'websocket_url' => $this->request->getPost('trunk_websocket_url'),
            'stun' => $this->request->getPost('trunk_stun'),
        ));
        $perms = $this->request->getPost('user_permission');
        if (is_array($perms)) foreach ($perms as $uid => $perm) $this->store->setUserPermission((int) $uid, (string) $perm);
        session()->setFlashdata('sip_message', 'SIP calling settings saved.');
        return redirect()->to(get_uri('sip_calling_settings'));
    }

    /** Server-side reachability test: DNS + TCP/TLS connect or UDP SIP OPTIONS. */
    public function test() {
        $t = $this->store->trunk(false);
        $host = $t['host']; $port = $t['port'] ?: 5060; $transport = $t['transport'];
        $results = array();
        if (!$host) return $this->response->setJSON(array('success' => false, 'message' => 'Set the trunk host first, then save and test.'));
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        $results[] = ($ip && $ip !== $host || filter_var($host, FILTER_VALIDATE_IP))
            ? "DNS OK: $host -> $ip" : "DNS failed for $host";
        if ($transport === 'udp') {
            $results[] = $this->udpOptions($host, $port);
        } else {
            $remote = ($transport === 'tls' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
            $ctx = stream_context_create(array('ssl' => array('verify_peer' => false, 'verify_peer_name' => false, 'SNI_enabled' => true, 'peer_name' => $host)));
            $start = microtime(true); $errno = 0; $errstr = '';
            $fp = @stream_socket_client($remote, $errno, $errstr, 6, STREAM_CLIENT_CONNECT, $ctx);
            if ($fp) { $results[] = strtoupper($transport) . " connect OK to $host:$port (" . round((microtime(true) - $start) * 1000) . " ms)"; fclose($fp); }
            else $results[] = strtoupper($transport) . " connect failed to $host:$port - $errstr ($errno)";
        }
        if ($t['websocket_url']) {
            $results[] = preg_match('#^wss?://#i', $t['websocket_url'])
                ? 'WebSocket URL set for the browser softphone: ' . $t['websocket_url'] . ' (use "Test browser registration" below to verify sign-in).'
                : 'WebSocket URL should start with wss://';
        } else {
            $results[] = 'No WebSocket (WSS) URL set: the browser softphone cannot register on plain ' . strtoupper($transport) . '. Ask the provider for a WebRTC/WSS endpoint, or put Asterisk/FreePBX in front of the trunk.';
        }
        return $this->response->setJSON(array('success' => true, 'message' => implode("\n", $results)));
    }

    private function udpOptions($host, $port) {
        $fp = @stream_socket_client("udp://$host:$port", $errno, $errstr, 5);
        if (!$fp) return "UDP socket failed: $errstr ($errno)";
        stream_set_timeout($fp, 4);
        $branch = 'z9hG4bK' . bin2hex(random_bytes(6));
        $callId = bin2hex(random_bytes(8)) . '@crm';
        $msg = "OPTIONS sip:$host:$port SIP/2.0\r\nVia: SIP/2.0/UDP crm.invalid;branch=$branch;rport\r\n"
             . "Max-Forwards: 70\r\nFrom: <sip:crm@crm.invalid>;tag=" . bin2hex(random_bytes(4)) . "\r\n"
             . "To: <sip:$host>\r\nCall-ID: $callId\r\nCSeq: 1 OPTIONS\r\nContact: <sip:crm@crm.invalid>\r\n"
             . "Content-Length: 0\r\n\r\n";
        $start = microtime(true);
        fwrite($fp, $msg);
        $resp = fread($fp, 4096);
        fclose($fp);
        if ($resp) {
            $line = strtok($resp, "\r\n");
            return "UDP SIP OPTIONS answered by $host:$port (" . round((microtime(true) - $start) * 1000) . " ms): $line";
        }
        return "UDP: no SIP OPTIONS reply from $host:$port within 4s (host may block unknown IPs, require registration first, or UDP is filtered).";
    }
}
