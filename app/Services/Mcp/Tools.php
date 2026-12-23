<?php

namespace App\Services\Mcp;

use App\Models\AppSetting;
use App\Models\SyncObject;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Analytics tools for Claude. All of them only read cat_*, doc_* and reg_* tables.
 * Nothing here can start a load or change a schedule or a setting.
 */
class Tools
{
    public const TITLES = [
        'list_tables' => ['Список таблиц', 'Какие данные есть, сколько строк и когда обновлены'],
        'describe_table' => ['Описание таблицы', 'Колонки, русские названия и связи'],
        'sales_report' => ['Отчёт о продажах', 'Выручка, себестоимость, прибыль, маржа'],
        'receipts_report' => ['Отчёт по чекам', 'Число чеков и средний чек'],
        'purchases_report' => ['Отчёт о закупках', 'Количество и стоимость закупок'],
        'stock_report' => ['Остатки', 'Последний снимок остатков'],
        'find_products' => ['Поиск товаров', 'По названию или коду'],
        'run_select' => ['Свободный SELECT', 'Любой запрос только на чтение по таблицам хранилища'],
    ];

    public function __construct(private SqlGuard $guard) {}

    public static function enabled(string $tool): bool
    {
        return isset(self::TITLES[$tool]) && AppSetting::get('mcp_tool_'.$tool, '1') === '1';
    }

    public function definitions(): array
    {
        $period = [
            'date_from' => ['type' => 'string', 'description' => 'First day, YYYY-MM-DD'],
            'date_to' => ['type' => 'string', 'description' => 'Last day inclusive, YYYY-MM-DD'],
        ];
        $limit = ['limit' => ['type' => 'integer', 'description' => 'Maximum rows, 1-1000. Default 100']];
        $warehouse = ['warehouse' => ['type' => 'string', 'description' => 'Part of a warehouse name']];
        $group = fn (array $values) => ['group_by' => ['type' => 'string', 'enum' => $values, 'description' => 'How to group rows. Default total']];

        $all = [
            'list_tables' => ['List warehouse tables with row counts, last update and load state. Call this first to see how fresh the data is and whether a table holds only a 100-row trial load.', [], []],
            'describe_table' => ['Columns of a warehouse table with their 1C field names, and its relations to other tables.', ['table' => ['type' => 'string']], ['table']],
            'sales_report' => ['Net sales from the 1C sales register: quantity, revenue, cost, profit, margin %. Returns are already subtracted.', $period + $group(['total', 'day', 'month', 'warehouse', 'company', 'product', 'folder']) + $warehouse + $limit, ['date_from', 'date_to']],
            'receipts_report' => ['Closed till sale receipts: count, total amount, average receipt. Return receipts are counted separately.', $period + $group(['total', 'day', 'month', 'hour', 'warehouse', 'cashier']) + $warehouse + $limit, ['date_from', 'date_to']],
            'purchases_report' => ['Net purchases from the 1C purchases register: quantity and cost.', $period + $group(['total', 'day', 'month', 'warehouse', 'supplier', 'product']) + $warehouse + $limit, ['date_from', 'date_to']],
            'stock_report' => ['Stock quantity from the latest daily snapshot.', $group(['total', 'warehouse', 'product', 'product_warehouse']) + $warehouse + ['product' => ['type' => 'string', 'description' => 'Part of a product name'], 'max_quantity' => ['type' => 'number', 'description' => 'Only rows with quantity at or below this value']] + $limit, []],
            'find_products' => ['Find products by part of the name or by code.', ['search' => ['type' => 'string']] + $limit, ['search']],
            'run_select' => ['Run one read-only SELECT over warehouse tables (cat_*, doc_*, reg_*). SQL dialect: '.DB::getDriverName().'. Check columns with describe_table first.', ['sql' => ['type' => 'string']] + $limit, ['sql']],
        ];

        $tools = [];
        foreach ($all as $name => [$description, $properties, $required]) {
            if (self::enabled($name)) {
                $tools[] = [
                    'name' => $name,
                    'title' => self::TITLES[$name][0],
                    'description' => $description,
                    'inputSchema' => ['type' => 'object', 'properties' => (object) $properties, 'required' => $required],
                    'annotations' => ['readOnlyHint' => true, 'destructiveHint' => false, 'openWorldHint' => false],
                ];
            }
        }

        return $tools;
    }

    /** @return array{rows:array,truncated:bool,note?:string} */
    public function call(string $name, array $args): array
    {
        if (! self::enabled($name)) {
            throw new ToolException('Инструмент не существует или отключён администратором.');
        }
        $limit = max(1, min(1000, (int) ($args['limit'] ?? 100)));

        [$rows, $note] = match ($name) {
            'list_tables' => [$this->listTables(), null],
            'describe_table' => [$this->describe((string) ($args['table'] ?? '')), null],
            'sales_report' => [$this->sales($args, $limit), $this->trialNote('reg_sales')],
            'receipts_report' => [$this->receipts($args, $limit), $this->trialNote('cat_receipts')],
            'purchases_report' => [$this->purchases($args, $limit), $this->trialNote('reg_purchases')],
            'stock_report' => [$this->stock($args, $limit), $this->trialNote('reg_stock_balances')],
            'find_products' => [$this->products($args, $limit), null],
            'run_select' => [$this->guard->run((string) ($args['sql'] ?? ''), $limit), null],
        };
        $isList = ! in_array($name, ['list_tables', 'describe_table'], true);
        $truncated = $isList && count($rows) > $limit;

        return ['rows' => $truncated ? array_slice($rows, 0, $limit) : $rows, 'truncated' => $truncated] + ($note ? ['note' => $note] : []);
    }

