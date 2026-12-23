<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Кассы
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_cashboxes', function (Blueprint $table) {
            $table->comment('Кассы');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_cashboxes_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_cashboxes_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('currency_uuid')->nullable()->comment('Валюта');
            $table->uuid('fiscal_printer_uuid')->nullable()->comment('Фискальный регистратор');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->boolean('ispolzovat_prefiks_topri_numeratsii_pkorko')->nullable()->comment('Использовать префикс указанного торгового объекта при нумерации документов ПКО и РКО');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_cashboxes_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'cat_cashboxes_company_ix');
            $table->index('store_uuid', 'cat_cashboxes_store_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_cashboxes');
    }
};
