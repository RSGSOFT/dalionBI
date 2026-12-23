<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: AccumulationRegister_ОстаткиНоменклатуры
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_stock_balances', function (Blueprint $table) {
            $table->comment('Остатки номенклатуры');
            $table->id();
            $table->date('snapshot_date')->comment('Дата снимка');
            $table->dateTime('taken_at')->comment('Время снимка');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_stock_balances_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'reg_stock_balances_company_ix');
            $table->index('warehouse_uuid', 'reg_stock_balances_warehouse_ix');
            $table->index('product_uuid', 'reg_stock_balances_product_ix');
            $table->index('snapshot_date', 'reg_stock_balances_date_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_stock_balances');
    }
};
