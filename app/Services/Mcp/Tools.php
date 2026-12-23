<?php

namespace App\Services\Mcp;

use App\Models\AppSetting;
use App\Models\SyncObject;
use Illuminate\Support\Facades\DB;

/**
 * Analytics tools for Claude. All of them only read cat_*, doc_* and reg_* tables.
 * Nothing here can start a load or change a schedule or a setting.
 */
class Tools
{
    use Filters;

    public const TITLES = [
        'list_tables' => ['Список таблиц', 'Какие данные есть, сколько строк и когда обновлены'],
        'describe_table' => ['Описание таблицы', 'Колонки, русские названия и связи'],
        'sales_report' => ['Отчёт о продажах', 'Выручка, себестоимость, прибыль, маржа'],
        'receipts_report' => ['Отчёт по чекам', 'Число чеков, средний чек и товаров в чеке: по складам, часам, дням недели'],
        'purchases_report' => ['Отчёт о закупках', 'Количество и стоимость закупок'],
        'stock_report' => ['Остатки', 'Последний снимок остатков'],
        'compare_periods' => ['Сравнение периодов', 'Что выросло или упало и почему: цена, количество, новые товары'],
        'stock_health' => ['Состояние остатков', 'Что скоро закончится, что не продаётся, сколько в этом денег'],
        'abc_xyz' => ['ABC/XYZ-анализ', 'Главные товары и стабильность спроса'],
        'basket_report' => ['Состав чеков', 'Какие товары чаще в чеках и что покупают вместе'],
        'supplier_report' => ['Поставщики', 'Закупки, изменение цен, возвраты и прибыль по поставщикам'],
        'catalog_report' => ['Порядок в каталоге', 'Товары без группы, поставщика, штрихкода, цены и дубли'],
        'price_report' => ['Ценовая политика', 'Наценка, цены ниже себестоимости, старые и разные цены'],
        'find_products' => ['Поиск товаров', 'По названию или коду'],
        'run_select' => ['Свободный SELECT', 'Любой запрос только на чтение по таблицам хранилища'],
    ];

    /** Sent with every report, because not every client keeps the server instructions in view. */
    public const ENDING = 'Finish your answer to the user with two sections in the language of the user. "Выводы": 2-5 conclusions, each with a figure from this data. "Предложения": 2-5 concrete actions in order of expected effect, saying what to do, with which goods, supplier or location, and why. Use only figures from the reports, mark assumptions, and mention the note about incomplete data if there is one. You cannot change 1C: the user carries out the actions.';

    public function __construct(private SqlGuard $guard, private Analysis $analysis, private Baskets $baskets, private Suppliers $suppliers, private Catalogue $catalogue) {}

    public static function enabled(string $tool): bool
    {
        return isset(self::TITLES[$tool]) && AppSetting::get('mcp_tool_'.$tool, '1') === '1';
    }

