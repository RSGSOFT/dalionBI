<?php

namespace App\Services\Mcp;

use App\Models\SyncObject;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Arguments and data checks shared by the analytics tools. */
trait Filters
{
    private function trialNote(string $table): ?string
    {
        $object = SyncObject::where('table_name', $table)->first();

        return $object?->history_done_at ? null : 'Данные неполные: история этой таблицы ещё не загружена, возможна только проба из 100 записей. Не делайте выводов по итогам.';
    }

    private function loaded(string $table): bool
    {
        return SyncObject::where('table_name', $table)->whereNotNull('history_done_at')->exists();
    }

    private function historyStart(string $table): string
    {
        $object = SyncObject::where('table_name', $table)->first();

        return ($object?->loaded_from ?? $object?->historyStart() ?? SyncObject::defaultHistoryFrom())->toDateString();
    }

    /** Warns when a period starts before the first loaded day. */
    private function historyNote(string $table, string $from): ?string
    {
        $start = $this->historyStart($table);

        return substr($from, 0, 10) < $start ? "История загружена только с {$start}, а расчёту нужны данные с ".substr($from, 0, 10).'. Результат неполный.' : null;
    }

    /** A column as text; MySQL knows only char here, and char in PostgreSQL adds spaces. */
    private function text(string $column): string
    {
        return "cast({$column} as ".(in_array(DB::getDriverName(), ['mysql', 'mariadb'], true) ? 'char' : 'varchar').'(36))';
    }

    private function onlyWarehouse($query, array $args): void
    {
        if (($args['warehouse'] ?? '') !== '') {
            $query->whereIn('f.warehouse_uuid', $this->like(DB::table('cat_warehouses'), 'name', $args['warehouse'])->select('uuid'));
        }
    }

    /** Case-insensitive search, Cyrillic included (SQLite lower() handles only Latin letters). */
    private function like($query, string $column, string $search)
    {
        $escape = fn ($s) => '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $s).'%';
        if (DB::getDriverName() === 'pgsql') {
            return $query->whereRaw("{$column} ilike ? escape '!'", [$escape($search)]);
        }

        return $query->where(function ($q) use ($column, $search, $escape) {
            $lower = mb_strtolower($search);
            foreach (array_unique([$search, $lower, mb_strtoupper($search), mb_convert_case($lower, MB_CASE_TITLE)]) as $variant) {
                $q->orWhereRaw("{$column} like ? escape '!'", [$escape($variant)]);
            }
        });
    }

    /** Named periods and what each is compared with by default. */
    private static array $periods = [
        'today' => 'previous_week', 'yesterday' => 'previous_week', 'this_week' => 'previous_week', 'last_week' => 'previous_week',
        'this_month' => 'previous_month', 'last_month' => 'previous_month', 'this_quarter' => 'previous_quarter', 'last_quarter' => 'previous_quarter',
        'this_year' => 'previous_year', 'last_year' => 'previous_year', 'last_7_days' => 'previous_week', 'last_30_days' => 'previous_period', 'last_90_days' => 'previous_period',
    ];

    private static array $compareWith = ['previous_period', 'previous_week', 'previous_month', 'previous_quarter', 'previous_year'];

