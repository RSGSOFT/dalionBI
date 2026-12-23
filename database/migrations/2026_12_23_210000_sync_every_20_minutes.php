<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Objects that still have the old default schedule move to the new one: every 20 minutes. */
return new class extends Migration
{
    public function up(): void
    {
        $soon = now()->addMinutes(20)->toDateTimeString();
        $receipts = fn () => DB::table('sync_objects')->where(['entity' => 'Catalog_Чеки', 'schedule_type' => 'daily', 'daily_at' => '06:00']);
        $interval = fn () => DB::table('sync_objects')->where(['schedule_type' => 'interval', 'interval_minutes' => 120]);

        foreach ([$receipts, $interval] as $old) {
            $old()->where('enabled', true)->update(['next_run_at' => $soon]);
        }
        $receipts()->update(['schedule_type' => 'interval', 'interval_minutes' => 20]);
        $interval()->update(['interval_minutes' => 20]);
        // Not used while the schedule is daily or manual, but offered when it is changed.
        DB::table('sync_objects')->where('interval_minutes', 120)->update(['interval_minutes' => 20]);
    }

    public function down(): void {}
};
