<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_СтатьиДвиженияДенежныхСредств
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_cashflow_items', function (Blueprint $table) {
            $table->comment('Статьи движения денежных средств');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_cashflow_items_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->string('korrespondiruyuschiy_schet')->nullable()->comment('Корр. счет');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_cashflow_items_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_cashflow_items');
    }
};
