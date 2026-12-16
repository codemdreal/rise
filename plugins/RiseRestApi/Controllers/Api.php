<?php

namespace RiseRestApi\Controllers;

use CodeIgniter\Controller;
use RiseRestApi\Libraries\ApiException;
use RiseRestApi\Libraries\CrmApi;
use RiseRestApi\Libraries\Store;

/**
 * REST API v1 under /api/v1 — bearer-token auth (no browser session),
 * JSON {data:...} / {error:{message}} responses, CORS enabled,
 * every request audited (never logging passwords or tokens).
 * There are no DELETE endpoints.
 */
class Api extends Controller {

    private $store;
    private $crm;

    public function __construct() {
        // Model ci_save() activity logging needs general/date_time helpers,
        // which App_Controller normally loads; this controller bypasses it.
        helper(array('general', 'date_time'));
        $this->store = new Store();
        $this->crm = new CrmApi();
    }

    // ---- plumbing ---------------------------------------------------------

    private function corsHeaders($response) {
        return $response
            ->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, OPTIONS')
            ->setHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type')
            ->setHeader('Access-Control-Max-Age', '86400');
    }

    public function cors() {
        return $this->corsHeaders($this->response->setStatusCode(204));
    }

    private function json($status, array $body) {
        return $this->corsHeaders($this->response->setStatusCode($status))
            ->setContentType('application/json')
            ->setBody(json_encode($body, JSON_UNESCAPED_SLASHES));
    }

    private function body() {
        $raw = $this->request->getBody();
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : array();
    }

    private function args() {
        return array_merge($this->request->getGet() ?: array(), $this->body());
    }

    private function path() {
        $uri = function_exists('uri_string') ? trim((string) uri_string(), '/') : '';
        return $uri !== '' ? $uri : trim($this->request->getUri()->getPath(), '/');
    }

