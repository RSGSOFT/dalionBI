<?php

namespace App\Services\Dalion;

use App\Models\SyncObject;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Tables, their volume and links between them, for the map on the main page. */
class WarehouseStats
{
    private const KEY = 'warehouse_stats';

    public function __construct(private Relations $relations) {}

    public function forget(): void
    {
        Cache::forget(self::KEY);
    }

    /** @return array{at:string,objects:array,links:array,tables:array,size:?int} */
    public function get(): array
    {
        return Cache::remember(self::KEY, now()->addMinutes(10), fn () => $this->collect());
    }

    private function collect(): array
    {
        $known = SyncObject::whereNotNull('table_name')->get()->keyBy('entity');
        $names = [];
        foreach (config('dalion_objects') as $map) {
            array_push($names, $map['table'], ...array_column($map['lines'] ?? [], 'table'));
        }
        $volume = $this->volume($names);

        $objects = $tables = $owner = [];
        foreach (config('dalion_objects') as $entity => $map) {
            $object = $known[$entity] ?? new SyncObject(['entity' => $entity, 'name' => explode('_', $entity, 2)[1], 'title' => $map['title']]);
            $own = [];
            foreach ([$map['table'] => $object->label()] + array_combine(array_column($map['lines'] ?? [], 'table'), array_map(fn ($l) => $object->label().': строки', $map['lines'] ?? [])) as $table => $label) {
                $owner[$table] = $entity;
                $own[] = $tables[] = ['table' => $table, 'label' => $label] + $volume[$table];
            }
            $objects[$entity] = [
                'label' => $object->label(), 'topic' => $object->topic(), 'about' => $object->about(), 'tables' => count($own),
                'rows' => array_sum(array_column($own, 'rows')), 'size' => $volume[$map['table']]['size'] === null ? null : array_sum(array_column($own, 'size')),
            ];
        }

        $links = [];
        foreach ($this->relations->all() as $rel) {
            [$from, $to] = [$owner[$rel['table']], $owner[$rel['target']]];
            if ($from !== $to) {
                $links[$from.'|'.$to] = ['from' => $from, 'to' => $to];
            }
        }

        return [
            'at' => now()->toDateTimeString(), 'objects' => $objects, 'links' => array_values($links), 'tables' => $tables,
            'size' => in_array(null, array_column($tables, 'size'), true) ? null : array_sum(array_column($tables, 'size')),
        ];
    }

    /**
     * Rows and bytes of each table. MySQL and PostgreSQL keep estimates, so tables with millions of rows are not counted.
     *
     * @return array<string,array{rows:int,size:?int}>
     */
    private function volume(array $tables): array
    {
        $driver = DB::getDriverName();
        $found = match ($driver) {
            'mysql', 'mariadb' => $this->mysql(),
            'pgsql' => DB::select("select relname as name, reltuples as estimate, pg_total_relation_size(oid) as size from pg_class where relkind = 'r' and relnamespace = current_schema()::regnamespace"),
            default => [],
        };
        $found = array_column($found, null, 'name');

        $result = [];
        foreach ($tables as $table) {
            $rows = isset($found[$table]) ? (int) $found[$table]->estimate : -1;
            $result[$table] = [
                // Small or never analysed tables are counted exactly.
                'rows' => $rows < 100000 ? DB::table($table)->count() : $rows,
                'size' => isset($found[$table]) ? (int) $found[$table]->size : null,
            ];
        }

        return $result;
    }

    private function mysql(): array
    {
        try {
            DB::statement('SET SESSION information_schema_stats_expiry = 0'); // MySQL 8 otherwise shows figures up to a day old
        } catch (QueryException) {
            // MySQL 5.7 and MariaDB always show current figures.
        }

        return DB::select('select table_name as name, table_rows as estimate, data_length + index_length as size from information_schema.tables where table_schema = database()');
    }
}
