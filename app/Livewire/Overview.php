<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Models\SyncObject;
use App\Models\SyncRun;
use App\Services\Dalion\ODataException;
use App\Services\Dalion\Registry;
use Livewire\Component;

class Overview extends Component
{
    use EditsSchedule;

    public function refreshObjects(Registry $registry): void
    {
        try {
            $r = $registry->refresh();
            session()->flash('ok', "Список получен из 1С: {$r['total']} объектов, новых {$r['new']}. Таблиц без опубликованного объекта: {$r['missing']}.");
        } catch (ODataException $e) {
            session()->flash('bad', $e->getMessage());
        }
        $this->redirectRoute('overview');
    }

    public function sampleAll(): void
    {
        $objects = SyncObject::whereNotNull('table_name')->where(fn ($q) => $q->where('published', true)->orWhereNull('published'))->get();
        $objects->each(fn ($o) => $o->queueRun('manual', 'sample'));
        session()->flash('ok', "В очередь поставлена проба по 100 записей: {$objects->count()} объектов. После неё догрузятся связанные записи.");
        $this->redirectRoute('overview');
    }

    public function enableRecommended(): void
    {
        $objects = SyncObject::whereIn('entity', config('dalion.recommended'))->get();
        $this->applyTo($objects, ['enabled' => true]);
        session()->flash('ok', "Включено объектов: {$objects->count()}. Они загрузятся по своему расписанию.");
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
            'refreshedAt' => AppSetting::get('objects_refreshed_at'),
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
