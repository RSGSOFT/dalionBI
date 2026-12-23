<?php

namespace App\Console\Commands;

use App\Models\SyncObject;
use App\Services\Dalion\ODataException;
use App\Services\Dalion\Registry;
use Illuminate\Console\Command;

class DalionObjects extends Command
{
    protected $signature = 'dalion:objects';

    protected $description = 'Read the list of objects published in DALION OData and show it by group';

    public function handle(Registry $registry): int
    {
        try {
            $result = $registry->refresh();
        } catch (ODataException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Group', 'Objects', 'With own table'], SyncObject::where('published', true)->get()->groupBy('prefix')
            ->map(fn ($g, $p) => [$p, $g->count(), $g->whereNotNull('table_name')->count()])->values());
        $this->info("Total: {$result['total']}, new: {$result['new']}, tables without a published object: {$result['missing']}");

        return self::SUCCESS;
    }
}
