<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_ПартииНоменклатуры
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_batches', function (Blueprint $table) {
            $table->comment('Партии номенклатуры');
            $table->uuid('uuid')->primary();
            $table->bigInteger('code')->nullable()->index('cat_batches_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_batches_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_batches');
    }
};
