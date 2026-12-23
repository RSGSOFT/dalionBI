<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Services\Dalion\Relations;
use Livewire\Component;

class RelationsPage extends Component
{
    public bool $onlyBroken = true;

    public string $message = '';

    public function check(Relations $relations): void
    {
        set_time_limit(300);
        $relations->check();
        $this->message = 'Проверка выполнена';
    }

    public function fetchMissing(): void
    {
        AppSetting::set('relations_pending', '1');
        $this->message = 'Догрузка начнётся в течение минуты, когда очередь загрузок будет пустой. Для неё нужен запущенный планировщик.';
    }

    public function render(Relations $relations)
    {
        $result = json_decode(AppSetting::get('relations_result', '') ?: '[]', true);
        $rows = collect($result['rows'] ?? []);

        return view('livewire.relations', [
            'at' => $result['at'] ?? null,
            'total' => count($relations->all()),
            'filled' => $rows->count(),
            'broken' => $rows->where('broken', '>', 0)->count(),
            'rows' => $rows->when($this->onlyBroken, fn ($r) => $r->where('broken', '>', 0))->sortByDesc('broken')->values(),
        ])->title('Связи');
    }
}
