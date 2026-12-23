<?php

namespace App\Services\Mcp;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Tools that explain the figures: what changed, what to do with stock, which products matter. */
class Analysis
{
    use Filters;

    public const COMPARE_BY = ['total', 'warehouse', 'company', 'folder', 'product'];

    public const STOCK_STATUSES = ['negative', 'out_of_stock', 'runs_out', 'no_sales', 'overstock', 'ok'];

    /** @return array{0:array,1:?string,2:array} rows, note, summary */
    public function comparePeriods(array $args, int $limit): array
    {
        [$from, $to] = $this->period($args);
        $by = $this->choice($args, 'group_by', self::COMPARE_BY);
        [$oldFrom, $oldTo] = $this->comparison($args, $from, $to);

        $key = ['total' => null, 'warehouse' => 'f.warehouse_uuid', 'company' => 'f.company_uuid', 'folder' => 'p.parent_uuid', 'product' => 'f.product_uuid'][$by];
        $load = function (string $from, string $to) use ($args, $by, $key) {
            $query = $this->salesQuery($args, $from, $to)
                ->selectRaw('f.product_uuid as product, sum(f.quantity) as quantity, sum(f.amount) as revenue, sum(f.cost) as cost')->groupBy('f.product_uuid');
            if ($by === 'folder') {
                $query->leftJoin('cat_products as p', 'p.uuid', '=', 'f.product_uuid');
            }
            if ($key) {
                $query->selectRaw("{$key} as grp")->groupBy($key);
            }
            $found = [];
            foreach ($query->get() as $r) {
                $found[(string) ($r->grp ?? '')][(string) $r->product] = [(float) $r->quantity, (float) $r->revenue, (float) $r->cost];
            }

            return $found;
        };
        $new = $load($from, $to);
        $old = $load($oldFrom, $oldTo);

        $rows = [];
        foreach (array_unique(array_merge(array_keys($new), array_keys($old))) as $group) {
            $rows[] = ['group' => (string) $group] + $this->change($new[$group] ?? [], $old[$group] ?? []);
        }
        usort($rows, fn ($a, $b) => abs($b['revenue_change']) <=> abs($a['revenue_change']));
        $rows = array_slice($rows, 0, $limit + 1);

        if ($by !== 'total') {
            $table = ['warehouse' => 'cat_warehouses', 'company' => 'cat_companies'][$by] ?? 'cat_products';
            $names = $this->names($table, array_column($rows, 'group'));
        }
        $rows = array_map(function ($row) use ($by, &$names) {
            $group = $row['group'];
            unset($row['group']);

            return $by === 'total' ? $row : [$by.'_uuid' => $group ?: null, $by => $names[$group] ?? null] + $row;
        }, $rows);

        $note = $this->notes([
            $this->trialNote('reg_sales'),
            $this->historyNote('reg_sales', $oldFrom),
            $to > today()->toDateTimeString() ? 'Период включает сегодняшний неполный день, поэтому текущий результат немного занижен.' : null,
        ]);

        return [$rows, $note, ['current' => $this->days($from, $to), 'previous' => $this->days($oldFrom, $oldTo)]];
    }