    /** A named period, or date_from and date_to. The end is the first moment after the period. */
    private function period(array $args): array
    {
        if (($args['period'] ?? '') !== '') {
            $name = $this->choice($args, 'period', array_keys(self::$periods));
            $today = today();
            $tomorrow = today()->addDay();
            $week = today()->startOfWeek(Carbon::MONDAY);
            [$from, $to] = match ($name) {
                'today' => [$today, $tomorrow],
                'yesterday' => [today()->subDay(), $today],
                'this_week' => [$week, $tomorrow],
                'last_week' => [$week->copy()->subWeek(), $week],
                'this_month' => [today()->startOfMonth(), $tomorrow],
                'last_month' => [today()->startOfMonth()->subMonth(), today()->startOfMonth()],
                'this_quarter' => [today()->startOfQuarter(), $tomorrow],
                'last_quarter' => [today()->startOfQuarter()->subMonths(3), today()->startOfQuarter()],
                'this_year' => [today()->startOfYear(), $tomorrow],
                'last_year' => [today()->startOfYear()->subYear(), today()->startOfYear()],
                // Whole days, without the unfinished today.
                default => [today()->subDays((int) explode('_', $name)[1]), $today],
            };

            return [$from->toDateTimeString(), $to->toDateTimeString()];
        }

        $dates = [];
        foreach (['date_from', 'date_to'] as $key) {
            $value = (string) ($args[$key] ?? '');
            if (! preg_match('/^(\d{4})-(\d\d)-(\d\d)$/', $value, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                throw new ToolException("{$key} должна быть датой ГГГГ-ММ-ДД.");
            }
            $dates[] = Carbon::parse($value);
        }
        if ($dates[0]->gt($dates[1])) {
            throw new ToolException('date_from позже date_to.');
        }

        return [$dates[0]->toDateTimeString(), $dates[1]->addDay()->toDateTimeString()];
    }

    /** The period to compare with. */
    private function comparison(array $args, string $from, string $to): array
    {
        $with = $this->choice($args + ['compare_with' => self::$periods[$args['period'] ?? ''] ?? 'previous_period'], 'compare_with', self::$compareWith);
        [$oldFrom, $oldTo] = $this->earlier($from, $to, $with);
        if ($oldTo > $from) {
            throw new ToolException('Периоды пересекаются. Сократите период или выберите другой compare_with.');
        }

        return [$oldFrom, $oldTo];
    }

    /** The earlier period; $to is the first moment after the period. */
    private function earlier(string $from, string $to, string $with): array
    {
        $start = Carbon::parse($from);
        $end = Carbon::parse($to);
        if ($with === 'previous_period') {
            return [$start->copy()->subDays((int) round($start->diffInDays($end)))->toDateTimeString(), $from];
        }
        if ($with === 'previous_week') {
            $days = 7 * (int) ceil($start->diffInDays($end) / 7); // the same weekdays

            return [$start->copy()->subDays($days)->toDateTimeString(), $end->copy()->subDays($days)->toDateTimeString()];
        }
        $months = ['previous_month' => 1, 'previous_quarter' => 3, 'previous_year' => 12][$with];
        $back = fn (Carbon $d) => $d->copy()->subMonthsNoOverflow($months);
        $last = $end->copy()->subDay();
        // Whole months are compared with whole months, whatever their length.
        $oldLast = $start->day === 1 && $last->isLastOfMonth() ? $back($last->copy()->startOfMonth())->endOfMonth()->startOfDay() : $back($last);

        return [$back($start)->toDateTimeString(), $oldLast->addDay()->toDateTimeString()];
    }

    private function salesQuery(array $args, string $from, string $to)
    {
        $query = DB::table('reg_sales as f')->where('f.active', true)->where('f.period', '>=', $from)->where('f.period', '<', $to);
        $this->onlyWarehouse($query, $args);

        return $query;
    }

    private function names(string $table, array $uuids): array
    {
        return DB::table($table)->whereIn('uuid', array_values(array_unique(array_filter($uuids))))->pluck('name', 'uuid')->all();
    }

    private function days(string $from, string $to): array
    {
        return ['date_from' => substr($from, 0, 10), 'date_to' => Carbon::parse($to)->subDay()->toDateString()];
    }

    /** The first value is the default. */
    private function choice(array $args, string $key, array $allowed): string
    {
        $value = $args[$key] ?? $allowed[0];
        if (! in_array($value, $allowed, true)) {
            throw new ToolException($key.': '.implode(', ', $allowed));
        }

        return $value;
    }

    private function number(array $args, string $key, int $default, int $min, int $max): int
    {
        $value = $args[$key] ?? $default;
        if (! is_numeric($value) || $value < $min || $value > $max) {
            throw new ToolException("{$key}: число от {$min} до {$max}.");
        }

        return (int) $value;
    }

    private function notes(array $notes): ?string
    {
        return implode(' ', array_unique(array_filter($notes))) ?: null;
    }
}