    public function definitions(): array
    {
        $period = [
            'period' => ['type' => 'string', 'enum' => array_keys(self::$periods), 'description' => 'Named period. Use it, or date_from with date_to. this_* ends today'],
            'date_from' => ['type' => 'string', 'description' => 'First day, YYYY-MM-DD'],
            'date_to' => ['type' => 'string', 'description' => 'Last day inclusive, YYYY-MM-DD'],
        ];
        $limit = ['limit' => ['type' => 'integer', 'description' => 'Maximum rows, 1-1000. Default 100']];
        $warehouse = ['warehouse' => ['type' => 'string', 'description' => 'Part of a warehouse name']];
        $compare = ['compare_with' => ['type' => 'string', 'enum' => self::$compareWith, 'description' => 'Earlier period to compare with. A named period picks the natural one: a week with the previous week, 1-23 December with 1-23 November. Dates default to previous_period, the same number of days just before']];
        $product = ['product' => ['type' => 'string', 'description' => 'Part of a product name']];
        $group = fn (array $values) => ['group_by' => ['type' => 'string', 'enum' => $values, 'description' => 'How to group rows. Default total']];

        $all = [
            'list_tables' => ['List warehouse tables with row counts, last update and load state. Call this first to see how fresh the data is and whether a table holds only a 100-row trial load.', [], []],
            'describe_table' => ['Columns of a warehouse table with their 1C field names, and its relations to other tables.', ['table' => ['type' => 'string']], ['table']],
            'sales_report' => ['Net sales from the 1C sales register: quantity, revenue, cost, profit, margin %. Returns are already subtracted.', $period + $group(['total', 'day', 'month', 'warehouse', 'company', 'product', 'folder']) + $warehouse + $limit, []],
            'receipts_report' => ['Closed till sale receipts: count, total amount, average receipt, different products and units per receipt. Return receipts are counted separately. weekday also gives the average per calendar day.', $period + $group(['total', 'day', 'month', 'weekday', 'hour', 'warehouse', 'warehouse_hour', 'cashier']) + $warehouse + $limit, []],
            'purchases_report' => ['Net purchases from the 1C purchases register: quantity and cost.', $period + $group(['total', 'day', 'month', 'warehouse', 'supplier', 'product']) + $warehouse + $limit, []],
            'stock_report' => ['Stock quantity from the latest daily snapshot.', $group(['total', 'warehouse', 'product', 'product_warehouse']) + $warehouse + ['product' => ['type' => 'string', 'description' => 'Part of a product name'], 'max_quantity' => ['type' => 'number', 'description' => 'Only rows with quantity at or below this value']] + $limit, []],
            'compare_periods' => ['Compare net sales with an earlier period and explain the revenue change: volume_effect (quantity at old prices), price_effect, new_products, lost_products, other_effect; they add up to revenue_change. unit_cost_effect shows how changed unit costs moved profit. Sorted by the size of the change.', $period + $compare + $group(Analysis::COMPARE_BY) + $warehouse + $limit, []],
            'stock_health' => ['Latest stock against recent sales. Statuses: negative (accounting error), out_of_stock (sold recently, none left), runs_out, no_sales, overstock, ok. The summary covers all statuses. stock_value is an estimate at unit cost. Sales speed is understated for goods that were out of stock during the window; check last_purchase before calling a no_sales product dead, it may be new.', [
                'status' => ['type' => 'string', 'enum' => ['all', ...Analysis::STOCK_STATUSES], 'description' => 'Only rows with this status. Default all'],
                'group_by' => ['type' => 'string', 'enum' => ['product', 'product_warehouse'], 'description' => 'Default product'],
                'sales_days' => ['type' => 'integer', 'description' => 'Days of sales used for the speed, 7-365. Default 30'],
                'runs_out_days' => ['type' => 'integer', 'description' => 'runs_out when stock lasts this many days or fewer. Default 14'],
                'overstock_days' => ['type' => 'integer', 'description' => 'overstock when stock lasts longer. Default 90'],
            ] + $warehouse + $limit, []],
            'abc_xyz' => ['Classify products. ABC by share of profit or revenue: A first 80%, B next 15%, C the rest. XYZ by variation of weekly quantity: X up to 0.25 (stable), Y up to 0.5, Z above. Needs at least 4 weeks for XYZ; 12 or more are better. The summary has totals for every class.', $period + ['metric' => ['type' => 'string', 'enum' => ['profit', 'revenue'], 'description' => 'Default profit'], 'class' => ['type' => 'string', 'description' => 'Only this class: A, X or a pair such as AX']] + $warehouse + $limit, []],
            'basket_report' => ['What is inside sale receipts. mode products: in how many receipts each product appears. mode pairs: products bought together (at least 2 receipts, among the 200 most frequent products; up to 93 days); lift above 1 means more often than by chance.', $period + ['mode' => ['type' => 'string', 'enum' => ['products', 'pairs'], 'description' => 'Default products']] + $product + $warehouse + $limit, []],
            'supplier_report' => ['Suppliers: purchases, returns, change of purchase prices for the same goods against the earlier period, and revenue, profit and margin on their goods. estimated_percent is the share of revenue whose supplier was taken from the product card, not from the incoming document. With product: compares purchase prices of matching products between suppliers.', $period + $compare + $product + $warehouse + $limit, []],
            'catalog_report' => ['Problems in product cards. The summary counts every problem; null means it could not be checked.', ['problem' => ['type' => 'string', 'enum' => ['all', ...array_keys(Catalogue::PROBLEMS)], 'description' => 'Only products with this problem. Default all']] + $limit, []],
            'price_report' => ['Current selling prices by price category with unit cost, markup and previous price; purchase price categories are left out. Views: below_cost, low_markup, stale (not changed for long), no_cost, different_prices (one product, different prices between categories). Best sellers first.', [
                'view' => ['type' => 'string', 'enum' => ['all', ...Catalogue::PRICE_PROBLEMS, 'different_prices'], 'description' => 'Default all'],
                'price_category' => ['type' => 'string', 'description' => 'Part of a price category name'],
                'low_markup_percent' => ['type' => 'integer', 'description' => 'Markup below this is low. Default 10'],
                'stale_days' => ['type' => 'integer', 'description' => 'Default 180'],
            ] + $product + $limit, []],
            'find_products' => ['Find products by part of the name or by code.', ['search' => ['type' => 'string']] + $limit, ['search']],
            'run_select' => ['Run one read-only SELECT over warehouse tables (cat_*, doc_*, reg_*). SQL dialect: '.DB::getDriverName().'. Double quotes are for names, single quotes for text; no backslashes. Check columns with describe_table first.', ['sql' => ['type' => 'string']] + $limit, ['sql']],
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

    /** @return array{rows:array,truncated:bool,summary?:array,note?:string,report_ending?:string} */
    public function call(string $name, array $args): array
    {
        if (! self::enabled($name)) {
            throw new ToolException('Инструмент не существует или отключён администратором.');
        }
        $limit = max(1, min(1000, (int) ($args['limit'] ?? 100)));

        [$rows, $note, $summary] = match ($name) {
            'list_tables' => [$this->listTables(), null],
            'describe_table' => [$this->describe((string) ($args['table'] ?? '')), null],
            'sales_report' => [$this->sales($args, $limit), $this->trialNote('reg_sales')],
            'receipts_report' => [$this->receipts($args, $limit), $this->trialNote('cat_receipts')],
            'purchases_report' => [$this->purchases($args, $limit), $this->trialNote('reg_purchases')],
            'stock_report' => [$this->stock($args, $limit), $this->trialNote('reg_stock_balances')],
            'compare_periods' => $this->analysis->comparePeriods($args, $limit),
            'stock_health' => $this->analysis->stockHealth($args, $limit),
            'abc_xyz' => $this->analysis->abcXyz($args, $limit),
            'basket_report' => $this->baskets->report($args, $limit),
            'supplier_report' => $this->suppliers->report($args, $limit),
            'catalog_report' => $this->catalogue->catalog($args, $limit),
            'price_report' => $this->catalogue->prices($args, $limit),
            'find_products' => [$this->products($args, $limit), null],
            'run_select' => [$this->guard->run((string) ($args['sql'] ?? ''), $limit), null],
        } + [2 => []];
        if (in_array($name, ['sales_report', 'receipts_report', 'purchases_report', 'basket_report'], true)) {
            $summary = ['period' => $this->days(...$this->period($args))] + $summary;
        }
        $isList = ! in_array($name, ['list_tables', 'describe_table'], true);
        $truncated = $isList && count($rows) > $limit;

        return ['rows' => $truncated ? array_slice($rows, 0, $limit) : $rows, 'truncated' => $truncated] + ($summary ? ['summary' => $summary] : []) + ($note ? ['note' => $note] : [])
            + (in_array($name, ['list_tables', 'describe_table', 'find_products'], true) ? [] : ['report_ending' => self::ENDING]);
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
        $by = $this->group($query, $args, 'f.close_date', ['total', 'day', 'month', 'weekday', 'hour', 'warehouse', 'warehouse_hour', 'cashier']);
        $inside = $this->insideReceipts($args);
        $sale = "f.check_type = 'Продажа'";
        $return = "f.check_type = 'Возврат'";

        return $this->fetch($query->selectRaw("sum(case when {$sale} then 1 else 0 end) as receipts, sum(case when {$sale} then f.amount else 0 end) as amount, sum(case when {$return} then 1 else 0 end) as return_receipts, sum(case when {$return} then abs(f.amount) else 0 end) as return_amount, count(distinct substr({$this->text('f.close_date')}, 1, 10)) as days"), $by, 'amount', $limit, function ($r) use ($by, $inside) {
            [$positions, $units] = $inside[$this->groupKey($r)] ?? [0, 0];
            $r['average_receipt'] = $r['receipts'] > 0 ? round($r['amount'] / $r['receipts'], 2) : null;
            $r['products_per_receipt'] = $r['receipts'] > 0 ? round($positions / $r['receipts'], 2) : null;
            $r['units_per_receipt'] = $r['receipts'] > 0 ? round($units / $r['receipts'], 2) : null;
            if ($by === 'weekday') {
                $r['receipts_per_day'] = round($r['receipts'] / $r['days'], 1);
                $r['amount_per_day'] = round($r['amount'] / $r['days'], 2);
                $r['weekday'] = [1 => 'Понедельник', 'Вторник', 'Среда', 'Четверг', 'Пятница', 'Суббота', 'Воскресенье'][(int) $r['weekday']];
            } else {
                unset($r['days']);
            }

            return $r;
        });
    }

    /** Different products and units in sale receipts, by the same groups as the report. */
    private function insideReceipts(array $args): array
    {
        $query = $this->baskets->sales(array_diff_key($args, ['warehouse' => 1]))->joinSub($this->baskets->lines($args), 'b', 'b.receipt_uuid', '=', 'f.uuid');
        $this->group($query, $args, 'f.close_date', ['total', 'day', 'month', 'weekday', 'hour', 'warehouse', 'warehouse_hour', 'cashier']);
        $found = [];
        foreach ($query->selectRaw('count(*) as positions, sum(b.quantity) as units')->get() as $r) {
            $found[$this->groupKey((array) $r)] = [(int) $r->positions, (float) $r->units];
        }

        return $found;
    }

    private function groupKey(array $row): string
    {
        return implode('|', array_map(fn ($k) => (string) ($row[$k] ?? ''), ['day', 'month', 'weekday', 'hour', 'warehouse_uuid', 'cashier_uuid']));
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
        $this->onlyWarehouse($query, $args);
        $text = $this->text((string) $date);
        $join = function (string $table, string $alias, string $column) use ($query) {
            $query->leftJoin("{$table} as {$alias}", "{$alias}.uuid", '=', "f.{$column}")
                ->selectRaw("f.{$column} as {$alias}_uuid, max({$alias}.name) as {$alias}")->groupBy("f.{$column}");
        };

        $weekday = '(('.match (DB::getDriverName()) {
            'sqlite' => "cast(strftime('%w', {$date}) as integer)",
            'pgsql' => "cast(extract(dow from {$date}) as integer)",
            default => "(dayofweek({$date}) - 1)",
        }.' + 6) % 7) + 1'; // Monday is 1

        match ($by) {
            'total' => null,
            'weekday' => $query->selectRaw("{$weekday} as weekday")->groupByRaw($weekday),
            'warehouse_hour' => [$join('cat_warehouses', 'warehouse', 'warehouse_uuid'), $query->selectRaw("substr({$text}, 12, 2) as hour")->groupByRaw("substr({$text}, 12, 2)")],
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
        in_array($by, ['day', 'month', 'hour', 'weekday'], true) ? $query->orderBy($by) : $query->orderByDesc($measure);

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
}
