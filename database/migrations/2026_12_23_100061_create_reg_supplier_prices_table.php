<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: InformationRegister_ЦеныНоменклатурыПоставщиков
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_supplier_prices', function (Blueprint $table) {
            $table->comment('Цены номенклатуры поставщиков');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_supplier_prices_period_ix')->comment('Период');
            $table->uuid('recorder_uuid')->nullable()->comment('Регистратор');
            $table->string('recorder_type')->nullable()->comment('Тип регистратора');
            $table->integer('line_no')->nullable()->comment('Номер строки');
            $table->boolean('active')->default(true)->comment('Активность');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('deviation_minus', 18, 2)->nullable()->comment('Отклонение минус');
            $table->decimal('deviation_plus', 18, 2)->nullable()->comment('Отклонение плюс');
            $table->uuid('currency_uuid')->nullable()->comment('Валюта');
            $table->uuid('supplier_uuid')->nullable()->comment('Поставщик');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_supplier_prices_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('product_uuid', 'reg_supplier_prices_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_supplier_prices');
    }
};
