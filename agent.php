#!/usr/bin/env php
<?php
/**
 * Tiny MCP client ("agent") for Tiger MCP.
 *
 * It starts `tiger mcp start` as a child process, speaks the Model Context Protocol over
 * stdio (newline-delimited JSON-RPC 2.0), lists the tools Tiger MCP exposes and then
 * calls `service_list` (and, if you pass --sql, the read-only `db_query` tool).
 *
 * Usage:
 *   php agent.php                       # initialize + tools/list + service_list
 *   php agent.php --sql="SELECT 1"      # also run a query on --service=<service-id>
 *   php agent.php --tiger=/path/to/tiger
 *
 * Needs the Tiger CLI. The tool *calls* need `tiger auth login` (a Tiger Cloud account);
 * initialize + tools/list work without logging in.
 */

$opts  = getopt('', ['tiger::', 'sql::', 'service::']);
$tiger = $opts['tiger'] ?? 'tiger';

$proc = proc_open(
    [$tiger, 'mcp', 'start'],
    [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['file', 'php://stderr', 'w']],
    $pipes
);
if (!is_resource($proc)) {
    fwrite(STDERR, "Could not start `$tiger mcp start`. Install Tiger CLI first.\n");
    exit(1);
}

function rpc($pipes, int $id, string $method, array $params = []): ?array
{
    fwrite($pipes[0], json_encode(['jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => (object)$params]) . "\n");
    $deadline = time() + 30;
    while (time() < $deadline) {
        $line = fgets($pipes[1]);
        if ($line === false) {
            return null;
        }
        $msg = json_decode(trim($line), true);
        if (is_array($msg) && ($msg['id'] ?? null) === $id) {
            return $msg;
        }
    }
    return null;
}

function notify($pipes, string $method): void
{
    fwrite($pipes[0], json_encode(['jsonrpc' => '2.0', 'method' => $method]) . "\n");
}

function callTool($pipes, int $id, string $name, array $args = []): void
{
    $res = rpc($pipes, $id, 'tools/call', ['name' => $name, 'arguments' => (object)$args]);
    echo "\n> tools/call $name\n";
    if ($res === null) {
        echo "  (no response)\n";
        return;
    }
    if (isset($res['error'])) {
        echo '  error: ' . ($res['error']['message'] ?? json_encode($res['error'])) . "\n";
        return;
    }
    foreach ($res['result']['content'] ?? [] as $c) {
        echo '  ' . str_replace("\n", "\n  ", trim($c['text'] ?? json_encode($c))) . "\n";
    }
    if (!empty($res['result']['isError'])) {
        echo "  (tool reported an error - usually means `tiger auth login` has not been run)\n";
    }
}

$init = rpc($pipes, 1, 'initialize', [
    'protocolVersion' => '2024-11-05',
    'capabilities'    => new stdClass(),
    'clientInfo'      => ['name' => 'ghw-tiger-agent', 'version' => '1.0.0'],
]);
if ($init === null) {
    fwrite(STDERR, "No initialize response from Tiger MCP.\n");
    exit(1);
}
$server = $init['result']['serverInfo'] ?? [];
echo 'Connected to MCP server: ' . ($server['name'] ?? '?') . ' ' . ($server['version'] ?? '') . "\n";
notify($pipes, 'notifications/initialized');

$tools = rpc($pipes, 2, 'tools/list');
$names = array_map(fn($t) => $t['name'], $tools['result']['tools'] ?? []);
echo count($names) . " tools available:\n";
foreach ($names as $n) {
    echo "  - $n\n";
}

callTool($pipes, 3, 'service_list');

if (isset($opts['sql'], $opts['service'])) {
    callTool($pipes, 4, 'db_query', ['service_id' => $opts['service'], 'query' => $opts['sql']]);
}

fclose($pipes[0]);
fclose($pipes[1]);
proc_close($proc);
