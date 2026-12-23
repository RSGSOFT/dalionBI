<?php

namespace App\Livewire;

use App\Services\Dalion\WarehouseStats;
use Livewire\Component;

/** The data warehouse as a ring: circles are data, their size is the volume, curves are links. */
class WarehouseMap extends Component
{
    private const RING = 268;

    public function refreshStats(WarehouseStats $stats): void
    {
        $stats->forget();
    }

    public function render(WarehouseStats $stats)
    {
        $data = $stats->get();
        $topics = array_filter(config('dalion_topics'), fn ($t) => $t['objects']);
        $gap = 1.6; // empty places between topics
        $step = 2 * M_PI / (count($data['objects']) + $gap * count($topics));
        $most = max(1, ...array_column($data['objects'], 'rows'));

        $nodes = $arcs = [];
        $place = 0.0;
        foreach ($topics as $topic => $info) {
            $first = $place;
            foreach (array_keys($info['objects']) as $entity) {
                if (! isset($data['objects'][$entity])) {
                    continue;
                }
                $o = $data['objects'][$entity];
                $angle = $place * $step - M_PI / 2;
                $nodes[$entity] = $o + [
                    'id' => 'n'.count($nodes), 'angle' => $angle,
                    // Area, not radius, follows the number of rows.
                    'r' => $o['rows'] ? round(3.5 + 14.5 * sqrt($o['rows'] / $most), 1) : 3,
                    'x' => round(self::RING * cos($angle), 1), 'y' => round(self::RING * sin($angle), 1),
                    'sizeText' => self::size($o['size']), 'rowsText' => self::number($o['rows']),
                ];
                $place++;
            }
            $rows = array_sum(array_map(fn ($n) => $n['topic'] === $topic ? $n['rows'] : 0, $nodes));
            $arcs[] = ['label' => $info['label'], 'from' => ($first - 0.5) * $step - M_PI / 2, 'to' => ($place - 0.5) * $step - M_PI / 2, 'filled' => $rows > 0];
            $place += $gap;
        }

        $links = [];
        foreach ($data['links'] as $l) {
            [$a, $b] = [$nodes[$l['from']], $nodes[$l['to']]];
            // Curves bend towards the centre: the farther apart the ends, the closer to it.
            $pull = 0.62 - 0.5 * abs(sin(($a['angle'] - $b['angle']) / 2));
            $links[] = ['from' => $a['id'], 'to' => $b['id'], 'live' => $a['rows'] && $b['rows'], 'd' => sprintf('M%s %sC%.1f %.1f %.1f %.1f %s %s',
                $a['x'], $a['y'], $a['x'] * $pull, $a['y'] * $pull, $b['x'] * $pull, $b['y'] * $pull, $b['x'], $b['y'])];
        }

        $tables = collect($data['tables'])->sortByDesc('rows')->values()->map(fn ($t) => $t + ['rowsText' => self::number($t['rows']), 'sizeText' => self::size($t['size'])]);

        return view('livewire.warehouse-map', [
            'nodes' => $nodes, 'arcs' => $arcs, 'links' => $links, 'ring' => self::RING, 'at' => $data['at'], 'tables' => $tables,
            'top' => $tables->where('rows', '>', 0)->take(8),
            'totals' => [
                'Таблиц' => self::number(count($tables)),
                'С данными' => self::number($tables->where('rows', '>', 0)->count()),
                'Записей' => self::number($tables->sum('rows')),
                'Объём на диске' => self::size($data['size']) ?? '–',
                'Связей' => self::number(count($links)),
            ],
        ]);
    }

    private static function number(int $n): string
    {
        return $n >= 1_000_000 ? str_replace('.', ',', (string) round($n / 1_000_000, 1)).' млн' : number_format($n, 0, ',', ' ');
    }

    private static function size(?int $bytes): ?string
    {
        if ($bytes === null) {
            return null;
        }
        $units = ['Б', 'КБ', 'МБ', 'ГБ', 'ТБ'];
        $i = $bytes > 0 ? min(4, (int) floor(log($bytes, 1024))) : 0;

        return str_replace('.', ',', (string) round($bytes / 1024 ** $i, $i > 2 ? 1 : 0)).' '.$units[$i];
    }
}
