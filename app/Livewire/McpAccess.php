<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Services\Mcp\Server;
use App\Services\Mcp\Tools;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class McpAccess extends Component
{
    public string $name = '';

    public ?string $newToken = null;

    public function toggleServer(): void
    {
        AppSetting::set('mcp_enabled', Server::isOn() ? '0' : '1');
    }

    public function toggleTool(string $tool): void
    {
        abort_unless(isset(Tools::TITLES[$tool]), 404);
        AppSetting::set('mcp_tool_'.$tool, Tools::enabled($tool) ? '0' : '1');
    }

    public function create(): void
    {
        $this->validate(['name' => 'required|string|max:100'], ['name.*' => 'Введите название до 100 знаков.']);
        $token = 'dbi_'.bin2hex(random_bytes(24));
        DB::table('mcp_tokens')->insert([
            'name' => $this->name, 'token_hash' => hash('sha256', $token), 'hint' => '…'.substr($token, -4),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->newToken = $token;
        $this->name = '';
    }

    public function revoke(int $id): void
    {
        DB::table('mcp_tokens')->where('id', $id)->update(['revoked_at' => now()]);
        $this->newToken = null;
    }

    public function render()
    {
        return view('livewire.mcp-access', [
            'on' => Server::isOn(),
            'tools' => collect(Tools::TITLES)->map(fn ($t, $k) => ['title' => $t[0], 'text' => $t[1], 'on' => Tools::enabled($k)]),
            'tokens' => DB::table('mcp_tokens')->whereNull('revoked_at')->orderByDesc('id')->get(),
            'calls' => DB::table('mcp_calls')->orderByDesc('id')->limit(30)->get(),
            'desktop' => json_encode(['mcpServers' => ['dalion-bi' => [
                'command' => PHP_OS_FAMILY === 'Windows' ? 'D:\\OSPanel\\modules\\PHP-8.2\\php.exe' : 'php',
                'args' => [base_path('artisan'), 'dalion:mcp'],
            ]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            'url' => rtrim(config('app.url'), '/').'/api/mcp',
        ])->title('MCP для Claude');
    }
}
