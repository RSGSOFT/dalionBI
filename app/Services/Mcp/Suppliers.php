<?php

namespace App\Services\Mcp;

use Illuminate\Support\Facades\DB;

/** Purchases, purchase prices and profit by supplier. */
class Suppliers
{
    use Filters;

    /** @return array{0:array,1:?string,2:array} rows, note, summary */
    public function report(array $args, int $limit): array
    {
        return ($args['product'] ?? '') !== '' ? $this->product($args, $limit) : $this->suppliers($args, $limit);
    }

    private function suppliers(array $args, int $limit): array
    {
        [$from, $to] = $this->period($args);
        [$oldFrom, $oldTo] = $this->comparison($args, $from, $to);
        $new = $this->purchases($args, $from, $to);
        $old = $this->purchases($args, $oldFrom, $oldTo);
        $sales = $this->sales($args, $from, $to);

        $rows = [];
        foreach (array_unique([...array_keys($new), ...array_keys($sales)]) as $supplier) {
            $goods = $new[$supplier] ?? [];
            $sold = $sales[$supplier] ?? ['revenue' => 0.0, 'cost' => 0.0, 'estimated' => 0.0];
            // The same goods at the new and at the old purchase prices.
            $now = $before = 0.0;
            $dearer = $cheaper = 0;
            foreach ($goods as $product => $g) {
                $was = $old[$supplier][$product] ?? null;
                if ($g['quantity'] > 0 && $was && $was['quantity'] > 0 && $was['cost'] > 0) {
                    $oldPrice = $was['cost'] / $was['quantity'];
                    $now += $g['cost'];
                    $before += $g['quantity'] * $oldPrice;
                    $dearer += $g['cost'] / $g['quantity'] > $oldPrice * 1.005 ? 1 : 0;
                    $cheaper += $g['cost'] / $g['quantity'] < $oldPrice * 0.995 ? 1 : 0;
                }
            }
            $profit = $sold['revenue'] - $sold['cost'];
            $bought = array_sum(array_column($goods, 'cost'));
            $returned = array_sum(array_column($goods, 'returned'));
            $rows[] = [
                'supplier_uuid' => $supplier ?: null,
                'products' => count($goods),
                'purchased' => round($bought, 2),
                'purchased_before' => round(array_sum(array_column($old[$supplier] ?? [], 'cost')), 2),
                'returned' => round($returned, 2),
                'returned_percent' => $bought > 0 ? round($returned / $bought * 100, 2) : null,
                'purchase_price_change_percent' => $before > 0 ? round(($now / $before - 1) * 100, 2) : null,
                'products_dearer' => $dearer,
                'products_cheaper' => $cheaper,
                'revenue' => round($sold['revenue'], 2),
                'profit' => round($profit, 2),
                'margin_percent' => $sold['revenue'] > 0 ? round($profit / $sold['revenue'] * 100, 2) : null,
                'estimated_percent' => $sold['revenue'] > 0 ? round($sold['estimated'] / $sold['revenue'] * 100, 2) : null,
            ];
        }
        $revenue = array_sum(array_column($rows, 'revenue'));
        $summary = [
            'current' => $this->days($from, $to), 'previous' => $this->days($oldFrom, $oldTo), 'suppliers' => count($rows),
            'purchased' => round(array_sum(array_column($rows, 'purchased')), 2), 'revenue' => round($revenue, 2),
            'profit' => round(array_sum(array_column($rows, 'profit')), 2),
        ];
        usort($rows, fn ($a, $b) => [$b['profit'], $b['purchased']] <=> [$a['profit'], $a['purchased']]);
        $rows = array_slice($rows, 0, $limit + 1);
        $names = $this->names('cat_counterparties', array_column($rows, 'supplier_uuid'));
        $rows = array_map(fn ($r) => ['supplier' => $r['supplier_uuid'] ? ($names[$r['supplier_uuid']] ?? null) : 'Поставщик не определён'] + $r, $rows);

        return [$rows, $this->notes([
            $this->trialNote('reg_purchases'), $this->trialNote('reg_sales'), $this->trialNote('cat_contracts'),
            $this->historyNote('reg_purchases', $oldFrom),
        ]), $summary];
    }

    /** Net purchases, returns apart: supplier => product => figures. */
    private function purchases(array $args, string $from, string $to): array
    {
        $found = [];
        $rows = $this->purchaseQuery($args, $from, $to)->groupBy('c.owner_uuid', 'f.product_uuid')
            ->selectRaw('c.owner_uuid as supplier, f.product_uuid as product, sum(case when f.quantity > 0 then f.quantity else 0 end) as quantity, sum(case when f.quantity > 0 then f.cost else 0 end) as cost, sum(case when f.quantity < 0 then abs(f.cost) else 0 end) as returned')->get();
        foreach ($rows as $r) {
            $found[(string) $r->supplier][(string) $r->product] = ['quantity' => (float) $r->quantity, 'cost' => (float) $r->cost, 'returned' => (float) $r->returned];
        }

        return $found;
    }

