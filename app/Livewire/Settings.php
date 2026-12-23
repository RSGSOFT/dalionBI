<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Models\SyncObject;
use App\Models\SyncRun;
use App\Services\Dalion\ODataClient;
use App\Services\Dalion\ODataException;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

class Settings extends Component
{
    public ?string $ok = null;

    public ?string $bad = null;

    public string $historyFrom = '';

    public ?string $saved = null;

    public function mount(): void
    {
        $this->historyFrom = SyncObject::defaultHistoryFrom()->toDateString();
    }

    public function saveDate(): void
    {
        $this->saved = null;
        $this->validate(['historyFrom' => 'required|date_format:Y-m-d|after:1999-12-31|before_or_equal:today'],
            ['historyFrom.*' => 'Укажите дату от 01.01.2000 до сегодня.']);
        AppSetting::set('history_from', $this->historyFrom);
        $this->saved = 'Дата сохранена. Чтобы применить её к уже загруженным данным, нажмите «Перезагрузить данные».';
    }

    public function reload(): void
    {
        $this->saveDate();
        $objects = $this->dated()->each(fn ($o) => $o->queueReload());
        $this->saved = "Перезагрузка поставлена в очередь: {$objects->count()} видов данных. Ход виден на странице «Мониторинг».";
    }

    /** Switched on data that has a history; catalogues and balances are read whole every time. */
    private function dated()
    {
        return SyncObject::where('enabled', true)->orderBy('id')->get()->filter(fn ($o) => $o->byDate())->values();
    }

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
        $dated = $this->dated();

        return view('livewire.settings', [
            'datedCount' => $dated->count(),
            'ownDates' => $dated->whereNotNull('history_from'),
            'reloading' => SyncRun::whereIn('mode', ['history', 'reload'])->whereIn('status', ['queued', 'running'])->count(),
            'rows' => [
                'Адрес OData' => config('dalion.url') ?: 'не задан',
                'Пользователь 1С' => config('dalion.user') ?: 'не задан',
                'Пароль 1С' => config('dalion.password') !== '' ? 'задан' : 'не задан',
                'Время ожидания' => config('dalion.timeout').' с',
                'База хранилища' => ['sqlite' => 'SQLite', 'pgsql' => 'PostgreSQL', 'mysql' => 'MySQL'][DB::getDriverName()] ?? DB::getDriverName(),
                'Часовой пояс' => config('app.timezone'),
            ],
            'insecure' => str_starts_with(config('dalion.url'), 'http://') && ! preg_match('~//(localhost|127\.|10\.|192\.168\.|172\.(1[6-9]|2\d|3[01])\.)~', config('dalion.url')),
        ])->title('Настройки');
    }
}
