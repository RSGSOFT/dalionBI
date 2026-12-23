<?php

namespace App\Http\Controllers;

use App\Services\Mcp\Server;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class McpController
{
    public function __invoke(Request $request, Server $server)
    {
        // Browsers send Origin; MCP clients do not. This stops web pages from reaching a local server.
        if ($request->headers->has('Origin') && $request->headers->get('Origin') !== $request->getSchemeAndHttpHost()) {
            return response()->json(['error' => 'Origin not allowed'], 403);
        }
        if (! Server::isOn()) {
            return response()->json(['error' => 'MCP is switched off'], 403);
        }

        $token = DB::table('mcp_tokens')->whereNull('revoked_at')
            ->where('token_hash', hash('sha256', (string) $request->bearerToken()))->first();
        if (! $token) {
            return response()->json(['error' => 'Unauthorized'], 401, ['WWW-Authenticate' => 'Bearer']);
        }
        DB::table('mcp_tokens')->where('id', $token->id)->update(['last_used_at' => now()]);

        $message = json_decode($request->getContent(), true);
        if ($message === null) {
            return response()->json($server->error(null, -32700, 'Parse error'), 400);
        }
        // Batches exist in the 2025-03-26 protocol version.
        if (is_array($message) && array_is_list($message) && $message) {
            $answers = array_values(array_filter(array_map(fn ($m) => $server->handle($m, $token->name), array_slice($message, 0, 20))));

            return $answers ? $this->json($answers) : response('', 202);
        }
        $answer = $server->handle($message, $token->name);

        return $answer ? $this->json($answer) : response('', 202);
    }

    private function json(array $data)
    {
        return response()->json($data, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
}
