<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_КатегорииЦен
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_price_categories', function (Blueprint $table) {
            $table->comment('Категории цен');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_price_categories_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_price_categories_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('price_currency_uuid')->nullable()->comment('Валюта цены');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->boolean('is_accounting')->nullable()->comment('Учетная');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->boolean('revaluation_by_group')->nullable()->comment('Переоценка по группе');
            $table->string('price_category_type')->nullable()->comment('Тип категории цен');
            $table->uuid('base_price_category_uuid')->nullable()->comment('Категория цен основание');
            $table->boolean('use_min_alcohol_prices')->nullable()->comment('Учитывать минимальные цены алкогольной продукции');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_price_categories_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('store_uuid', 'cat_price_categories_store_ix');
        });

        Schema::create('cat_price_categories_stores', function (Blueprint $table) {
            $table->comment('Категории цен: Торговые объекты');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->boolean('change')->nullable()->comment('Изменение');
            $table->boolean('viewed')->nullable()->comment('Просмотр');
            $table->primary(['parent_uuid', 'line_no'], 'cat_price_categories_stores_pk');
            $table->foreign('parent_uuid', 'cat_price_categories_stores_fk')->references('uuid')->on('cat_price_categories')->cascadeOnDelete();
            $table->index('store_uuid', 'cat_price_categories_stores_store_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_price_categories_stores');
        Schema::dropIfExists('cat_price_categories');
    }
};
