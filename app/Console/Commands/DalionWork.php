<?php

namespace App\Console\Commands;

use App\Services\Dalion\Worker;
use Illuminate\Console\Command;

class DalionWork extends Command
{
    protected $signature = 'dalion:work {--minutes=55 : Take no new loads after this many minutes}';

    protected $description = 'Run queued and scheduled loads from DALION';

    public function handle(Worker $worker): int
    {
        ini_set('memory_limit', '1024M');
        set_time_limit(0);
        $done = $worker->work((int) $this->option('minutes'), fn ($line) => $this->line(now()->format('H:i:s').'  '.$line));
        $this->info($done === null ? 'Another worker is already running.' : "Loads finished: {$done}");

        return self::SUCCESS;
    }
}
