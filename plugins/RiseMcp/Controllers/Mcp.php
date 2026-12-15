<?php

namespace RiseMcp\Controllers;

use CodeIgniter\Controller;
use RiseMcp\Libraries\CrmTools;
use RiseMcp\Libraries\Server;
use RiseMcp\Libraries\Store;

/**
 * POST /mcp — stateless Streamable HTTP MCP endpoint.
 * Auth is a bearer token only (no session), checked on every request.
 */
class Mcp extends Controller {

    public function index() {
        $store = new Store();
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
            }
        );

        $result = $server->handle(
            $this->request->getBody(),
            $this->request->getHeaderLine('Authorization'),
            $this->request->getIPAddress()
        );

        $response = $this->response->setStatusCode($result['status']);
        if ($result['body'] !== null) {
            $response->setContentType('application/json')
                ->setBody(json_encode($result['body'], JSON_UNESCAPED_SLASHES));
        }
        return $response;
    }
}
