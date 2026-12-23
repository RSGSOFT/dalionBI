<?php

namespace App\Livewire;

use App\Models\SyncObject;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Objects extends Component
{
    use EditsSchedule, WithPagination;

    public string $topic;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $filter = 'all';

    public array $selected = [];

    public bool $wholeGroup = false;

    public bool $bulkOpen = false;

    public ?int $editing = null;

    public bool $more = false;

    public $recentDays = 30;

    public $pageSize = 1000;

    public $sliceDays = 7;

    public ?string $historyFrom = null;

    public string $message = '';

    public function mount(string $topic): void
    {
        abort_unless(isset(config('dalion_topics')[$topic]), 404);
        $this->topic = $topic;
    }

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'filter'], true)) {
            $this->resetPage();
            $this->selected = [];
            $this->wholeGroup = false;
        }
    }

    private function group()
    {
        return SyncObject::inTopic($this->topic);
    }

    private function query()
    {
        $search = mb_strtolower(trim($this->search));
        $query = $this->group()
            ->when($this->filter === 'enabled', fn ($q) => $q->where('enabled', true))
            ->when($this->filter === 'reports', fn ($q) => $q->whereIn('entity', SyncObject::reportObjects()))
            ->when($this->filter === 'failed', fn ($q) => $q->where('last_status', 'failed'));

        if ($search !== '') {
            // Matched in PHP: SQLite lower() does not handle Cyrillic.
            $ids = $this->group()->get(['id', 'entity', 'name', 'title', 'table_name'])
                ->filter(fn ($o) => str_contains(mb_strtolower("{$o->name} {$o->title} {$o->table_name} {$o->about()}"), $search))->pluck('id');
            $query->whereIn('id', $ids);
        }

        // In the order of the config: the most useful first.
        $order = array_keys(config("dalion_topics.{$this->topic}.objects"));

        return $query->when($order, fn ($q) => $q->orderByRaw('case entity '.str_repeat('when ? then ? ', count($order)).'end',
            array_merge(...array_map(fn ($e, $i) => [$e, $i], $order, array_keys($order)))))->orderBy('name');
    }

    private function targets()
    {
        return $this->wholeGroup ? $this->query()->get() : $this->group()->whereIn('id', $this->selected)->get();
    }

    public function togglePage(array $ids): void
    {
        $this->wholeGroup = false;
        $ids = array_map('strval', $ids);
        $this->selected = array_diff($ids, $this->selected) ? array_values(array_unique([...$this->selected, ...$ids])) : array_values(array_diff($this->selected, $ids));
    }

    public function toggle(int $id): void
    {
        $object = $this->group()->findOrFail($id);
        $this->applyTo(collect([$object]), ['enabled' => ! $object->enabled]);
    }

    public function bulkEnable(bool $on): void
    {
        $objects = $this->targets();
        $this->applyTo($objects, ['enabled' => $on]);
        $this->done(($on ? 'Включено: ' : 'Выключено: ').$objects->count());
    }

    public function bulkSchedule(): void
    {
        $data = $this->scheduleData();
        $objects = $this->targets();
        $this->applyTo($objects, $data);
        $this->bulkOpen = false;
        $this->done('Расписание изменено: '.$objects->count());
    }

    public function bulkRun(bool $sample): void
    {
        $objects = $this->targets();
        $objects->each(fn ($o) => $o->queueRun('manual', $sample ? 'sample' : null));
        $this->done('Поставлено в очередь: '.$objects->count());
    }

    private function done(string $message): void
    {
        $this->message = $message;
        $this->selected = [];
        $this->wholeGroup = false;
    }

    public function runNow(int $id, ?string $mode = null): void
    {
        abort_unless(in_array($mode, [null, 'sample', 'full', 'history'], true), 422);
        $object = $this->group()->findOrFail($id);
        if ($mode === 'history') {
            $object->update(['history_done_at' => null]);
        }
        $run = $object->queueRun('manual', $mode);
        $this->message = $run->wasRecentlyCreated || $run->wasChanged('mode') ? "{$object->label()}: в очереди" : "{$object->label()}: загрузка уже идёт или ждёт в очереди";
        $this->editing = null;
    }

    public function stop(int $id): void
    {
        $run = $this->group()->findOrFail($id)->runs()->whereIn('status', ['queued', 'running'])->first();
        if ($run?->status === 'queued') {
            $run->update(['status' => 'stopped', 'finished_at' => now()]);
        } else {
            $run?->update(['stop_requested' => true]);
        }
    }

    public function edit(int $id): void
    {
        $o = $this->group()->findOrFail($id);
        $this->resetValidation();
        $this->editing = $id;
        $this->more = false;
        $this->scheduleType = $o->schedule_type;
        $this->intervalMinutes = $o->interval_minutes;
        $this->dailyAt = $o->daily_at;
        $this->recentDays = $o->recent_days;
        $this->pageSize = $o->page_size;
        $this->sliceDays = $o->slice_days;
        $this->historyFrom = $o->history_from?->toDateString();
    }

    /** The date typed in the form counts too, so it is saved first. */
    public function loadHistory(): void
    {
        $id = $this->editing;
        $this->save();
        $this->runNow($id, 'history');
    }

    public function save(): void
    {
        $data = $this->scheduleData();
        $this->validate([
            'recentDays' => 'required|integer|min:1|max:366',
            'pageSize' => 'required|integer|min:10|max:5000',
            'sliceDays' => 'required|integer|min:1|max:92',
            'historyFrom' => 'nullable|date|after:1999-12-31|before_or_equal:today',
        ], [
            'recentDays.*' => 'От 1 до 366 дней.', 'pageSize.*' => 'От 10 до 5000.',
            'sliceDays.*' => 'От 1 до 92 дней.', 'historyFrom.*' => 'Дата не позже сегодня.',
        ]);
        $this->applyTo(collect([$this->group()->findOrFail($this->editing)]), $data + [
            'recent_days' => $this->recentDays, 'page_size' => $this->pageSize,
            'slice_days' => $this->sliceDays, 'history_from' => $this->historyFrom ?: null,
        ]);
        $this->editing = null;
        $this->message = 'Сохранено';
    }

    public function render()
    {
        $objects = $this->query()->with(['runs' => fn ($q) => $q->whereIn('status', ['queued', 'running'])])->paginate(50);

        return view('livewire.objects', [
            'objects' => $objects,
            'busy' => $objects->contains(fn ($o) => $o->runs->isNotEmpty()),
            'found' => $objects->total(),
            'enabledCount' => $this->group()->where('enabled', true)->count(),
            'groupCount' => $this->group()->count(),
            'info' => config('dalion_topics')[$this->topic],
            'current' => $this->editing ? SyncObject::find($this->editing) : null,
        ])->title(config('dalion_topics')[$this->topic]['label']);
    }
}