    /** @return array{0:array,1:?string,2:array} rows, note, summary */
    public function stockHealth(array $args, int $limit): array
    {
        $status = $this->choice($args, 'status', ['all', ...self::STOCK_STATUSES]);
        $byWarehouse = $this->choice($args, 'group_by', ['product', 'product_warehouse']) === 'product_warehouse';
        $days = $this->number($args, 'sales_days', 30, 7, 365);
        $soon = $this->number($args, 'runs_out_days', 14, 1, 365);
        $long = $this->number($args, 'overstock_days', 90, 2, 3650);
        if ($long <= $soon) {
            throw new ToolException('overstock_days должно быть больше runs_out_days.');
        }

        $latest = DB::table('reg_stock_balances')->max('snapshot_date');
        if (! $latest) {
            return [[], 'Остатки ещё не загружены.', []];
        }
        $snapshot = Carbon::parse($latest)->startOfDay();
        // Whole days before the snapshot: the snapshot day itself may be unfinished.
        $from = $snapshot->copy()->subDays($days)->toDateTimeString();
        $keys = $byWarehouse ? ['f.product_uuid', 'f.warehouse_uuid'] : ['f.product_uuid'];
        $id = fn ($r) => $r->product_uuid.'|'.($r->warehouse_uuid ?? '');

        $items = [];
        $stock = DB::table('reg_stock_balances as f')->where('f.snapshot_date', $latest);
        $this->onlyWarehouse($stock, $args);
        foreach ($stock->select($keys)->selectRaw('sum(f.quantity) as quantity')->groupBy($keys)->get() as $r) {
            $items[$id($r)]['stock'] = (float) $r->quantity;
        }
        $sold = $this->salesQuery($args, $from, $snapshot->toDateTimeString())->select($keys)
            ->selectRaw('sum(f.quantity) as quantity, sum(f.amount) as revenue, sum(f.cost) as cost')->groupBy($keys)->get();
        foreach ($sold as $r) {
            $items[$id($r)]['sold'] = [(float) $r->quantity, (float) $r->revenue, (float) $r->cost];
        }
        $lastSale = [];
        $sales = DB::table('reg_sales as f')->where('f.active', true)->where('f.quantity', '>', 0);
        $this->onlyWarehouse($sales, $args);
        foreach ($sales->select($keys)->selectRaw('max(f.period) as last')->groupBy($keys)->get() as $r) {
            $lastSale[$id($r)] = substr((string) $r->last, 0, 10);
        }
        // Goods often arrive at a central warehouse, so purchases are not split by warehouse.
        $bought = DB::table('reg_purchases')->where('active', true)->where('quantity', '>', 0)->groupBy('product_uuid')
            ->selectRaw('product_uuid, sum(quantity) as quantity, sum(cost) as cost, max(period) as last')->get()->keyBy('product_uuid');
        $products = DB::table('cat_products')->get(['uuid', 'code', 'name', 'service', 'is_archived', 'is_deleted'])->keyBy('uuid');

        $rows = [];
        $summary = array_fill_keys(self::STOCK_STATUSES, ['positions' => 0, 'stock_value' => 0.0]);
        foreach ($items as $key => $item) {
            [$uuid, $warehouse] = explode('|', $key);
            $product = $products[$uuid] ?? null;
            if ($product?->service) {
                continue;
            }
            $quantity = round($item['stock'] ?? 0, 3);
            [$soldQuantity, $revenue, $cost] = $item['sold'] ?? [0.0, 0.0, 0.0];
            $perDay = max(0, $soldQuantity) / $days;
            $left = $perDay > 0 && $quantity > 0 ? $quantity / $perDay : null;
            $is = match (true) {
                $quantity < 0 => 'negative',
                $quantity == 0 => $perDay > 0 && ! $product?->is_archived && ! $product?->is_deleted ? 'out_of_stock' : null,
                $left === null => 'no_sales',
                $left <= $soon => 'runs_out',
                $left > $long => 'overstock',
                default => 'ok',
            };
            if (! $is) {
                continue;
            }
            $purchase = $bought[$uuid] ?? null;
            $unitCost = match (true) {
                $soldQuantity > 0 && $cost > 0 => $cost / $soldQuantity,
                $purchase && $purchase->cost > 0 => $purchase->cost / $purchase->quantity,
                default => null,
            };
            $value = $unitCost === null ? null : round(max(0, $quantity) * $unitCost, 2);
            $summary[$is]['positions']++;
            $summary[$is]['stock_value'] = round($summary[$is]['stock_value'] + ($value ?? 0), 2);
            if ($status !== 'all' && $status !== $is) {
                continue;
            }
            $rows[] = ['product_uuid' => $uuid, 'code' => $product?->code, 'product' => $product?->name]
                + ($byWarehouse ? ['warehouse_uuid' => $warehouse] : [])
                + [
                    'status' => $is,
                    'stock' => $quantity,
                    'sold_per_day' => round($perDay, 3),
                    'days_left' => $left === null ? null : round($left, 1),
                    'revenue_per_day' => round($revenue / $days, 2),
                    'stock_value' => $value,
                    'last_sale' => $lastSale[$key] ?? null,
                    'last_purchase' => $purchase ? substr((string) $purchase->last, 0, 10) : null,
                ];
        }

        // Shortages: the best sellers first. Surplus: the most money first.
        $order = array_flip(self::STOCK_STATUSES);
        $weight = fn ($r) => in_array($r['status'], ['no_sales', 'overstock'], true) ? ($r['stock_value'] ?? 0) : $r['revenue_per_day'];
        usort($rows, fn ($a, $b) => [$order[$a['status']], $weight($b)] <=> [$order[$b['status']], $weight($a)]);
        $rows = array_slice($rows, 0, $limit + 1);
        if ($byWarehouse) {
            $names = $this->names('cat_warehouses', array_column($rows, 'warehouse_uuid'));
            $rows = array_map(fn ($r) => array_merge($r, ['warehouse' => $names[$r['warehouse_uuid']] ?? null]), $rows);
        }

        $note = $this->notes([
            $this->trialNote('reg_stock_balances'),
            $this->trialNote('reg_sales'),
            $this->trialNote('reg_purchases'),
            $this->historyNote('reg_sales', $from),
            $snapshot->lt(today()->subDay()) ? 'Снимок остатков устарел: '.$snapshot->toDateString().'.' : null,
        ]);

        return [$rows, $note, ['snapshot_date' => $snapshot->toDateString(), 'sales_days' => $days, 'statuses' => $summary]];
    }

