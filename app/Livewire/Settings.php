<?php

namespace App\Livewire;

use App\Services\Dalion\ODataClient;
use App\Services\Dalion\ODataException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Settings extends Component
{
    public ?string $ok = null;

    public ?string $bad = null;

    public function test(ODataClient $client): void
    {
        $this->ok = $this->bad = null;
        $start = microtime(true);
        try {
            $count = count($client->objects());
            $this->ok = "Подключение работает: 1С вернула {$count} имён за ".round(microtime(true) - $start, 1).' с.';
        } catch (ODataException $e) {
            $this->bad = $e->getMessage();
        }
    }

    public function render()
    {
        return view('livewire.settings', [
            'rows' => [
                'Адрес OData' => config('dalion.url') ?: 'не задан',
                'Пользователь 1С' => config('dalion.user') ?: 'не задан',
                'Пароль 1С' => config('dalion.password') !== '' ? 'задан' : 'не задан',
                'Время ожидания' => config('dalion.timeout').' с',
                'История с' => config('dalion.history_from'),
                'База хранилища' => ['sqlite' => 'SQLite', 'pgsql' => 'PostgreSQL', 'mysql' => 'MySQL'][DB::getDriverName()] ?? DB::getDriverName(),
                'Часовой пояс' => config('app.timezone'),
            ],
            'insecure' => str_starts_with(config('dalion.url'), 'http://') && ! preg_match('~//(localhost|127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)~', config('dalion.url')),
        ])->title('Настройки');
    }
}
