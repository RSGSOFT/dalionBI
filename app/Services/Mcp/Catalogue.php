<?php

namespace App\Services\Mcp;

use Illuminate\Support\Facades\DB;

/** Order in the product catalogue and in prices. */
class Catalogue
{
    use Filters;

    /** Problem => the table without which it cannot be judged. */
    public const PROBLEMS = [
        'no_folder' => null, 'no_supplier' => null, 'no_barcode' => 'reg_barcodes', 'no_price' => 'reg_prices',
        'duplicate_name' => null, 'duplicate_barcode' => 'reg_barcodes', 'archived_with_stock' => 'reg_stock_balances',
    ];

    public const PRICE_PROBLEMS = ['below_cost', 'low_markup', 'stale', 'no_cost'];

    /** @return array{0:array,1:?string,2:array} rows, note, summary */
    public function catalog(array $args, int $limit): array
    {
        $wanted = $this->choice($args, 'problem', ['all', ...array_keys(self::PROBLEMS)]);
        $stock = $this->stock();
        $priced = DB::table('reg_prices')->where('active', true)->where('price', '>', 0)->distinct()->pluck('product_uuid')->flip();
        $codes = $owners = [];
        foreach (DB::table('reg_barcodes')->where('not_used', false)->whereNotNull('product_uuid')->select('product_uuid', 'barcode')->cursor() as $b) {
            $codes[$b->product_uuid] = true;
            $owners[(string) $b->barcode][$b->product_uuid] = true;
        }
        $shared = [];
        foreach ($owners as $code => $uuids) {
            if ($code !== '' && count($uuids) > 1) {
                foreach (array_keys($uuids) as $uuid) {
                    $shared[$uuid] = (string) $code;
                }
            }
        }
        unset($owners);

        $products = DB::table('cat_products')->where('is_folder', false)->where('is_deleted', false)->whereNull('missing_since')
            ->get(['uuid', 'code', 'name', 'parent_uuid', 'main_supplier_uuid', 'service', 'is_archived']);
        $clean = fn ($name) => preg_replace('/\s+/u', ' ', trim(mb_strtolower((string) $name)));
        $sameName = $products->filter(fn ($p) => ! $p->is_archived)->countBy(fn ($p) => $clean($p->name));

        $unknown = array_keys(array_filter(self::PROBLEMS, fn ($table) => $table && ! $this->loaded($table)));
        $summary = array_fill_keys(array_keys(self::PROBLEMS), 0);
        $rows = [];
        foreach ($products as $p) {
            $left = $stock[$p->uuid] ?? 0.0;
            $has = $p->is_archived ? ['archived_with_stock' => $left > 0] : [
                'no_folder' => $p->parent_uuid === null,
                'no_supplier' => ! $p->service && $p->main_supplier_uuid === null,
                'no_barcode' => ! $p->service && ! isset($codes[$p->uuid]),
                'no_price' => ! isset($priced[$p->uuid]),
                'duplicate_name' => $sameName[$clean($p->name)] > 1,
                'duplicate_barcode' => isset($shared[$p->uuid]),
            ];
            $problems = array_values(array_diff(array_keys(array_filter($has)), $unknown));
            foreach ($problems as $problem) {
                $summary[$problem]++;
            }
            if ($problems && ($wanted === 'all' || in_array($wanted, $problems, true))) {
                $rows[] = ['product_uuid' => $p->uuid, 'code' => $p->code, 'product' => $p->name, 'problems' => $problems, 'stock' => $left]
                    + (in_array('duplicate_barcode', $problems, true) ? ['shared_barcode' => $shared[$p->uuid]] : []);
            }
        }
        foreach ($unknown as $problem) {
            $summary[$problem] = null;
        }
        // Duplicates side by side; elsewhere goods in stock come first, they matter most.
        usort($rows, match ($wanted) {
            'duplicate_name' => fn ($a, $b) => $clean($a['product']) <=> $clean($b['product']),
            'duplicate_barcode' => fn ($a, $b) => $a['shared_barcode'] <=> $b['shared_barcode'],
            default => fn ($a, $b) => [$b['stock'] > 0, count($b['problems']), $b['stock']] <=> [$a['stock'] > 0, count($a['problems']), $a['stock']],
        });

        return [array_slice($rows, 0, $limit + 1), $this->notes([
            $this->trialNote('cat_products'),
            $unknown ? 'Не проверено, нужные таблицы не загружены полностью: '.implode(', ', $unknown).'.' : null,
            in_array('no_price', $unknown, true) ? null : $this->oldPrices(),
        ]), ['products' => $products->count(), 'problems' => $summary]];
    }