    /** @return array{0:array,1:?string,2:array} rows, note, summary */
    public function abcXyz(array $args, int $limit): array
    {
        [$from, $to] = $this->period($args);
        $metric = $this->choice($args, 'metric', ['profit', 'revenue']);
        $class = strtoupper(trim((string) ($args['class'] ?? '')));
        if ($class !== '' && ! preg_match('/^(?:[ABC][XYZ]?|[XYZ])$/', $class)) {
            throw new ToolException('class: A, B, C, X, Y, Z или пара, например AX.');
        }
        $start = Carbon::parse($from);
        $length = (int) round($start->diffInDays(Carbon::parse($to)));
        if ($length > 731) {
            throw new ToolException('Период не длиннее двух лет.');
        }

        $rows = $this->salesQuery($args, $from, $to)->groupBy('f.product_uuid')
            ->selectRaw('f.product_uuid, sum(f.quantity) as quantity, sum(f.amount) as revenue, sum(f.cost) as cost')->get()
            ->map(fn ($r) => [
                'product_uuid' => (string) $r->product_uuid,
                'quantity' => round((float) $r->quantity, 3),
                'revenue' => round((float) $r->revenue, 2),
                'profit' => round((float) $r->revenue - (float) $r->cost, 2),
            ])->all();

        // Demand is measured over whole weeks; an unfinished last week would look like a fall.
        $weeks = intdiv($length, 7);
        $weekly = [];
        for ($i = 0; $weeks >= 4 && $i < $weeks; $i++) {
            $week = $this->salesQuery($args, $start->copy()->addWeeks($i)->toDateTimeString(), $start->copy()->addWeeks($i + 1)->toDateTimeString())
                ->groupBy('f.product_uuid')->selectRaw('f.product_uuid, sum(f.quantity) as quantity')->get();
            foreach ($week as $r) {
                $weekly[(string) $r->product_uuid][] = (float) $r->quantity;
            }
        }

        usort($rows, fn ($a, $b) => $b[$metric] <=> $a[$metric]);
        $total = array_sum(array_map(fn ($r) => max(0, $r[$metric]), $rows));
        $before = 0.0;
        $summary = [];
        $found = [];
        foreach ($rows as $row) {
            $value = max(0, $row[$metric]);
            // The product that crosses the border still belongs to the higher class.
            $abc = match (true) {
                $value <= 0 => 'C',
                $before < $total * 0.8 => 'A',
                $before < $total * 0.95 => 'B',
                default => 'C',
            };
            $before += $value;
            $variation = $weeks >= 4 ? $this->variation($weekly[$row['product_uuid']] ?? [], $weeks) : null;
            $xyz = match (true) {
                $weeks < 4 => '',
                $variation === null => 'Z',
                $variation <= 0.25 => 'X',
                $variation <= 0.5 => 'Y',
                default => 'Z',
            };
            $sum = $summary[$abc.$xyz] ?? ['products' => 0, 'revenue' => 0, 'profit' => 0];
            $summary[$abc.$xyz] = [
                'products' => $sum['products'] + 1,
                'revenue' => round($sum['revenue'] + $row['revenue'], 2),
                'profit' => round($sum['profit'] + $row['profit'], 2),
            ];
            if ($class === '' || $class === $abc.$xyz || $class === $abc || $class === $xyz) {
                $found[] = $row + [
                    'class' => $abc.$xyz,
                    'share_percent' => $total > 0 ? round($value / $total * 100, 2) : null,
                    'variation' => $variation === null ? null : round($variation, 3),
                    'weeks_with_sales' => count(array_filter($weekly[$row['product_uuid']] ?? [], fn ($q) => $q > 0)),
                ];
            }
        }
        ksort($summary);
        $found = array_slice($found, 0, $limit + 1);
        $names = $this->names('cat_products', array_column($found, 'product_uuid'));
        $found = array_map(fn ($r) => ['product_uuid' => $r['product_uuid'], 'product' => $names[$r['product_uuid']] ?? null] + $r, $found);

        $note = $this->notes([
            $this->trialNote('reg_sales'),
            $this->historyNote('reg_sales', $from),
            $weeks < 4 ? 'Период короче 4 недель: класс XYZ не рассчитан.' : null,
        ]);

        return [$found, $note, ['period' => $this->days($from, $to), 'metric' => $metric, 'weeks' => $weeks, 'classes' => (object) $summary]];
    }

