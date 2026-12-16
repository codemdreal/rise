<?php

namespace RiseMcp\Controllers;

use CodeIgniter\Controller;
use RiseMcp\Libraries\CrmTools;
use RiseMcp\Libraries\OAuth;
use RiseMcp\Libraries\Server;
use RiseMcp\Libraries\Store;

/**
 * POST /mcp — stateless Streamable HTTP MCP endpoint.
 * Auth is a bearer token (OAuth access token or manual token; no session),
 * checked on every request. Unauthenticated requests get a 401 with
 * WWW-Authenticate pointing at OAuth discovery metadata.
 */
class Mcp extends Controller {

    public function index() {
        // Model ci_save() activity logging needs general/date_time helpers,
        // which App_Controller normally loads; this controller bypasses it.
        helper(array('general', 'date_time'));
        $store = new Store();
        $store->ensureInstalled();
        $base = rtrim(base_url(), '/');
        if (substr($base, -10) === '/index.php') {
            $base = substr($base, 0, -10);
        }
        $tools = new CrmTools();
        $server = new Server(
            function ($bearer) use ($store) {
                return $store->authenticate($bearer);
            },
            function () use ($tools) {
                return $tools->definitions();
            },
            function ($name, $args, $user) use ($tools) {
                return $tools->execute($name, $args, $user);
            },
            function ($tokenId, $userId, $tool, $args, $success, $error, $ip) use ($store) {
                $store->audit($tokenId, $userId, $tool, $args, $success, $error, $ip);
            },
            OAuth::wwwAuthenticate($base)
        );

        $authHeader = $this->request->getHeaderLine('Authorization');
        if (!$authHeader) {
            // Apache/proxies may pass Authorization via environment instead.
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? (getenv('HTTP_AUTHORIZATION') ?: ''));
        }
        $result = $server->handle(
            $this->request->getBody(),
            $authHeader,
            $this->request->getIPAddress()
        );

        $response = $this->response->setStatusCode($result['status']);
        if (!empty($result['headers'])) {
            foreach ($result['headers'] as $name => $value) {
                $response->setHeader($name, $value);
            }
        }
        if ($result['body'] !== null) {
            $response->setContentType('application/json')
                ->setBody(json_encode($result['body'], JSON_UNESCAPED_SLASHES));
        }
        return $response;
    }
}
