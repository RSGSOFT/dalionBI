<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Models\SyncObject;
use App\Models\SyncRun;
use App\Services\Dalion\Registry;
use Livewire\Component;

class Overview extends Component
{
    use EditsSchedule;

    /** Switch on everything the reports use and load it in full now, without waiting for the schedule. */
    public function loadForReports(): void
    {
        $objects = SyncObject::whereIn('entity', SyncObject::reportObjects())->get();
        $this->applyTo($objects, ['enabled' => true]);
        $objects->each(fn ($o) => $o->queueRun('manual'));
        session()->flash('ok', "Полная загрузка поставлена в очередь: {$objects->count()} видов данных. Дальше они обновляются по расписанию.");
        $this->redirectRoute('overview');
    }

    public function render(Registry $registry)
    {
        if (! SyncObject::exists()) {
            $registry->seed();
        }
        $seen = AppSetting::get('scheduler_seen_at');

        return view('livewire.overview', [
            'schedulerAlive' => $seen && now()->diffInMinutes($seen, true) < 5,
            'seen' => $seen,
            'missing' => SyncObject::whereIn('entity', SyncObject::reportObjects())->whereNull('history_done_at')->count(),
            'enabled' => SyncObject::where('enabled', true)->count(),
            'total' => SyncObject::count(),
            'active' => SyncRun::with('object')->whereIn('status', ['queued', 'running'])->orderByDesc('status')->orderBy('id')->limit(8)->get(),
            'activeCount' => SyncRun::whereIn('status', ['queued', 'running'])->count(),
            'problems' => SyncObject::where('last_status', 'failed')->orderBy('entity')->limit(10)->get(),
            'problemCount' => SyncObject::where('last_status', 'failed')->count(),
            'loadedToday' => SyncRun::where('status', 'success')->where('finished_at', '>=', today())->sum('rows_read'),
        ])->title('Обзор');
    }
}
