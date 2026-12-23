<?php

namespace App\Console\Commands;

use App\Models\SyncObject;
use App\Services\Dalion\Relations;
use App\Services\Dalion\Worker;
use Illuminate\Console\Command;

class DalionSample extends Command
{
    protected $signature = 'dalion:sample {--all : Also objects without a table of their own}';

    protected $description = 'Trial load: 100 newest records of every object, then the records they refer to';

    public function handle(Worker $worker, Relations $relations): int
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);
        if ($this->call('dalion:objects') !== self::SUCCESS) {
            return self::FAILURE;
        }

        $objects = SyncObject::where('published', true)
            ->when(! $this->option('all'), fn ($q) => $q->whereNotNull('table_name'))->get();
        $runs = $objects->map(fn ($o) => $o->queueRun('sample', 'sample')->id);

        if ($worker->work(600, fn ($line) => $this->line($line)) === null) {
            $this->warn('Another worker is active and will do these loads.');

            return self::SUCCESS;
        }

        $failed = \App\Models\SyncRun::with('object')->whereIn('id', $runs)->where('status', 'failed')->get();
        $broken = collect($relations->check())->where('broken', '>', 0);
        $this->newLine();
        $this->info('Objects: '.$runs->count().', failed: '.$failed->count().', relations with missing records: '.$broken->count());
        $failed->each(fn ($r) => $this->error($r->object->entity.': '.$r->error));
        if ($broken->isNotEmpty()) {
            $this->table(['Table', 'Column', 'Refers to', 'Filled', 'Missing'], $broken->map(fn ($r) => array_values($r))->values()->all());
        }

        return self::SUCCESS;
    }
}
