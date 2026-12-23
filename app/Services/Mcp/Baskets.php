<?php

namespace App\Services\Mcp;

use Illuminate\Support\Facades\DB;

/** What is inside till receipts. */
class Baskets
{
    use Filters;

    /** Pairs are looked for among this many products with the most receipts. */
    private const PAIR_PRODUCTS = 200;

    /** Closed sale receipts of the period as `f`. */
    public function sales(array $args)
    {
        [$from, $to] = $this->period($args);
        $query = DB::table('cat_receipts as f')->where('f.is_deleted', false)->whereNull('f.missing_since')->where('f.status', 'Закрыт')
            ->where('f.check_type', 'Продажа')->where('f.close_date', '>=', $from)->where('f.close_date', '<', $to);
        $this->onlyWarehouse($query, $args);

        return $query;
    }

    /** One row per receipt and product that was really sold: voided lines are left out. */
    public function lines(array $args)
    {
        $kept = 'case when i.storno and i.quantity > 0 then 0 else %s end';
        $quantity = 'sum('.sprintf($kept, 'i.quantity').')';

        return $this->sales($args)->join('cat_receipts_items as i', 'i.parent_uuid', '=', 'f.uuid')->whereNotNull('i.product_uuid')
            ->groupBy('f.uuid', 'i.product_uuid')->havingRaw("{$quantity} > 0")
            ->selectRaw("f.uuid as receipt_uuid, i.product_uuid, {$quantity} as quantity, sum(".sprintf($kept, 'i.amount').') as amount');
    }

    /** @return array{0:array,1:?string,2:array} rows, note, summary */
    public function report(array $args, int $limit): array
    {
        $mode = $this->choice($args, 'mode', ['products', 'pairs']);
        [$from, $to] = $this->period($args);
        if ($mode === 'pairs' && strtotime($to) - strtotime($from) > 93 * 86400) {
            throw new ToolException('Для пар товаров период не длиннее 93 дней.');
        }

        $total = DB::query()->fromSub($this->lines($args), 'b')->selectRaw('count(distinct b.receipt_uuid) as receipts, count(*) as positions, sum(b.quantity) as units, sum(b.amount) as amount')->first();
        $receipts = (int) $total->receipts;
        $products = fn () => DB::query()->fromSub($this->lines($args), 'b')->groupBy('b.product_uuid')
            ->selectRaw('b.product_uuid, count(*) as receipts, sum(b.quantity) as quantity, sum(b.amount) as amount')->orderByRaw('count(*) desc');
        $wanted = ($args['product'] ?? '') !== '' ? $this->like(DB::table('cat_products'), 'name', (string) $args['product'])->select('uuid') : null;

        $rows = $mode === 'pairs'
            ? $this->pairs($args, $limit, $receipts, $products, $wanted)
            : $products()->when($wanted, fn ($q) => $q->whereIn('b.product_uuid', $wanted))->limit($limit + 1)->get()->map(fn ($r) => [
                'product_uuid' => $r->product_uuid,
                'receipts' => (int) $r->receipts,
                'receipts_percent' => round($r->receipts / $receipts * 100, 2),
                'quantity' => round((float) $r->quantity, 3),
                'amount' => round((float) $r->amount, 2),
                'quantity_per_receipt' => round($r->quantity / $r->receipts, 3),
            ])->all();

        $names = $this->names('cat_products', [...array_column($rows, 'product_uuid'), ...array_column($rows, 'with_uuid')]);
        $rows = array_map(fn ($r) => ['product' => $names[$r['product_uuid']] ?? null]
            + (isset($r['with_uuid']) ? ['bought_with' => $names[$r['with_uuid']] ?? null] : []) + $r, $rows);

        return [$rows, $this->notes([$this->trialNote('cat_receipts'), $this->historyNote('cat_receipts', $from)]), [
            'receipts' => $receipts,
            'products_per_receipt' => $receipts ? round($total->positions / $receipts, 2) : null,
            'units_per_receipt' => $receipts ? round($total->units / $receipts, 2) : null,
            'average_receipt' => $receipts ? round($total->amount / $receipts, 2) : null,
        ]];
    }

    private function pairs(array $args, int $limit, int $receipts, callable $products, $wanted): array
    {
        $counts = $products()->limit(self::PAIR_PRODUCTS)->pluck('receipts', 'product_uuid')->all();
        if ($wanted) {
            $first = $products()->whereIn('b.product_uuid', $wanted)->limit(20)->pluck('receipts', 'product_uuid')->all();
            $counts += $first;
        }
        if (! $counts) {
            return [];
        }
        $side = fn (array $uuids) => DB::query()->fromSub($this->lines($args), 'x')->whereIn('x.product_uuid', $uuids)->select('x.receipt_uuid', 'x.product_uuid');

        return DB::query()->fromSub($side(array_keys($first ?? $counts)), 'a')
            ->joinSub($side(array_keys($counts)), 'b', fn ($j) => $j->on('a.receipt_uuid', '=', 'b.receipt_uuid')->on('a.product_uuid', $wanted ? '<>' : '<', 'b.product_uuid'))
            ->groupBy('a.product_uuid', 'b.product_uuid')->havingRaw('count(*) > 1')
            ->selectRaw('a.product_uuid as first, b.product_uuid as second, count(*) as together')->orderByRaw('count(*) desc')->limit($limit + 1)->get()
            ->map(fn ($r) => [
                'product_uuid' => $r->first,
                'with_uuid' => $r->second,
                'receipts_together' => (int) $r->together,
                'percent_of_product_receipts' => round($r->together / $counts[$r->first] * 100, 2),
                // Above 1: bought together more often than by chance.
                'lift' => round($r->together * $receipts / ($counts[$r->first] * $counts[$r->second]), 2),
            ])->all();
    }
}
