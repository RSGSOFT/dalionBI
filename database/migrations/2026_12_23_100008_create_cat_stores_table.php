<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_ТорговыеОбъекты
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_stores', function (Blueprint $table) {
            $table->comment('Торговые объекты');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_stores_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('region_uuid')->nullable()->comment('Регион');
            $table->uuid('infobase_uuid')->nullable()->comment('Информационная база');
            $table->string('kpp')->nullable()->comment('КПП');
            $table->boolean('not_automated')->nullable()->comment('Не автоматизирован');
            $table->uuid('store_manager_uuid')->nullable()->comment('Управляющий ТО');
            $table->uuid('purchase_price_category_uuid')->nullable()->comment('Категория цен закупочная');
            $table->string('oktmo_code')->nullable()->comment('Код по ОКТМО');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_stores_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_stores');
    }
};
