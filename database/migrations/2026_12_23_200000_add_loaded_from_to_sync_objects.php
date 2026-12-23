<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sync_objects', function (Blueprint $table) {
            $table->date('loaded_from')->nullable()->after('history_from')->comment('First day covered by the last full history load');
        });
    }

    public function down(): void
    {
        Schema::table('sync_objects', fn (Blueprint $table) => $table->dropColumn('loaded_from'));
    }
};
