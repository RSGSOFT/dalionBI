<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class SyncObject extends Model
{
    public const PROBLEM_STATES = ['stuck', 'failed', 'overdue', 'stopped'];

    protected $guarded = [];

    protected $casts = [
        'children' => 'array',
        'has_record_type' => 'boolean',
        'published' => 'boolean',
        'enabled' => 'boolean',
        'history_from' => 'date',
        'loaded_from' => 'date',
        'history_done_at' => 'datetime',
        'next_run_at' => 'datetime',
        'last_success_at' => 'datetime',
    ];

    public function runs(): HasMany
    {
        return $this->hasMany(SyncRun::class);
    }

    /** Trial loads say nothing about the schedule. */
    public function latestLoad(): HasOne
    {
        return $this->hasOne(SyncRun::class)->ofMany(['id' => 'max'], fn ($q) => $q->where('mode', '!=', 'sample'));
    }

    /** State of the scheduled job for the monitoring page. */
    public function jobState(): string
    {
        $run = $this->latestLoad;

        return match (true) {
            // The worker gives up its lock after 20 silent minutes.
            $run?->status === 'running' => ($run->heartbeat_at ?? $run->started_at ?? $run->created_at)->lt(now()->subMinutes(20)) ? 'stuck' : 'running',
            $run?->status === 'queued' => 'queued',
            $this->next_run_at !== null && $this->next_run_at->lt(now()->subMinutes(15)) => 'overdue',
            default => $run->status ?? 'new',
        };
    }

    public function topic(): string
    {
        foreach (config('dalion_topics') as $topic => $info) {
            if (isset($info['objects'][$this->entity])) {
                return $topic;
            }
        }

        return 'other';
    }

    public function scopeInTopic($query, string $topic): void
    {
        $topic === 'other'
            ? $query->whereNotIn('entity', array_merge(...array_map(fn ($t) => array_keys($t['objects']), array_values(config('dalion_topics')))))
            : $query->whereIn('entity', array_keys(config("dalion_topics.{$topic}.objects")));
    }

    /** Name for people: the 1C title, or "КурсыВалют" split into words. */
    public function label(): string
    {
        return $this->title ?: mb_convert_case(mb_substr($this->name, 0, 1), MB_CASE_UPPER)
            .mb_strtolower(mb_substr(preg_replace('/(?<=\p{Ll})(?=\p{Lu})|_/u', ' ', $this->name), 1));
    }

    public function about(): ?string
    {
        return config('dalion_topics')[$this->topic()]['objects'][$this->entity] ?? null;
    }

    public function neededForReports(): bool
    {
        return in_array($this->entity, self::reportObjects(), true);
    }

    public static function reportObjects(): array
    {
        return [...config('dalion.recommended'), 'InformationRegister_Штрихкоды'];
    }

    /** Mapping from config/dalion_objects.php, or null when the object is kept as raw JSON. */
    public function map(): ?array
    {
        return config('dalion_objects')[$this->entity] ?? null;
    }

    public function byDate(): bool
    {
        return isset($this->map()['date']) || ($this->map() === null && ($this->prefix === 'Document' || $this->has_record_type));
    }

    /** Next start strictly after $from. */
    public function computeNextRun(?Carbon $from = null): ?Carbon
    {
        $from = ($from ?? now())->copy();

        if (! $this->enabled || $this->schedule_type === 'manual') {
            return null;
        }
        if ($this->schedule_type === 'interval') {
            return $from->addMinutes(max(5, (int) $this->interval_minutes));
        }

        $candidates = [];
        foreach (self::parseTimes((string) $this->daily_at) as $time) {
            foreach ([0, 1] as $day) {
                $at = $from->copy()->addDays($day)->setTimeFromTimeString($time);
                if ($at->gt($from)) {
                    $candidates[] = $at;
                }
            }
        }

        return $candidates ? collect($candidates)->sort()->first() : null;
    }

    /** "2:00, 14:30" => ["02:00", "14:30"]; an empty array when any part is invalid. */
    public static function parseTimes(string $value): array
    {
        $times = [];
        foreach (preg_split('/[\s,;]+/', trim($value), -1, PREG_SPLIT_NO_EMPTY) as $part) {
            if (! preg_match('/^([01]?\d|2[0-3]):([0-5]\d)$/', $part, $m)) {
                return [];
            }
            $times[] = sprintf('%02d:%s', $m[1], $m[2]);
        }
        sort($times);

        return array_values(array_unique($times));
    }

    public function scheduleLabel(): string
    {
        return match ($this->schedule_type) {
            'manual' => 'Вручную',
            'interval' => $this->interval_minutes % 60 === 0
                ? 'Каждые '.($this->interval_minutes / 60).' ч'
                : 'Каждые '.$this->interval_minutes.' мин',
            default => 'Ежедневно в '.$this->daily_at,
        };
    }

    /** First day to load for objects without their own date: from the settings page, else from .env. */
    public static function defaultHistoryFrom(): Carbon
    {
        return Carbon::parse(AppSetting::get('history_from') ?? config('dalion.history_from'))->startOfDay();
    }

    public function historyStart(): Carbon
    {
        return $this->history_from?->copy()->startOfDay() ?? self::defaultHistoryFrom();
    }

    /** Load the whole history again, month by month. Data already loaded stays usable meanwhile. */
    public function queueReload(): SyncRun
    {
        $mode = $this->history_done_at ? 'reload' : 'history';
        // A long load that already runs may use the old date: it stops, and the new one follows it.
        $this->runs()->where('status', 'running')->whereIn('mode', ['history', 'reload'])->update(['stop_requested' => true]);
        $queued = $this->runs()->where('status', 'queued')->first();
        if ($queued) {
            $queued->update(['mode' => $mode, 'cursor' => null, 'rows_read' => 0, 'source_count' => null, 'started_at' => null, 'error' => null, 'attempts' => 0]);

            return $queued;
        }

        return $this->runs()->create(['mode' => $mode, 'trigger' => 'manual', 'status' => 'queued']);
    }

    public function queueRun(string $trigger, ?string $mode = null): SyncRun
    {
        $active = $this->runs()->whereIn('status', ['queued', 'running'])->first();

        // A full load asked for while a trial load waits replaces it.
        if ($active?->status === 'queued' && $active->mode === 'sample' && $mode !== 'sample') {
            $active->update(['mode' => $mode ?? $this->defaultMode()]);
        }

        return $active ?? $this->runs()->create([
            'mode' => $mode ?? $this->defaultMode(),
            'trigger' => $trigger,
            'status' => 'queued',
        ]);
    }

    /** The load that is due now, or null when the user stopped the first full load and it should wait for them. */
    public function queueScheduled(): ?SyncRun
    {
        if ($active = $this->runs()->whereIn('status', ['queued', 'running'])->first()) {
            return $active;
        }
        $long = $this->runs()->whereIn('mode', ['history', 'reload'])->orderByDesc('id')->first();
        if ($this->defaultMode() === 'history' && $long?->status === 'stopped') {
            return null;
        }
        // A failed long load goes on from its saved place. A reload gives up after 5 tries, so that new data still comes.
        if ($long?->status === 'failed' && ($long->mode === 'history' ? $this->history_done_at === null : $long->attempts < 5)) {
            $long->update(['status' => 'queued', 'stop_requested' => false]);

            return $long;
        }

        return $this->queueRun('schedule', $this->scheduledMode());
    }

    /**
     * Frequent loads read from the day of the newest stored record, usually one day. Once a day, after 02:00, the last recent_days are read
     * again to pick up documents changed later; a failed check is tried three times.
     */
    private function scheduledMode(): string
    {
        $mode = $this->defaultMode();
        if ($mode !== 'recent' || $this->schedule_type !== 'interval') {
            return $mode;
        }
        $checks = $this->runs()->whereIn('mode', ['recent', 'history', 'reload'])
            ->where('finished_at', '>=', now()->subHours(2)->startOfDay()->addHours(2))->pluck('status');

        return $checks->contains('success') || $checks->count() >= 3 ? 'quick' : 'recent';
    }

    public function defaultMode(): string
    {
        return match (true) {
            $this->kind === 'balance' => 'snapshot',
            ! $this->byDate() => 'full',
            $this->history_done_at === null => 'history',
            default => 'recent',
        };
    }
}