    private function trialNote(string $table): ?string
    {
        $object = SyncObject::where('table_name', $table)->first();

        return $object?->history_done_at ? null : 'Данные неполные: история этой таблицы ещё не загружена, возможна только проба из 100 записей. Не делайте выводов по итогам.';
    }

    private function listTables(): array
    {
        return SyncObject::whereNotNull('table_name')->orderBy('table_name')->get()->map(fn ($o) => [
            'table' => $o->table_name,
            'title' => $o->title,
            'rows' => $o->rows_count,
            'updated_at' => $o->last_success_at?->toDateTimeString(),
            'complete' => $o->history_done_at !== null,
            'line_tables' => array_column($o->map()['lines'] ?? [], 'table'),
        ])->all();
    }

    private function describe(string $table): array
    {
        foreach (config('dalion_objects') as $entity => $map) {
            $found = $map['table'] === $table ? $map : collect($map['lines'] ?? [])->firstWhere('table', $table);
            if (! $found) {
                continue;
            }
            $isLine = $map['table'] !== $table;
            $rows = $isLine
                ? [['column' => 'parent_uuid', 'type' => 'uuid', 'source' => $entity, 'refers_to' => $map['table'].'.uuid'], ['column' => 'line_no', 'type' => 'integer', 'source' => 'LineNumber', 'refers_to' => null]]
                : ($map['kind'] === 'ref' ? [['column' => 'uuid', 'type' => 'uuid', 'source' => 'Ref_Key', 'refers_to' => null], ['column' => 'missing_since', 'type' => 'dateTime', 'source' => 'filled when the record no longer exists in 1C', 'refers_to' => null]] : []);
            if ($map['kind'] === 'balance' && ! $isLine) {
                $rows[] = ['column' => 'snapshot_date', 'type' => 'date', 'source' => 'day of the snapshot', 'refers_to' => null];
            }
            foreach ($found['columns'] as $column => [$field, $type]) {
                $target = $found['refs'][$column] ?? null;
                $rows[] = ['column' => $column, 'type' => $type, 'source' => $field, 'refers_to' => $target ? $target.'.uuid' : null];
            }

            return $rows;
        }

        throw new ToolException('Нет такой таблицы. Список даёт list_tables.');
    }

    private function sales(array $args, int $limit): array
    {
        [$from, $to] = $this->period($args);
        $query = DB::table('reg_sales as f')->where('f.active', true)
            ->where('f.period', '>=', $from)->where('f.period', '<', $to);
        $by = $this->group($query, $args, 'f.period', ['total', 'day', 'month', 'warehouse', 'company', 'product', 'folder']);

        return $this->fetch($query->selectRaw('sum(f.quantity) as quantity, sum(f.amount) as revenue, sum(f.cost) as cost, sum(f.discount_amount) as discount'), $by, 'revenue', $limit, function ($r) {
            $r['profit'] = round($r['revenue'] - $r['cost'], 2);
            $r['margin_percent'] = $r['revenue'] != 0 ? round($r['profit'] / $r['revenue'] * 100, 2) : null;

            return $r;
        });
    }

    private function receipts(array $args, int $limit): array
    {
        [$from, $to] = $this->period($args);
        $query = DB::table('cat_receipts as f')->where('f.is_deleted', false)->whereNull('f.missing_since')
            ->where('f.status', 'Закрыт')->where('f.close_date', '>=', $from)->where('f.close_date', '<', $to);
        $by = $this->group($query, $args, 'f.close_date', ['total', 'day', 'month', 'hour', 'warehouse', 'cashier']);
        $sale = "f.check_type = 'Продажа'";
        $return = "f.check_type = 'Возврат'";

        return $this->fetch($query->selectRaw("sum(case when {$sale} then 1 else 0 end) as receipts, sum(case when {$sale} then f.amount else 0 end) as amount, sum(case when {$return} then 1 else 0 end) as return_receipts, sum(case when {$return} then abs(f.amount) else 0 end) as return_amount"), $by, 'amount', $limit, function ($r) {
            $r['average_receipt'] = $r['receipts'] > 0 ? round($r['amount'] / $r['receipts'], 2) : null;

            return $r;
        });
    }

    private function purchases(array $args, int $limit): array
    {
        [$from, $to] = $this->period($args);
        $query = DB::table('reg_purchases as f')->where('f.active', true)
            ->where('f.period', '>=', $from)->where('f.period', '<', $to);
        $by = $this->group($query, $args, 'f.period', ['total', 'day', 'month', 'warehouse', 'supplier', 'product']);

        return $this->fetch($query->selectRaw('sum(f.quantity) as quantity, sum(f.cost) as cost'), $by, 'cost', $limit);
    }