    private function purchaseQuery(array $args, string $from, string $to)
    {
        $query = DB::table('reg_purchases as f')->leftJoin('cat_contracts as c', 'c.uuid', '=', 'f.contract_uuid')
            ->where('f.active', true)->where('f.period', '>=', $from)->where('f.period', '<', $to)
            ->where(fn ($q) => $q->whereNull('c.contract_type')->orWhere('c.contract_type', '!=', 'СПокупателем'));
        $this->onlyWarehouse($query, $args);

        return $query;
    }

    /**
     * Supplier of a sale: from its incoming document, found among invoices or in the purchases register;
     * otherwise the main supplier of the product, counted as an estimate.
     */
    private function sales(array $args, string $from, string $to): array
    {
        // Text, because PostgreSQL has no max() for uuid.
        $text = fn (string $column) => "cast({$column} as varchar(36))";
        $register = DB::table('reg_purchases as r')->join('cat_contracts as c', 'c.uuid', '=', 'r.contract_uuid')
            ->whereNotNull('r.incoming_document_uuid')->where('r.quantity', '>', 0)
            ->where(fn ($q) => $q->whereNull('c.contract_type')->orWhere('c.contract_type', '!=', 'СПокупателем'))
            ->groupBy('r.incoming_document_uuid')->selectRaw('r.incoming_document_uuid, max('.$text('c.owner_uuid').') as supplier');
        $exact = 'coalesce('.$text('d.counterparty_uuid').', r.supplier)';
        $supplier = "coalesce({$exact}, ".$text('p.main_supplier_uuid').')';

        return $this->salesQuery($args, $from, $to)
            ->leftJoin('doc_purchase_invoices as d', 'd.uuid', '=', 'f.incoming_document_uuid')
            ->leftJoinSub($register, 'r', 'r.incoming_document_uuid', '=', 'f.incoming_document_uuid')
            ->leftJoin('cat_products as p', 'p.uuid', '=', 'f.product_uuid')
            ->groupByRaw($supplier)
            ->selectRaw("{$supplier} as supplier, sum(f.amount) as revenue, sum(f.cost) as cost, sum(case when {$exact} is null then f.amount else 0 end) as estimated")->get()
            ->mapWithKeys(fn ($r) => [(string) $r->supplier => ['revenue' => (float) $r->revenue, 'cost' => (float) $r->cost, 'estimated' => (float) $r->estimated]])->all();
    }

    /** Purchase prices of matching products, supplier by supplier. */
    private function product(array $args, int $limit): array
    {
        [$from, $to] = $this->period($args);
        $wanted = $this->like(DB::table('cat_products'), 'name', (string) $args['product'])->select('uuid');
        $rows = $this->purchaseQuery($args, $from, $to)->where('f.quantity', '>', 0)->whereIn('f.product_uuid', $wanted)
            ->groupBy('f.product_uuid', 'c.owner_uuid')
            ->selectRaw('f.product_uuid, c.owner_uuid as supplier_uuid, sum(f.quantity) as quantity, sum(f.cost) as cost, min(1.0 * f.cost / f.quantity) as lowest, max(1.0 * f.cost / f.quantity) as highest, max(f.period) as last')->get()
            ->map(fn ($r) => [
                'product_uuid' => $r->product_uuid,
                'supplier_uuid' => $r->supplier_uuid,
                'quantity' => round((float) $r->quantity, 3),
                'purchased' => round((float) $r->cost, 2),
                'average_price' => round($r->cost / $r->quantity, 2),
                'lowest_price' => round((float) $r->lowest, 2),
                'highest_price' => round((float) $r->highest, 2),
                'last_purchase' => substr((string) $r->last, 0, 10),
            ])->all();

        $price = fn ($r) => $r['purchased'] / $r['quantity'];
        $best = [];
        foreach ($rows as $r) {
            $best[$r['product_uuid']] = min($best[$r['product_uuid']] ?? INF, $price($r));
        }
        $products = $this->names('cat_products', array_column($rows, 'product_uuid'));
        $suppliers = $this->names('cat_counterparties', array_column($rows, 'supplier_uuid'));
        $rows = array_map(fn ($r) => [
            'product' => $products[$r['product_uuid']] ?? null, 'supplier' => $suppliers[$r['supplier_uuid']] ?? null,
        ] + $r + ['above_best_percent' => $best[$r['product_uuid']] > 0 ? round(($price($r) / $best[$r['product_uuid']] - 1) * 100, 2) : null], $rows);
        usort($rows, fn ($a, $b) => [$a['product'], $a['average_price']] <=> [$b['product'], $b['average_price']]);

        return [array_slice($rows, 0, $limit + 1), $this->notes([$this->trialNote('reg_purchases'), $this->trialNote('cat_contracts'), $this->historyNote('reg_purchases', $from)]), ['current' => $this->days($from, $to)]];
    }
}