    /**
     * Run one API operation with enabled-check, auth, audit and JSON errors.
     * $fn receives ($user, $perms, $auth) and returns [status, dataArray]
     * or [status, dataArray, metaArray] for paginated lists.
     */
    private function handle(callable $fn, $requireAuth = true) {
        $method = strtoupper($this->request->getMethod());
        $path = $this->path();
        $ip = $this->request->getIPAddress();
        $tokenId = null;
        $userId = null;
        try {
            $this->store->ensureInstalled();
            if (!$this->store->isEnabled()) {
                throw new ApiException(503, 'The REST API is disabled');
            }
            $user = null;
            $perms = array();
            $auth = null;
            if ($requireAuth) {
                $header = $this->request->getHeaderLine('Authorization');
                if (!$header) {
                    $header = $_SERVER['HTTP_AUTHORIZATION']
                        ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION']
                        ?? (getenv('HTTP_AUTHORIZATION') ?: ''));
                }
                $auth = $this->store->authenticate(Store::bearerToken($header));
                if (isset($auth['token'])) {
                    $tokenId = (int) $auth['token']->id;
                }
                if (isset($auth['user'])) {
                    $userId = (int) $auth['user']->id;
                }
                if (isset($auth['error'])) {
                    throw new ApiException(
                        !empty($auth['rate_limited']) ? 429 : 401, $auth['error']);
                }
                $user = $auth['user'];
                $perms = $auth['permissions'];
            }
            $result = $fn($user, $perms, $auth);
            $status = isset($result[0]) ? (int) $result[0] : 200;
            $body = array('data' => isset($result[1]) ? $result[1] : null);
            if (isset($result[2])) {
                $body['meta'] = $result[2];
            }
            if (isset($result['token_id'])) {
                $tokenId = $result['token_id'];
            }
            if (isset($result['user_id'])) {
                $userId = $result['user_id'];
            }
            $this->store->audit($tokenId, $userId, $method, $path, $status, null, $ip);
            return $this->json($status, $body);
        } catch (ApiException $e) {
            $this->store->audit($tokenId, $userId, $method, $path, $e->status, $e->getMessage(), $ip);
            return $this->json($e->status, array('error' => array('message' => $e->getMessage())));
        } catch (\Throwable $e) {
            log_message('error', '[RiseRestApi] {exception}', array('exception' => $e));
            // Audit keeps the real cause (admin-visible); response stays generic.
            $this->store->audit($tokenId, $userId, $method, $path, 500,
                get_class($e) . ': ' . $e->getMessage(), $ip);
            return $this->json(500, array('error' => array('message' => 'Internal server error')));
        }
    }

    private function paginated(array $result) {
        return array(200, $result['items'], array(
            'total' => $result['total'], 'limit' => $result['limit'],
            'offset' => $result['offset'],
        ));
    }

    // ---- auth ---------------------------------------------------------------

    public function login() {
        return $this->handle(function () {
            $ip = $this->request->getIPAddress();
            if (!$this->store->checkLoginRateLimit($ip)) {
                throw new ApiException(429, 'Too many login attempts; try again in a minute');
            }
            $args = $this->body();
            $result = $this->store->login(
                isset($args['email']) ? $args['email'] : '',
                isset($args['password']) ? $args['password'] : '',
                isset($args['device_name']) ? $args['device_name'] : '',
                $ip
            );
            if (isset($result['error'])) {
                throw new ApiException(401, $result['error']);
            }
            return array(200, array(
                'token' => $result['token'],
                'token_type' => 'Bearer',
                'expires_at' => $result['expires_at'],
                'user' => Store::cleanUser($result['user']),
            ), null, 'token_id' => $result['token_id'], 'user_id' => (int) $result['user']->id);
        }, false);
    }

    public function logout() {
        return $this->handle(function ($user, $perms, $auth) {
            $this->store->revokeToken((int) $auth['token']->id);
            return array(200, array('revoked' => true));
        });
    }

    public function me() {
        return $this->handle(function ($user) {
            return array(200, Store::cleanUser($user));
        });
    }

    // ---- resources ------------------------------------------------------------

    public function dashboard_stats() {
        return $this->handle(function ($user, $perms) {
            return array(200, $this->crm->dashboardStats($user, $perms));
        });
    }

    private function listEntity($entity) {
        return $this->handle(function ($user, $perms) use ($entity) {
            return $this->paginated($this->crm->listEntity($entity, $this->args(), $user, $perms));
        });
    }

    private function getEntity($entity, $id) {
        return $this->handle(function ($user, $perms) use ($entity, $id) {
            return array(200, $this->crm->getEntity($entity, $id, $user, $perms));
        });
    }

    private function createEntity($entity) {
        return $this->handle(function ($user, $perms) use ($entity) {
            return array(201, $this->crm->createEntity($entity, $this->body(), $user, $perms));
        });
    }

    private function updateEntity($entity, $id) {
        return $this->handle(function ($user, $perms) use ($entity, $id) {
            return array(200, $this->crm->updateEntity($entity, $id, $this->body(), $user, $perms));
        });
    }

    public function projects_list() { return $this->listEntity('projects'); }
    public function project_get($id) { return $this->getEntity('projects', $id); }
    public function project_create() { return $this->createEntity('projects'); }
    public function project_update($id) { return $this->updateEntity('projects', $id); }

    public function tasks_list() { return $this->listEntity('tasks'); }
    public function task_get($id) { return $this->getEntity('tasks', $id); }
    public function task_create() { return $this->createEntity('tasks'); }
    public function task_update($id) { return $this->updateEntity('tasks', $id); }

    public function task_status($id) {
        return $this->handle(function ($user, $perms) use ($id) {
            return array(200, $this->crm->updateTaskStatus($id, $this->body(), $user, $perms));
        });
    }

    public function task_statuses_list() {
        return $this->handle(function ($user, $perms) {
            return array(200, $this->crm->taskStatuses($user, $perms));
        });
    }

    public function clients_list() { return $this->listEntity('clients'); }
    public function client_get($id) { return $this->getEntity('clients', $id); }
    public function client_create() { return $this->createEntity('clients'); }
    public function client_update($id) { return $this->updateEntity('clients', $id); }

    public function leads_list() { return $this->listEntity('leads'); }
    public function lead_get($id) { return $this->getEntity('leads', $id); }
    public function lead_create() { return $this->createEntity('leads'); }
    public function lead_update($id) { return $this->updateEntity('leads', $id); }

    public function invoices_list() { return $this->listEntity('invoices'); }
    public function invoice_get($id) { return $this->getEntity('invoices', $id); }

    public function tickets_list() { return $this->listEntity('tickets'); }
    public function ticket_get($id) { return $this->getEntity('tickets', $id); }
    public function ticket_create() { return $this->createEntity('tickets'); }

    public function ticket_reply($id) {
        return $this->handle(function ($user, $perms) use ($id) {
            return array(201, $this->crm->replyTicket($id, $this->body(), $user, $perms));
        });
    }

    public function team_members_list() {
        return $this->handle(function ($user, $perms) {
            return $this->paginated($this->crm->teamMembers($this->args(), $user, $perms));
        });
    }

    public function notifications_list() {
        return $this->handle(function ($user, $perms) {
            return $this->paginated($this->crm->notifications($this->args(), $user, $perms));
        });
    }

    public function notification_read($id) {
        return $this->handle(function ($user, $perms) use ($id) {
            return array(200, $this->crm->markNotificationRead($id, $user, $perms));
        });
    }

    /** Unknown /api/v1 route: JSON 404 instead of the HTML error page. */
    public function not_found() {
        try {
            $this->store->ensureInstalled();
            $this->store->audit(null, null,
                strtoupper($this->request->getMethod()), $this->path(), 404,
                'Route not found', $this->request->getIPAddress());
        } catch (\Throwable $e) {
            // still return the JSON 404 below
        }
        return $this->json(404, array('error' => array('message' => 'Route not found')));
    }
}