    private function stock(array $args, int $limit): array
    {
        $date = DB::table('reg_stock_balances')->max('snapshot_date');
        if (! $date) {
            return [];
        }
        $query = DB::table('reg_stock_balances as f')->where('f.snapshot_date', $date);
        if (($args['product'] ?? '') !== '') {
            $query->whereIn('f.product_uuid', $this->like(DB::table('cat_products'), 'name', $args['product'])->select('uuid'));
        }
        $by = $this->group($query, $args, null, ['total', 'warehouse', 'product', 'product_warehouse']);
        if (isset($args['max_quantity'])) {
            $query->havingRaw('sum(f.quantity) <= ?', [(float) $args['max_quantity']]);
        }

        return $this->fetch($query->selectRaw('sum(f.quantity) as quantity'), $by, 'quantity', $limit, fn ($r) => ['snapshot_date' => substr((string) $date, 0, 10)] + $r);
    }

    private function products(array $args, int $limit): array
    {
        $search = trim((string) ($args['search'] ?? ''));
        if ($search === '') {
            throw new ToolException('Укажите search.');
        }

        return DB::table('cat_products as p')->leftJoin('cat_products as g', 'g.uuid', '=', 'p.parent_uuid')
            ->where('p.is_folder', false)
            ->where(fn ($q) => $this->like($q, 'p.name', $search)->when(ctype_digit($search), fn ($q) => $q->orWhere('p.code', (int) $search)))
            ->orderBy('p.name')->limit($limit + 1)
            ->get(['p.uuid', 'p.code', 'p.name', 'g.name as folder', 'p.is_deleted'])->map(fn ($r) => (array) $r)->all();
    }

    private function group($query, array $args, ?string $date, array $allowed): string
    {
        $by = $args['group_by'] ?? 'total';
        if (! in_array($by, $allowed, true)) {
            throw new ToolException('group_by: '.implode(', ', $allowed));
        }
        if (($args['warehouse'] ?? '') !== '') {
            $query->whereIn('f.warehouse_uuid', $this->like(DB::table('cat_warehouses'), 'name', $args['warehouse'])->select('uuid'));
        }
        $text = "cast({$date} as varchar(30))";
        $join = function (string $table, string $alias, string $column) use ($query) {
            $query->leftJoin("{$table} as {$alias}", "{$alias}.uuid", '=', "f.{$column}")
                ->selectRaw("f.{$column} as {$alias}_uuid, max({$alias}.name) as {$alias}")->groupBy("f.{$column}");
        };

        match ($by) {
            'total' => null,
            'day' => $query->selectRaw("substr({$text}, 1, 10) as day")->groupByRaw("substr({$text}, 1, 10)"),
            'month' => $query->selectRaw("substr({$text}, 1, 7) as month")->groupByRaw("substr({$text}, 1, 7)"),
            'hour' => $query->selectRaw("substr({$text}, 12, 2) as hour")->groupByRaw("substr({$text}, 12, 2)"),
            'warehouse' => $join('cat_warehouses', 'warehouse', 'warehouse_uuid'),
            'company' => $join('cat_companies', 'company', 'company_uuid'),
            'product' => $join('cat_products', 'product', 'product_uuid'),
            'cashier' => $join('cat_employees', 'cashier', 'cashier_uuid'),
            'product_warehouse' => [$join('cat_products', 'product', 'product_uuid'), $join('cat_warehouses', 'warehouse', 'warehouse_uuid')],
            'folder' => $query->leftJoin('cat_products as p', 'p.uuid', '=', 'f.product_uuid')
                ->leftJoin('cat_products as g', 'g.uuid', '=', 'p.parent_uuid')
                ->selectRaw('p.parent_uuid as folder_uuid, max(g.name) as folder')->groupBy('p.parent_uuid'),
            'supplier' => $query->leftJoin('cat_contracts as c', 'c.uuid', '=', 'f.contract_uuid')
                ->leftJoin('cat_counterparties as s', 's.uuid', '=', 'c.owner_uuid')
                ->selectRaw('c.owner_uuid as supplier_uuid, max(s.name) as supplier')->groupBy('c.owner_uuid'),
        };

        return $by;
    }

    private function fetch($query, string $by, string $measure, int $limit, ?callable $map = null): array
    {
        in_array($by, ['day', 'month', 'hour'], true) ? $query->orderBy($by) : $query->orderByDesc($measure);

        return $query->limit($limit + 1)->get()->map(function ($row) use ($map) {
            $row = (array) $row;
            foreach ($row as $key => $value) {
                if (is_string($value) && is_numeric($value) && ! in_array($key, ['day', 'month', 'hour'], true)) {
                    $row[$key] = (float) $value;
                }
            }

            return $map ? $map($row) : $row;
        })->all();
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

    private function period(array $args): array
    {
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
}
