<?php

namespace RiseMcp\Libraries;

/**
 * Stateless Streamable-HTTP MCP server (JSON-RPC 2.0).
 *
 * Deliberately framework-free: authentication, tool definitions and tool
 * execution are injected callables, so the dispatch logic can be unit
 * tested with stubs (see tests/run_tests.php).
 *
 * $authenticator: fn(?string $bearer): array  ['token'=>..,'user'=>..] | ['error'=>..]
 * $toolDefinitions: fn(): array of ['name','description','inputSchema','write'=>bool]
 * $toolExecutor: fn(string $name, array $args, $user): mixed (throws on error)
 * $auditor: fn($tokenId,$userId,$tool,$args,$success,$error,$ip): void
 */
class Server {

    const PROTOCOL_VERSIONS = array('2025-06-18', '2025-03-26', '2024-11-05');

    private $authenticator;
    private $toolDefinitions;
    private $toolExecutor;
    private $auditor;
    private $wwwAuthenticate;

    public function __construct(callable $authenticator, callable $toolDefinitions, callable $toolExecutor, callable $auditor = null, $wwwAuthenticate = null) {
        $this->authenticator = $authenticator;
        $this->toolDefinitions = $toolDefinitions;
        $this->toolExecutor = $toolExecutor;
        $this->auditor = $auditor ?: function () {};
        $this->wwwAuthenticate = $wwwAuthenticate;
    }

    /**
     * @return array{status:int, body:?array}
     */
    public function handle($rawBody, $authorizationHeader, $ip = null) {
        $auth = call_user_func($this->authenticator, self::bearerToken($authorizationHeader));
        if (!empty($auth['error'])) {
            $status = !empty($auth['rate_limited']) ? 429 : 401;
            $result = array('status' => $status, 'body' => $this->error(null, -32001, $auth['error']));
            if ($status === 401 && $this->wwwAuthenticate) {
                // MCP-spec OAuth discovery: point clients at the
                // protected-resource metadata document.
                $result['headers'] = array('WWW-Authenticate' => $this->wwwAuthenticate);
            }
            return $result;
        }
        $token = $auth['token'];
        $user = $auth['user'];

        $request = json_decode((string) $rawBody, true);
        if (!is_array($request) || !isset($request['method'])) {
            return array('status' => 400, 'body' => $this->error(null, -32700, 'Parse error: expected a JSON-RPC request'));
        }
        $id = array_key_exists('id', $request) ? $request['id'] : null;
        $method = (string) $request['method'];
        $params = isset($request['params']) && is_array($request['params']) ? $request['params'] : array();

        // Notifications get no JSON-RPC response.
        if ($id === null && strpos($method, 'notifications/') === 0) {
            return array('status' => 202, 'body' => null);
        }

        switch ($method) {
            case 'initialize':
                $requested = isset($params['protocolVersion']) ? (string) $params['protocolVersion'] : '';
                $version = in_array($requested, self::PROTOCOL_VERSIONS, true)
                    ? $requested : self::PROTOCOL_VERSIONS[0];
                return $this->ok($id, array(
                    'protocolVersion' => $version,
                    'capabilities' => array('tools' => array('listChanged' => false)),
                    'serverInfo' => array('name' => 'rise-mcp', 'version' => '1.1.0'),
                    'instructions' => 'Rise CRM MCP server. Access is limited to administrators; '
                        . 'read tokens can only call read tools. For debugging, error_logs_list and '
                        . 'error_log_read expose the RISE error logs (secrets redacted). '
                        . 'List tools to see what is available.',
                ));

            case 'ping':
                return $this->ok($id, new \stdClass());

            case 'tools/list':
                $tools = array();
                foreach (call_user_func($this->toolDefinitions) as $tool) {
                    // Hide write tools from read-only tokens.
                    if (!empty($tool['write']) && $token->scope !== 'read_write') {
                        continue;
                    }
                    $tools[] = array(
                        'name' => $tool['name'],
                        'description' => $tool['description'],
                        'inputSchema' => $tool['inputSchema'],
                    );
                }
                return $this->ok($id, array('tools' => $tools));

            case 'tools/call':
                return $this->callTool($id, $params, $token, $user, $ip);

            default:
                return array('status' => 200, 'body' => $this->error($id, -32601, 'Method not found: ' . $method));
        }
    }

    private function callTool($id, $params, $token, $user, $ip) {
        $name = isset($params['name']) ? (string) $params['name'] : '';
        $args = isset($params['arguments']) && is_array($params['arguments']) ? $params['arguments'] : array();

        $definition = null;
        foreach (call_user_func($this->toolDefinitions) as $tool) {
            if ($tool['name'] === $name) {
                $definition = $tool;
                break;
            }
        }
        if (!$definition) {
            call_user_func($this->auditor, $token->id, $user->id, $name, $args, false, 'Unknown tool', $ip);
            return array('status' => 200, 'body' => $this->error($id, -32602, 'Unknown tool: ' . $name));
        }
        if (!empty($definition['write']) && $token->scope !== 'read_write') {
            call_user_func($this->auditor, $token->id, $user->id, $name, $args, false, 'Read-only token', $ip);
            return $this->ok($id, $this->toolError('This token is read-only; "' . $name . '" requires a read_write token.'));
        }

        try {
            $result = call_user_func($this->toolExecutor, $name, $args, $user);
            call_user_func($this->auditor, $token->id, $user->id, $name, $args, true, null, $ip);
            $text = is_string($result) ? $result : json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            return $this->ok($id, array(
                'content' => array(array('type' => 'text', 'text' => $text === false ? 'null' : $text)),
                'isError' => false,
            ));
        } catch (\Throwable $e) {
            call_user_func($this->auditor, $token->id, $user->id, $name, $args, false, $e->getMessage(), $ip);
            return $this->ok($id, $this->toolError($e->getMessage()));
        }
    }

    private function toolError($message) {
        return array(
            'content' => array(array('type' => 'text', 'text' => 'Error: ' . $message)),
            'isError' => true,
        );
    }

    private function ok($id, $result) {
        return array('status' => 200, 'body' => array(
            'jsonrpc' => '2.0', 'id' => $id, 'result' => $result,
        ));
    }

    private function error($id, $code, $message) {
        return array(
            'jsonrpc' => '2.0', 'id' => $id,
            'error' => array('code' => $code, 'message' => $message),
        );
    }

    public static function bearerToken($header) {
        if (!$header) {
            return null;
        }
        if (preg_match('/^Bearer\s+(.+)$/i', trim((string) $header), $m)) {
            return trim($m[1]);
        }
        return null;
    }
}
