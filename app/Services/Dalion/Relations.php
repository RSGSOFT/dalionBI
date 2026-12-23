<?php

namespace App\Services\Dalion;

use App\Models\AppSetting;
use App\Models\SyncObject;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Links between warehouse tables: check them and fetch the records they are missing. */
class Relations
{
    private const PER_REQUEST = 20;

    private const MAX_PER_TARGET = 5000;

    public function __construct(private ODataClient $client) {}

    /** @return array<int, array{table:string,column:string,target:string}> */
    public function all(): array
    {
        $list = [];
        foreach (config('dalion_objects') as $map) {
            foreach ($map['refs'] ?? [] as $column => $target) {
                $list[] = ['table' => $map['table'], 'column' => $column, 'target' => $target];
            }
            foreach ($map['lines'] ?? [] as $line) {
                foreach ($line['refs'] ?? [] as $column => $target) {
                    $list[] = ['table' => $line['table'], 'column' => $column, 'target' => $target];
                }
            }
        }

        return $list;
    }

    private function orphans(array $rel): Builder
    {
        return DB::table($rel['table'].' as a')
            ->leftJoin($rel['target'].' as b', 'b.uuid', '=', 'a.'.$rel['column'])
            ->whereNotNull('a.'.$rel['column'])
            ->whereNull('b.uuid');
    }

    /** Counts filled and broken links and keeps the result for the panel. */
    public function check(): array
    {
        $result = [];
        foreach ($this->all() as $rel) {
            $filled = DB::table($rel['table'])->whereNotNull($rel['column'])->count();
            if ($filled) {
                $result[] = $rel + ['filled' => $filled, 'broken' => $this->orphans($rel)->count()];
            }
        }
        AppSetting::set('relations_result', json_encode(['at' => now()->toDateTimeString(), 'rows' => $result]));

        return $result;
    }

    /** Loads referenced records by their key; new records may need others, hence several passes. */
    public function fetchMissing(?callable $log = null): int
    {
        $entities = array_flip(array_map(fn ($m) => $m['table'], config('dalion_objects')));
        $tried = [];
        $total = 0;

        for ($pass = 1; $pass <= 10; $pass++) {
            $need = [];
            foreach ($this->all() as $rel) {
                foreach ($this->orphans($rel)->distinct()->limit(self::MAX_PER_TARGET)->pluck('a.'.$rel['column']) as $uuid) {
                    if (! isset($tried[$rel['target']][$uuid])) {
                        $need[$rel['target']][$uuid] = true;
                    }
                }
            }
            if (! $need) {
                break;
            }
            foreach ($need as $table => $uuids) {
                $uuids = array_slice(array_keys($uuids), 0, self::MAX_PER_TARGET);
                $tried[$table] = ($tried[$table] ?? []) + array_fill_keys($uuids, true);
                $entity = $entities[$table];
                $got = $this->fetch($entity, $uuids, $log);
                $total += $got;
                $log && $log("Связи, проход {$pass}: {$entity} – получено {$got} из ".count($uuids));
                SyncObject::where('entity', $entity)->update(['rows_count' => DB::table($table)->count()]);
            }
        }

        return $total;
    }

    private function fetch(string $entity, array $uuids, ?callable $log): int
    {
        $map = config('dalion_objects')[$entity];
        $got = 0;
        foreach (array_chunk($uuids, self::PER_REQUEST) as $chunk) {
            try {
                $rows = $this->client->rows($entity, [
                    '$filter' => implode(' or ', array_map(fn ($u) => "Ref_Key eq guid'{$u}'", $chunk)),
                ]);
            } catch (ODataException $e) {
                $log && $log("Связи: {$entity} – ".$e->getMessage());

                return $got;
            }
            if ($rows) {
                (new Writer)->saveRefs($map, $rows, 0);
                $got += count($rows);
            }
        }

        return $got;
    }
}