    /** @return array{0:array,1:?string,2:array} rows, note, summary */
    public function prices(array $args, int $limit): array
    {
        $view = $this->choice($args, 'view', ['all', ...self::PRICE_PROBLEMS, 'different_prices']);
        $low = $this->number($args, 'low_markup_percent', 10, 0, 1000);
        $stale = $this->number($args, 'stale_days', 180, 1, 3650);
        $staleBefore = today()->subDays($stale)->toDateString();

        // Purchase prices are kept in the same register under their own categories.
        $purchase = DB::table('cat_stores')->whereNotNull('purchase_price_category_uuid')->pluck('purchase_price_category_uuid')->flip();
        $categories = DB::table('cat_price_categories')->where('is_deleted', false)->where('is_folder', false)
            ->when(($args['price_category'] ?? '') !== '', fn ($q) => $this->like($q, 'name', (string) $args['price_category']))
            ->get(['uuid', 'name', 'price_currency_uuid'])->reject(fn ($c) => isset($purchase[$c->uuid]))->keyBy('uuid');
        $places = $this->places();
        $products = DB::table('cat_products')->where('is_folder', false)->where('is_deleted', false)->whereNull('missing_since')
            ->where(fn ($q) => $q->where('is_archived', false)->orWhereNull('is_archived'))
            ->when(($args['product'] ?? '') !== '', fn ($q) => $this->like($q, 'name', (string) $args['product']))->pluck('name', 'uuid');
        $costs = $this->unitCosts();
        $revenue = DB::table('reg_sales')->where('active', true)->where('period', '>=', today()->subDays(30)->toDateTimeString())
            ->groupBy('product_uuid')->selectRaw('product_uuid, sum(amount) as amount')->pluck('amount', 'product_uuid');

        $ranked = DB::table('reg_prices')->where('active', true)->where('period', '<=', now()->toDateTimeString())->whereNotNull('product_uuid')
            ->selectRaw('product_uuid, characteristic_uuid, price_category_uuid, price, period, row_number() over (partition by product_uuid, characteristic_uuid, price_category_uuid order by period desc, id desc) as place');
        $current = $before = [];
        foreach (DB::query()->fromSub($ranked, 'r')->where('place', '<=', 2)->orderBy('place')->cursor() as $r) {
            if (! isset($products[$r->product_uuid], $categories[$r->price_category_uuid])) {
                continue;
            }
            $key = $r->product_uuid.'|'.$r->characteristic_uuid.'|'.$r->price_category_uuid;
            $r->place == 1 ? $current[$key] = $r : $before[$key] = (float) $r->price;
        }

        $rows = $summary = $byProduct = [];
        foreach ($current as $key => $r) {
            $price = (float) $r->price;
            if ($price <= 0) {
                continue; // the price was withdrawn
            }
            $category = $categories[$r->price_category_uuid];
            $cost = $costs[$r->product_uuid] ?? null;
            $markup = $cost ? round(($price / $cost - 1) * 100, 2) : null;
            $changed = substr((string) $r->period, 0, 10);
            $problems = array_keys(array_filter([
                'below_cost' => $cost && $price < $cost,
                'low_markup' => $cost && $price >= $cost && $markup < $low,
                'stale' => $changed < $staleBefore,
                'no_cost' => ! $cost,
            ]));
            $s = &$summary[$category->name];
            $s ??= ['prices' => 0] + array_fill_keys(self::PRICE_PROBLEMS, 0) + ['markups' => []];
            $s['prices']++;
            foreach ($problems as $problem) {
                $s[$problem]++;
            }
            if ($markup !== null) {
                $s['markups'][] = $markup;
            }
            unset($s);

            $byProduct[$r->product_uuid.'|'.$r->characteristic_uuid][$category->name] = $price;
            if ($view === 'all' || in_array($view, $problems, true)) {
                $rows[] = [
                    'product_uuid' => $r->product_uuid, 'product' => $products[$r->product_uuid], 'characteristic_uuid' => $r->characteristic_uuid,
                    'price_category' => $category->name, 'warehouses' => $places[$r->price_category_uuid] ?? [],
                    'price' => $price, 'previous_price' => $before[$key] ?? null, 'changed_at' => $changed,
                    'unit_cost' => $cost ? round($cost, 2) : null, 'markup_percent' => $markup, 'problems' => $problems,
                    'revenue_30_days' => round((float) ($revenue[$r->product_uuid] ?? 0), 2),
                ];
            }
        }
        foreach ($summary as &$s) {
            sort($s['markups']);
            $s['median_markup_percent'] = $s['markups'] ? $s['markups'][intdiv(count($s['markups']), 2)] : null;
            unset($s['markups']);
        }
        unset($s);

        $different = array_filter($byProduct, fn ($p) => max($p) > min($p));
        if ($view === 'different_prices') {
            $rows = [];
            foreach ($different as $key => $prices) {
                [$uuid, $characteristic] = explode('|', $key);
                $rows[] = [
                    'product_uuid' => $uuid, 'product' => $products[$uuid], 'characteristic_uuid' => $characteristic ?: null,
                    'lowest' => min($prices), 'highest' => max($prices), 'difference_percent' => round((max($prices) / min($prices) - 1) * 100, 2),
                    'prices' => $prices, 'revenue_30_days' => round((float) ($revenue[$uuid] ?? 0), 2),
                ];
            }
        }
        usort($rows, fn ($a, $b) => $b['revenue_30_days'] <=> $a['revenue_30_days']);

        return [array_slice($rows, 0, $limit + 1), $this->notes([
            $this->trialNote('reg_prices'), $this->trialNote('reg_purchases'), $this->trialNote('reg_sales'),
            $this->oldPrices(),
            $this->loaded('cat_stores') ? null : 'Торговые объекты не загружены: закупочные категории цен могли попасть в отчёт.',
            $categories->pluck('price_currency_uuid')->filter()->unique()->count() > 1 ? 'Категории цен в разных валютах: наценка и сравнение цен между ними могут быть неверны.' : null,
        ]), ['low_markup_percent' => $low, 'stale_days' => $stale, 'products_with_different_prices' => count($different), 'price_categories' => $summary]];
    }

