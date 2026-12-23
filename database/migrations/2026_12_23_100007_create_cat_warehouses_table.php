<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Склады
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_warehouses', function (Blueprint $table) {
            $table->comment('Склады');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_warehouses_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_warehouses_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('responsible_person_uuid')->nullable()->comment('МОЛ');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->boolean('stock_by_prices')->nullable()->comment('Учет остатков по ценам');
            $table->boolean('price_required_check')->nullable()->comment('Контроль заполнения цены');
            $table->string('track_natural_loss')->nullable()->comment('Учет естественной убыли');
            $table->integer('climate_group')->nullable()->comment('Климатическая группа');
            $table->integer('zone')->nullable()->comment('Зона');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_warehouses_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('store_uuid', 'cat_warehouses_store_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_warehouses');
    }
};
