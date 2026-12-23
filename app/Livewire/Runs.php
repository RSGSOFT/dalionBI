<?php

namespace App\Livewire;

use App\Models\SyncRun;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Runs extends Component
{
    use WithPagination;

    #[Url]
    public string $status = '';

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    /** Continue a failed or stopped load from its saved place. */
    public function resume(int $id): void
    {
        $run = SyncRun::with('object')->whereIn('status', ['failed', 'stopped'])->findOrFail($id);
        if (! $run->object->runs()->whereIn('status', ['queued', 'running'])->exists()) {
            $run->update(['status' => 'queued', 'stop_requested' => false, 'attempts' => 0]);
        }
    }

    public function render()
    {
        return view('livewire.runs', [
            'runs' => SyncRun::with('object')->when($this->status !== '', fn ($q) => $q->where('status', $this->status))->orderByDesc('id')->paginate(50),
            'busy' => SyncRun::whereIn('status', ['queued', 'running'])->exists(),
        ])->title('Журнал загрузок');
    }
}
