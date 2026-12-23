<?php

namespace App\Services\Dalion;

use App\Models\AppSetting;
use App\Models\SyncObject;
use App\Models\SyncRun;
use Illuminate\Support\Facades\DB;

/** One process at a time takes queued and due loads and runs them one after another. */
class Worker
{
    private const LOCK = 'worker_lock';

    private const LOCK_MINUTES = 20;

    private string $owner;

    public function __construct(private Importer $importer, private Relations $relations)
    {
        $this->owner = bin2hex(random_bytes(8));
    }

    /** @return int|null number of finished loads, or null when another worker is active */
    public function work(int $maxMinutes = 55, ?callable $log = null): ?int
    {
        AppSetting::set('scheduler_seen_at', now()->toDateTimeString());
        if (! $this->lock()) {
            return null;
        }

        $deadline = now()->addMinutes($maxMinutes);
        $done = 0;
        $this->importer->onProgress = function ($object, $progress) use ($log) {
            $this->lock();
            AppSetting::set('scheduler_seen_at', now()->toDateTimeString());
            $log && $log($object->entity.': '.$progress);
        };

        try {
            $this->recover();
            while (now()->lt($deadline) && ($run = $this->next())) {
                $this->importer->run($run);
                $this->slowDown($run);
                $done++;
                if ($run->mode === 'sample') {
                    AppSetting::set('relations_pending', '1');
                }
                $log && $log($run->object->entity.' -> '.$run->status.($run->error ? ' ('.$run->error.')' : ''));
            }
            $this->prune();
            if (AppSetting::get('relations_pending') === '1' && ! SyncRun::where('status', 'queued')->exists()) {
                AppSetting::set('relations_pending', '0');
                $this->relations->fetchMissing(function ($line) use ($log) {
                    $this->lock();
                    $log && $log($line);
                });
                $this->relations->check();
            }
        } finally {
            DB::table('app_settings')->where('key', self::LOCK)->where('value', 'like', $this->owner.'|%')->delete();
        }

        return $done;
    }

    private function next(): ?SyncRun
    {
        if ($run = SyncRun::where('status', 'queued')->orderBy('id')->first()) {
            return $run;
        }

        while ($object = SyncObject::where('enabled', true)->where('next_run_at', '<=', now())->orderBy('next_run_at')->first()) {
            $object->update(['next_run_at' => $object->computeNextRun()]);
            if ($run = $object->queueScheduled()) {
                return $run;
            }
        }

        return null;
    }

    /** After failures in a row the next start moves away: 20, 40, 80 minutes, at most 4 hours. */
    private function slowDown(SyncRun $run): void
    {
        $object = $run->object;
        if ($run->status !== 'failed' || ! $object->enabled || $object->schedule_type !== 'interval') {
            return;
        }
        $last = $object->runs()->where('mode', '!=', 'sample')->whereNotNull('finished_at')->orderByDesc('id')->limit(6)->pluck('status');
        $failed = max($run->attempts, $last->takeWhile(fn ($s) => $s === 'failed')->count());
        $minutes = max(5, (int) $object->interval_minutes);
        $object->update(['next_run_at' => now()->addMinutes(max($minutes, min(240, $minutes * 2 ** min(6, $failed - 1))))]);
    }

    /** Frequent loads would fill the log, so successful ones are kept for three days, and the last of each object always. */
    private function prune(): void
    {
        if (AppSetting::get('runs_pruned_on') === today()->toDateString()) {
            return;
        }
        $keep = SyncRun::selectRaw('max(id) as id')->groupBy('sync_object_id')->pluck('id');
        SyncRun::where('mode', 'quick')->where('status', 'success')->where('finished_at', '<', now()->subDays(3))->whereNotIn('id', $keep)->delete();
        AppSetting::set('runs_pruned_on', today()->toDateString());
    }

    /** Loads left "running" by a closed console or a reboot continue from their saved place. */
    private function recover(): void
    {
        foreach (SyncRun::where('status', 'running')->get() as $run) {
            $run->attempts < 4
                ? $run->update(['status' => 'queued'])
                : $run->update(['status' => 'failed', 'finished_at' => now(), 'error' => 'Загрузка прерывалась несколько раз.']);
        }
    }

    private function lock(): bool
    {
        $value = $this->owner.'|'.now()->addMinutes(self::LOCK_MINUTES)->timestamp;

        return DB::transaction(function () use ($value) {
            if (DB::table('app_settings')->insertOrIgnore(['key' => self::LOCK, 'value' => $value])) {
                return true;
            }
            $current = DB::table('app_settings')->where('key', self::LOCK)->lockForUpdate()->value('value');
            [$owner, $until] = array_pad(explode('|', (string) $current), 2, 0);
            if ($owner !== $this->owner && (int) $until > now()->timestamp) {
                return false;
            }

            return DB::table('app_settings')->where('key', self::LOCK)->where('value', $current)->update(['value' => $value]) > 0
                || $current === $value;
        });
    }
}
