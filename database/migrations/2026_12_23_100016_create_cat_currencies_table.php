<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Валюты
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_currencies', function (Blueprint $table) {
            $table->comment('Валюты');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_currencies_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->string('full_name')->nullable()->comment('Полное наименование');
            $table->text('parametry_propisi_na_russkom')->nullable()->comment('Параметры прописи на русском');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_currencies_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_currencies');
    }
};
