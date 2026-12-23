<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: InformationRegister_КатегорииЦенСкладов
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_warehouse_price_categories', function (Blueprint $table) {
            $table->comment('Категории цен складов');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_warehouse_price_categories_period_ix')->comment('Период');
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_warehouse_price_categories_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('price_category_uuid', 'reg_warehouse_price_categories_price_category_ix');
            $table->index('warehouse_uuid', 'reg_warehouse_price_categories_warehouse_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_warehouse_price_categories');
    }
};