    /** Price category => names of the warehouses that use it now. */
    private function places(): array
    {
        $now = [];
        foreach (DB::table('reg_warehouse_price_categories')->where('period', '<=', now()->toDateTimeString())->orderBy('period')->get() as $r) {
            $now[$r->warehouse_uuid] = $r->price_category_uuid;
        }
        $names = $this->names('cat_warehouses', array_keys($now));
        $places = [];
        foreach ($now as $warehouse => $category) {
            if (isset($names[$warehouse])) {
                $places[$category][] = $names[$warehouse];
            }
        }

        return $places;
    }

    /** 1.0 keeps SQLite from dividing whole numbers without a fraction. Average purchase cost over 90 days; then the cost of goods sold over 90 days; then all loaded purchases. */
    private function unitCosts(): array
    {
        $average = fn (string $table, ?string $from) => DB::table($table)->where('active', true)->where('quantity', '>', 0)->where('cost', '>', 0)
            ->when($from, fn ($q) => $q->where('period', '>=', $from))->whereNotNull('product_uuid')
            ->groupBy('product_uuid')->selectRaw('product_uuid, 1.0 * sum(cost) / sum(quantity) as cost')->pluck('cost', 'product_uuid')->map(fn ($c) => (float) $c)->all();
        $recent = today()->subDays(90)->toDateTimeString();

        return $average('reg_purchases', $recent) + $average('reg_sales', $recent) + $average('reg_purchases', null);
    }

    private function stock(): array
    {
        return DB::table('reg_stock_balances')->where('snapshot_date', DB::table('reg_stock_balances')->max('snapshot_date'))
            ->groupBy('product_uuid')->selectRaw('product_uuid, sum(quantity) as quantity')->pluck('quantity', 'product_uuid')->map(fn ($q) => round((float) $q, 3))->all();
    }

    private function oldPrices(): string
    {
        return 'Цены, которые установлены до '.$this->historyStart('reg_prices').' и с тех пор не менялись, не загружены и в отчёте не видны.';
    }
}