    /**
     * Splits the revenue change by product. volume + price + new + lost + other = revenue_change.
     *
     * @param  array<string,array{0:float,1:float,2:float}>  $new
     * @param  array<string,array{0:float,1:float,2:float}>  $old
     */
    private function change(array $new, array $old): array
    {
        $effect = array_fill_keys(['volume_effect', 'price_effect', 'new_products', 'lost_products', 'other_effect', 'unit_cost_effect'], 0.0);
        foreach (array_unique(array_merge(array_keys($new), array_keys($old))) as $product) {
            [$q1, $r1, $c1] = $new[$product] ?? [0.0, 0.0, 0.0];
            [$q0, $r0, $c0] = $old[$product] ?? [0.0, 0.0, 0.0];
            if (! isset($old[$product])) {
                $effect['new_products'] += $r1;
            } elseif (! isset($new[$product])) {
                $effect['lost_products'] -= $r0;
            } elseif ($q0 > 0 && $q1 > 0) {
                $effect['volume_effect'] += ($q1 - $q0) * $r0 / $q0;
                $effect['price_effect'] += $r1 - $q1 * $r0 / $q0;
                $effect['unit_cost_effect'] -= $c1 - $q1 * $c0 / $q0;
            } else {
                $effect['other_effect'] += $r1 - $r0; // only returns in one of the periods
            }
        }
        $sum = fn (array $rows, int $i) => (float) array_sum(array_column($rows, $i));
        [$r1, $r0] = [$sum($new, 1), $sum($old, 1)];
        [$p1, $p0] = [$r1 - $sum($new, 2), $r0 - $sum($old, 2)];
        $margin = fn (float $profit, float $revenue) => $revenue > 0 ? round($profit / $revenue * 100, 2) : null;
        [$m1, $m0] = [$margin($p1, $r1), $margin($p0, $r0)];

        return [
            'revenue' => round($r1, 2),
            'revenue_before' => round($r0, 2),
            'revenue_change' => round($r1 - $r0, 2),
            'revenue_change_percent' => $r0 > 0 ? round(($r1 - $r0) / $r0 * 100, 2) : null,
            'profit' => round($p1, 2),
            'profit_before' => round($p0, 2),
            'profit_change' => round($p1 - $p0, 2),
            'margin_percent' => $m1,
            'margin_percent_before' => $m0,
            'quantity' => round($sum($new, 0), 3),
            'quantity_before' => round($sum($old, 0), 3),
        ] + array_map(fn ($v) => round($v, 2), $effect);
    }

    /** Standard deviation divided by the mean; weeks without sales count as zero. */
    private function variation(array $quantities, int $weeks): ?float
    {
        $mean = array_sum($quantities) / $weeks;
        if ($mean <= 0) {
            return null;
        }
        $squares = array_sum(array_map(fn ($q) => ($q - $mean) ** 2, $quantities)) + ($weeks - count($quantities)) * $mean ** 2;

        return sqrt($squares / $weeks) / $mean;
    }
}
