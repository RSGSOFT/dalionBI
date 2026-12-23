<?php

namespace App\Livewire;

use App\Models\AppSetting;
use App\Models\SyncObject;
use App\Models\SyncRun;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Health of the loads that run by schedule. */
class Monitoring extends Component
{
    #[Url]
    public bool $onlyProblems = false;

    /** Continue the failed load from its saved place, or queue a new one. */
    public function start(int $id): void
    {
        $object = SyncObject::with('latestLoad')->where('enabled', true)->findOrFail($id);
        if ($object->runs()->whereIn('status', ['queued', 'running'])->exists()) {
            return;
        }
        in_array($object->latestLoad?->status, ['failed', 'stopped'], true)
            ? $object->latestLoad->update(['status' => 'queued', 'stop_requested' => false, 'attempts' => 0])
            : $object->queueRun('manual');
    }

    public function render()
    {
        $seen = AppSetting::get('scheduler_seen_at');
        $counts = SyncRun::where('created_at', '>=', now()->subDays(7))->where('mode', '!=', 'sample')->whereIn('status', ['success', 'failed'])
            ->selectRaw("sync_object_id, count(*) as total, sum(case when status = 'success' then 1 else 0 end) as good")
            ->groupBy('sync_object_id')->get()->keyBy('sync_object_id');

        $order = array_flip(['stuck', 'failed', 'overdue', 'stopped', 'running', 'queued', 'new', 'success']);
        $jobs = SyncObject::with('latestLoad')->where('enabled', true)->where('schedule_type', '!=', 'manual')->orderBy('entity')->get()
            ->map(fn ($o) => ['object' => $o, 'state' => $o->jobState(), 'run' => $o->latestLoad, 'week' => $counts[$o->id] ?? null])
            ->sortBy(fn ($j) => $order[$j['state']])->values();
        $problems = $jobs->whereIn('state', SyncObject::PROBLEM_STATES);

        return view('livewire.monitoring', [
            'schedulerAlive' => $seen && now()->diffInMinutes($seen, true) < 5,
            'seen' => $seen,
            'jobs' => $this->onlyProblems ? $problems : $jobs,
            'total' => $jobs->count(),
            'problemCount' => $problems->count(),
            'day' => SyncRun::where('finished_at', '>=', now()->subDay())->whereIn('status', ['success', 'failed'])->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'busy' => SyncRun::where('status', 'running')->exists(),
        ])->title('Мониторинг');
    }
}
