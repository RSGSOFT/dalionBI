<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: InformationRegister_ЦеныНоменклатуры
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_prices', function (Blueprint $table) {
            $table->comment('Цены номенклатуры');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_prices_period_ix')->comment('Период');
            $table->uuid('recorder_uuid')->nullable()->comment('Регистратор');
            $table->string('recorder_type')->nullable()->comment('Тип регистратора');
            $table->integer('line_no')->nullable()->comment('Номер строки');
            $table->boolean('active')->default(true)->comment('Активность');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('actual_markup', 18, 2)->nullable()->comment('Фактическая наценка');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_prices_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'reg_prices_counterparty_ix');
            $table->index('product_uuid', 'reg_prices_product_ix');
            $table->index('price_category_uuid', 'reg_prices_price_category_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_prices');
    }
};
