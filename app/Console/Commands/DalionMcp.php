<?php

namespace App\Console\Commands;

use App\Services\Mcp\Server;
use Illuminate\Console\Command;

class DalionMcp extends Command
{
    protected $signature = 'dalion:mcp';

    protected $description = 'MCP server over stdio for Claude Desktop on this computer';

    public function handle(Server $server): int
    {
        // Only JSON-RPC may go to stdout.
        ini_set('display_errors', 'stderr');

        while (($line = fgets(STDIN)) !== false) {
            if (trim($line) === '') {
                continue;
            }
            $message = json_decode($line, true);
            $answer = match (true) {
                $message === null => $server->error(null, -32700, 'Parse error'),
                ! Server::isOn() && isset($message['id']) => $server->error($message['id'], -32000, 'MCP выключен в панели администратора'),
                default => $server->handle($message, 'Claude Desktop'),
            };
            if ($answer) {
                fwrite(STDOUT, json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
                fflush(STDOUT);
            }
        }

        return self::SUCCESS;
    }
}
