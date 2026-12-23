<?php

namespace App\Livewire;

use App\Models\SyncObject;
use Livewire\Component;

class Schedule extends Component
{
    use EditsSchedule;

    public ?string $group = null;

    public bool $onlyEnabled = true;

    public string $message = '';

    public function open(string $prefix): void
    {
        $this->resetValidation();
        $this->group = $prefix;
        $first = SyncObject::where('prefix', $prefix)->orderByDesc('enabled')->first();
        $this->scheduleType = $first->schedule_type;
        $this->intervalMinutes = $first->interval_minutes;
        $this->dailyAt = $first->daily_at;
    }

    public function save(): void
    {
        $data = $this->scheduleData();
        $objects = SyncObject::where('prefix', $this->group)->when($this->onlyEnabled, fn ($q) => $q->where('enabled', true))->get();
        $this->applyTo($objects, $data);
        $this->message = "{$this->group}: расписание изменено у {$objects->count()} объектов";
        $this->group = null;
    }

    public function render()
    {
        $groups = SyncObject::orderBy('prefix')->get()->groupBy('prefix')->map(fn ($g) => [
            'total' => $g->count(),
            'enabled' => $g->where('enabled', true)->count(),
            'schedules' => $g->where('enabled', true)->countBy(fn ($o) => $o->scheduleLabel())->sortDesc(),
        ]);

        return view('livewire.schedule', [
            'groups' => $groups,
            'upcoming' => SyncObject::where('enabled', true)->whereNotNull('next_run_at')->orderBy('next_run_at')->limit(25)->get(),
        ])->title('Расписание');
    }
}
