<?php

namespace App\Services\Dalion;

use App\Models\SyncObject;
use App\Models\SyncRun;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class Importer
{
    public const SAMPLE = 100;

    private const FIRST_PAGE = 250;

    private const SMALLEST_PAGE = 50;

    private SyncRun $run;

    private SyncObject $object;

    private ?array $map;

    private Writer $writer;

    /** Days asked for in one request; changes with the speed of 1C. */
    private int $days = 1;

    /** The last range was too large: split it instead of moving on. */
    private bool $again = false;

    /** @var callable|null */
    public $onProgress = null;

    public function __construct(private ODataClient $client) {}

    public function run(SyncRun $run): void
    {
        $this->run = $run;
        $this->object = $run->object;
        $this->map = $this->object->map();
        $this->writer = new Writer;

        $run->update([
            'status' => 'running', 'attempts' => $run->attempts + 1, 'error' => null, 'finished_at' => null,
            'started_at' => $run->started_at ?? now(), 'heartbeat_at' => now(),
        ]);
        $this->object->update(['last_status' => 'running']);

        try {
            match ($run->mode === 'sample' ? 'sample' : $this->object->kind) {
                'sample' => $this->sample(),
                'balance' => $this->snapshot(),
                'full' => $this->replaceAll(),
                'period' => $this->movements(),
                default => $this->refs(),
            };
            $this->finish('success');
        } catch (StopRequested) {
            $this->finish('stopped');
        } catch (\Throwable $e) {
            if (! $e instanceof ODataException) {
                report($e);
            }
            $this->finish('failed', $e instanceof ODataException ? $e->getMessage() : 'Ошибка сохранения: '.mb_substr(($e instanceof QueryException ? $e->getPrevious() : $e)->getMessage(), 0, 600));
        }
    }

    /** Trial load: the newest records only, to check fields and relations before the big load. */
    private function sample(): void
    {
        if ($this->object->history_done_at) {
            $this->run->update(['progress' => 'Данные уже загружены полностью, проба не нужна']);

            return;
        }

        $limit = self::SAMPLE;
        $kind = $this->object->kind;
        $entity = $this->object->entity;
        $this->pulse("Проба: {$limit} записей");

        if ($kind === 'ref') {
            $order = $this->object->byDate() ? $this->dateField().' desc' : 'Ref_Key';
            $rows = $this->client->rows($entity, ['$orderby' => $order, '$top' => $limit]);
            $this->map
                ? $this->writer->saveRefs($this->map, $rows, $this->run->id)
                : $this->writer->saveRaw($entity, $rows, $this->run->id, $this->object->byDate() ? $this->dateField() : null);
        } else {
            [$path, $query] = match ($kind) {
                'period' => [$entity.'_RecordType', ['$orderby' => 'Period desc', '$top' => $limit]],
                'balance' => [$entity.'/Balance()', ['$top' => $limit]],
                default => [$entity, ['$top' => $limit]],
            };
            $rows = array_slice($this->client->rows($path, $query), 0, $limit);
            if ($this->map) {
                $extra = $kind === 'balance' ? ['snapshot_date' => today()->toDateString(), 'taken_at' => now()->toDateTimeString()] : [];
                $this->writer->replace($this->map['table'], fn ($q) => $q, $this->typed($rows, $extra));
            } else {
                $this->writer->saveRaw($entity, $rows, $this->run->id, $kind === 'period' ? 'Period' : null);
            }
        }
        $this->run->update(['rows_read' => count($rows)]);
    }

    /** Catalogues and documents: page by page, by month when the object has a date. */
    private function refs(): void
    {
        if (! $this->object->byDate() || $this->run->mode === 'full') {
            $this->refPages(null, null, null);

            return;
        }
        foreach ($this->slices(null) as [$from, $to]) {
            $this->refPages($this->dateField(), $from, $to);
            $this->saveCursor(['from' => ($to ?? $from)->toDateString(), 'skip' => 0, 'done' => $to === null]);
        }
    }

    private function refPages(?string $field, ?Carbon $from, ?Carbon $to): void
    {
        $entity = $this->object->entity;
        $filter = $field ? $this->filter($field, $from, $to) : null;
        $most = max(1, (int) $this->object->page_size);
        $size = min(self::FIRST_PAGE, $most);
        $cursor = $this->run->cursor ?? [];
        $resumed = ($cursor['skip'] ?? 0) > 0 && ($cursor['from'] ?? null) === $from?->toDateString();
        $skip = $resumed ? (int) $cursor['skip'] : 0;
        $expected = $this->client->count($entity, $filter);

        do {
            $rows = null; // stays null when the request is repeated with a smaller page
            $this->pulse($this->label($from, $to, $skip, $expected));
            $asked = $size;
            try {
                $rows = $this->client->rows($entity, array_filter([
                    '$filter' => $filter, '$orderby' => 'Ref_Key', '$top' => $asked, '$skip' => $skip ?: null,
                ]), $asked <= self::SMALLEST_PAGE);
            } catch (ODataTimeout $e) {
                if ($asked <= self::SMALLEST_PAGE) {
                    throw $e;
                }
                $size = max(self::SMALLEST_PAGE, intdiv($asked, 2));

                continue;
            }
            $size = $this->adjust($asked, min(self::SMALLEST_PAGE, $most), $most);
            if ($rows) {
                $this->map
                    ? $this->writer->saveRefs($this->map, $rows, $this->run->id)
                    : $this->writer->saveRaw($entity, $rows, $this->run->id, $field);
            }
            $skip += count($rows);
            $this->run->increment('rows_read', count($rows));
            $this->saveCursor(['from' => $from?->toDateString(), 'skip' => $skip]);
        } while ($rows === null || count($rows) === $asked);

        $this->run->update(['source_count' => ($this->run->source_count ?? 0) + ($expected ?? $skip)]);

        // Records are marked as missing only after a complete read of this range.
        if ($expected !== null && $skip >= $expected && ($expected > 0 || $this->run->mode === 'reload')) {
            $this->markMissing($from, $to);
        }
    }

    /** Next request size: twice as large after a fast answer, half after a slow one. */
    private function adjust(int $size, int $least, int $most): int
    {
        return match (true) {
            $this->client->lastMs >= config('dalion.slow_ms') => max($least, intdiv($size, 2)),
            $this->client->lastMs < config('dalion.fast_ms') => min($most, $size * 2),
            default => $size,
        };
    }

    private function markMissing(?Carbon $from, ?Carbon $to): void
    {
        $query = $this->map
            ? DB::table($this->map['table'])
            : DB::table('raw_records')->where('entity', $this->object->entity);
        $column = $this->map ? ($this->map['date'][1] ?? null) : 'row_date';

        $query->where(fn ($q) => $q->whereNull('load_id')->orWhere('load_id', '!=', $this->run->id))
            ->when($this->run->mode !== 'reload', fn ($q) => $q->whereNull('missing_since'))
            ->when($from, fn ($q) => $q->where($column, '>=', $from->toDateTimeString()))
            ->when($to, fn ($q) => $q->where($column, '<', $to->toDateTimeString()));

        // A reload replaces the month, so records that 1C no longer has are deleted; their lines go with them.
        $this->run->mode === 'reload' ? $query->delete() : $query->update(['missing_since' => now()->toDateTimeString()]);
    }

    /** Register movements: each range of days is read whole and replaced, so corrections are picked up. */
    private function movements(): void
    {
        if ($this->run->mode === 'history' && ! $this->run->cursor && $this->map && ! $this->object->history_done_at) {
            DB::table($this->map['table'])->delete(); // leftovers of a trial load
        }
        $most = max(1, (int) $this->object->slice_days);
        $this->days = 1;
        foreach ($this->slices($most) as [$from, $to]) {
            $this->pulse($this->label($from, $to));
            try {
                $rows = $this->client->rows($this->object->entity.'_RecordType', ['$filter' => $this->filter('Period', $from, $to)], $this->days === 1);
            } catch (ODataTimeout $e) {
                if ($this->days === 1) {
                    throw $e;
                }
                $this->days = intdiv($this->days, 2);
                $this->again = true;

                continue;
            }
            $this->days = $this->adjust($this->days, 1, $most);

            if ($this->map) {
                $this->writer->replace($this->map['table'], fn ($q) => $this->inRange($q, 'period', $from, $to), $this->typed($rows));
            } else {
                $this->inRange(DB::table('raw_records')->where('entity', $this->object->entity), 'row_date', $from, $to)->delete();
                $this->writer->saveRaw($this->object->entity, $rows, $this->run->id, 'Period');
            }
            $this->run->increment('rows_read', count($rows));
            $this->saveCursor(['from' => ($to ?? $from)->toDateString(), 'done' => $to === null]);
        }
    }

    /** Registers without a recorder have no reliable order for paging, so they are read and replaced whole. */
    private function replaceAll(): void
    {
        $this->pulse('Чтение всей таблицы');
        $rows = $this->client->rows($this->object->entity);

        if ($this->map) {
            $this->guardEmpty($rows, DB::table($this->map['table'])->exists());
            $this->writer->replace($this->map['table'], fn ($q) => $q, $this->typed($rows));
        } else {
            $old = DB::table('raw_records')->where('entity', $this->object->entity);
            $this->guardEmpty($rows, (clone $old)->exists());
            $this->writer->saveRaw($this->object->entity, $rows, $this->run->id, null);
            $old->where('load_id', '!=', $this->run->id)->delete();
        }
        $this->run->update(['rows_read' => count($rows), 'source_count' => count($rows)]);
    }

    /** Current balances; the last load of a day is that day's snapshot. */
    private function snapshot(): void
    {
        $this->pulse('Чтение остатков');
        $rows = $this->client->rows($this->object->entity.'/Balance()');
        $table = $this->map['table'];
        $today = today()->toDateString();
        $this->guardEmpty($rows, DB::table($table)->exists());
        if (! $this->object->history_done_at) {
            DB::table($table)->delete(); // leftovers of a trial load
        }

        $extra = ['snapshot_date' => $today, 'taken_at' => now()->toDateTimeString()];
        $this->writer->replace($table, fn ($q) => $q->where('snapshot_date', $today), $this->typed($rows, $extra));
        $this->run->update(['rows_read' => count($rows), 'source_count' => count($rows)]);
    }

    private function typed(array $rows, array $extra = []): array
    {
        $extra += ['load_id' => $this->run->id, 'synced_at' => now()->toDateTimeString()];

        return array_map(fn ($row) => $this->writer->row($this->map['columns'], $row) + $extra, $rows);
    }

    private function guardEmpty(array $rows, bool $hadRows): void
    {
        if (! $rows && $hadRows) {
            throw new ODataException('1С вернула 0 строк. Прежние данные в хранилище не изменены.');
        }
    }

    /**
     * Date ranges still to load; the last one has no upper limit, so future dates are included.
     * Without $days a range is a month, otherwise $this->days, which may change between ranges.
     */
    private function slices(?int $days): iterable
    {
        $recent = in_array($this->run->mode, ['recent', 'quick'], true);
        $start = match ($this->run->mode) {
            'quick' => $this->sinceLastSuccess($this->newestDay()),
            'recent' => $this->sinceLastSuccess(today()->subDays(max(1, (int) $this->object->recent_days))),
            default => $this->object->historyStart(),
        };
        $this->again = false;

        $cursor = $this->run->cursor ?? [];
        if (! empty($cursor['done'])) {
            return;
        }
        if (! empty($cursor['from'])) {
            $start = Carbon::parse($cursor['from'])->startOfDay();
        }
        if ($recent && $days === null) {
            yield [$start, null];

            return;
        }

        // The first range also covers the empty years before the first record, in one request.
        $filled = $recent || ! empty($cursor['from']) ? $start : $this->firstDay($start);
        if (! $filled) {
            if ($this->run->mode === 'reload') {
                throw new ODataException('1С не вернула ни одной записи. Прежние данные в хранилище не изменены.');
            }

            yield [$start, null];

            return;
        }

        while (true) {
            $base = $start->max($filled);
            $end = $days === null ? $base->copy()->addMonthNoOverflow()->startOfMonth() : $base->copy()->addDays($this->days);
            if ($this->run->mode === 'reload') {
                $end = $end->min($base->copy()->addMonthNoOverflow()->startOfMonth()); // finish one month before the next
            }
            $last = $end->gt(today());
            yield [$start, $last ? null : $end];
            if ($this->again) {
                $this->again = false;
            } elseif ($last) {
                return;
            } else {
                $start = $end->copy();
            }
        }
    }

    /** Goes back further when loads did not work for a while, so no day is left out. */
    private function sinceLastSuccess(Carbon $start): Carbon
    {
        $last = $this->object->last_success_at?->copy()->startOfDay();

        return $last ? $start->min($last) : $start;
    }

    /** The day of the newest stored record; dates in the future do not count. */
    private function newestDay(): Carbon
    {
        $query = $this->map ? DB::table($this->map['table']) : DB::table('raw_records')->where('entity', $this->object->entity);
        $column = $this->map ? $this->map['date'][1] : 'row_date';
        $newest = $query->where($column, '<', today()->addDay()->toDateTimeString())->max($column);

        return $newest ? Carbon::parse($newest)->startOfDay() : today()->subDay();
    }

    /** The first day that has records, or null when there are none. */
    private function firstDay(Carbon $start): ?Carbon
    {
        $this->pulse('Поиск первой записи');
        $period = $this->object->kind === 'period';
        $field = $period ? 'Period' : $this->dateField();
        $rows = $this->client->rows($this->object->entity.($period ? '_RecordType' : ''), [
            '$filter' => $this->filter($field, $start, null), '$orderby' => $field, '$top' => 1,
        ]);

        return isset($rows[0][$field]) ? Carbon::parse($rows[0][$field])->startOfDay() : null;
    }

    private function filter(string $field, Carbon $from, ?Carbon $to): string
    {
        return "{$field} ge ".ODataClient::date($from).($to ? " and {$field} lt ".ODataClient::date($to) : '');
    }

    private function inRange($query, string $column, Carbon $from, ?Carbon $to)
    {
        return $query->where($column, '>=', $from->toDateTimeString())
            ->when($to, fn ($q) => $q->where($column, '<', $to->toDateTimeString()));
    }

    private function dateField(): string
    {
        return $this->map['date'][0] ?? 'Date';
    }

    private function label(?Carbon $from, ?Carbon $to, ?int $done = null, ?int $total = null): string
    {
        $text = $from ? $from->format('d.m.Y').' – '.($to ? $to->copy()->subDay()->format('d.m.Y') : 'сегодня') : 'Все записи';

        return $text.($done !== null ? ': '.$done.($total !== null ? ' из '.$total : '') : '');
    }

    private function saveCursor(array $cursor): void
    {
        $this->run->update(['cursor' => $cursor]);
    }

    private function pulse(string $progress): void
    {
        if (SyncRun::whereKey($this->run->id)->value('stop_requested')) {
            throw new StopRequested;
        }
        $this->run->update(['heartbeat_at' => now(), 'progress' => $progress]);
        if ($this->onProgress) {
            ($this->onProgress)($this->object, $progress);
        }
    }

    private function finish(string $status, ?string $error = null): void
    {
        $unknown = $status === 'success' && $this->run->rows_read > 0 ? $this->writer->unknownFields() : [];
        if ($unknown) {
            $error = 'Загружено. 1С не вернула поля: '.mb_substr(implode(', ', $unknown), 0, 500);
        }
        $this->run->update(['status' => $status, 'error' => $error, 'finished_at' => now(), 'heartbeat_at' => now()]);

        $changes = ['last_status' => $status, 'last_error' => $error];
        if ($status === 'success') {
            $changes['last_success_at'] = now();
            if ($this->run->mode !== 'quick') { // counting millions of rows every 20 minutes is not worth it
                $changes['rows_count'] = $this->map
                    ? DB::table($this->map['table'])->count()
                    : DB::table('raw_records')->where('entity', $this->object->entity)->count();
            }
            if (in_array($this->run->mode, ['history', 'reload', 'full', 'snapshot'], true)) {
                $changes['history_done_at'] = now();
                if (in_array($this->run->mode, ['history', 'reload'], true)) {
                    $changes['loaded_from'] = $this->object->historyStart()->toDateString();
                }
            }
        }
        $this->object->update($changes);
    }
}
