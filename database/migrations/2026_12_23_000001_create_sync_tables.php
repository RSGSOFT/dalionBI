<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_objects', function (Blueprint $table) {
            $table->id();
            $table->string('entity', 190)->unique();
            $table->string('prefix', 60)->index();
            $table->string('name', 150);
            $table->string('title', 190)->nullable();
            $table->string('table_name', 64)->nullable();
            $table->string('kind', 20);
            $table->json('children')->nullable();
            $table->boolean('has_record_type')->default(false);
            $table->boolean('published')->nullable();
            $table->boolean('enabled')->default(false)->index();
            $table->string('schedule_type', 20)->default('daily');
            $table->unsignedInteger('interval_minutes')->default(120);
            $table->string('daily_at', 100)->default('02:00');
            $table->unsignedInteger('recent_days')->default(30);
            $table->unsignedInteger('page_size')->default(1000);
            $table->unsignedInteger('slice_days')->default(7);
            $table->date('history_from')->nullable();
            $table->dateTime('history_done_at')->nullable();
            $table->dateTime('next_run_at')->nullable()->index();
            $table->string('last_status', 20)->nullable();
            $table->text('last_error')->nullable();
            $table->dateTime('last_success_at')->nullable();
            $table->unsignedBigInteger('rows_count')->nullable();
            $table->timestamps();
        });

        Schema::create('sync_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sync_object_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 20);
            $table->string('trigger', 20);
            $table->string('status', 20)->index();
            $table->json('cursor')->nullable();
            $table->string('progress', 190)->nullable();
            $table->unsignedBigInteger('source_count')->nullable();
            $table->unsignedBigInteger('rows_read')->default(0);
            $table->unsignedInteger('attempts')->default(0);
            $table->boolean('stop_requested')->default(false);
            $table->text('error')->nullable();
            $table->dateTime('heartbeat_at')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });

        // Objects published in OData that have no table of their own.
        Schema::create('raw_records', function (Blueprint $table) {
            $table->id();
            $table->string('entity', 190);
            $table->string('row_key', 64);
            $table->dateTime('row_date')->nullable();
            $table->json('payload');
            $table->unsignedBigInteger('load_id')->nullable();
            $table->dateTime('missing_since')->nullable();
            $table->dateTime('synced_at')->nullable();
            $table->unique(['entity', 'row_key']);
            $table->index(['entity', 'load_id']);
        });

        Schema::create('app_settings', function (Blueprint $table) {
            $table->string('key', 100)->primary();
            $table->text('value')->nullable();
        });

        Schema::create('mcp_tokens', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('token_hash', 64)->unique();
            $table->string('hint', 12);
            $table->dateTime('last_used_at')->nullable();
            $table->dateTime('revoked_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mcp_calls', function (Blueprint $table) {
            $table->id();
            $table->string('client', 100)->nullable();
            $table->string('tool', 60);
            $table->text('arguments')->nullable();
            $table->string('status', 20);
            $table->unsignedInteger('rows')->nullable();
            $table->unsignedInteger('duration_ms')->default(0);
            $table->text('error')->nullable();
            $table->dateTime('created_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['mcp_calls', 'mcp_tokens', 'app_settings', 'raw_records', 'sync_runs', 'sync_objects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
