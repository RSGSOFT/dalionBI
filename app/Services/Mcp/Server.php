<?php

namespace App\Services\Mcp;

use App\Models\AppSetting;
use Illuminate\Support\Facades\DB;

/** Model Context Protocol over JSON-RPC 2.0; used by both HTTP and stdio. */
class Server
{
    private const VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

    public function __construct(private Tools $tools) {}

    public static function isOn(): bool
    {
        return AppSetting::get('mcp_enabled', '0') === '1';
    }

    /** @return array|null response, or null for a notification */
    public function handle(mixed $message, string $client): ?array
    {
        if (! is_array($message) || ($message['jsonrpc'] ?? null) !== '2.0' || ! is_string($message['method'] ?? null)) {
            return $this->error(is_array($message) ? ($message['id'] ?? null) : null, -32600, 'Invalid Request');
        }
        if (! array_key_exists('id', $message)) {
            return null;
        }
        $id = $message['id'];
        $params = is_array($message['params'] ?? null) ? $message['params'] : [];

        return match ($message['method']) {
            'initialize' => $this->result($id, [
                'protocolVersion' => in_array($params['protocolVersion'] ?? '', self::VERSIONS, true) ? $params['protocolVersion'] : self::VERSIONS[0],
                'capabilities' => ['tools' => (object) []],
                'serverInfo' => ['name' => 'dalion-bi', 'version' => '1.0.0'],
                'instructions' => 'Read-only analytics over the DALION data warehouse. Call list_tables first: a table that is not complete holds only a trial load, so do not draw conclusions from its totals. Loads and settings are managed only in the admin panel. Prefer named periods (this_month, last_week) to dates. '.Tools::ENDING,
            ]),
            'ping' => $this->result($id, (object) []),
            'tools/list' => $this->result($id, ['tools' => $this->tools->definitions()]),
            'tools/call' => $this->result($id, $this->call((string) ($params['name'] ?? ''), is_array($params['arguments'] ?? null) ? $params['arguments'] : [], $client)),
            default => $this->error($id, -32601, 'Method not found'),
        };
    }

    private function call(string $name, array $args, string $client): array
    {
        $start = microtime(true);
        $error = null;
        try {
            $data = $this->tools->call($name, $args);
        } catch (ToolException $e) {
            $error = $e->getMessage();
        } catch (\Throwable $e) {
            report($e);
            $error = 'Внутренняя ошибка. Подробности в журнале Laravel.';
        }

        DB::table('mcp_calls')->insert([
            'client' => mb_substr($client, 0, 100),
            'tool' => mb_substr($name, 0, 60),
            'arguments' => mb_substr(json_encode($args, JSON_UNESCAPED_UNICODE) ?: '', 0, 4000),
            'status' => $error ? 'failed' : 'success',
            'rows' => $error ? null : count($data['rows']),
            'duration_ms' => (int) ((microtime(true) - $start) * 1000),
            'error' => $error,
            'created_at' => now(),
        ]);

        return [
            'content' => [['type' => 'text', 'text' => $error ?? json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]],
            'isError' => $error !== null,
        ];
    }

    private function result(mixed $id, mixed $result): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    public function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }
}
