<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_КатегорииТоваров
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_product_categories', function (Blueprint $table) {
            $table->comment('Категории товаров');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_product_categories_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->boolean('characteristic_required')->nullable()->comment('Обязательное заполнение характеристики номенклатуры');
            $table->boolean('uchityvat_naimenovaniya_svoystv')->nullable()->comment('Учитывать наименования свойств');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_product_categories_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_product_categories');
    }
};
