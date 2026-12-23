<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: AccumulationRegister_СписанныеТовары
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_goods_written_off', function (Blueprint $table) {
            $table->comment('Списанные товары');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_goods_written_off_period_ix')->comment('Период');
            $table->uuid('recorder_uuid')->nullable()->comment('Регистратор');
            $table->string('recorder_type')->nullable()->comment('Тип регистратора');
            $table->integer('line_no')->nullable()->comment('Номер строки');
            $table->boolean('active')->default(true)->comment('Активность');
            $table->decimal('cost', 18, 2)->nullable()->comment('Стоимость');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('accounting_amount', 18, 2)->nullable()->comment('Сумма учетная');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->uuid('supplier_contract_uuid')->nullable()->comment('Договор поставщика');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_goods_written_off_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('product_uuid', 'reg_goods_written_off_product_ix');
            $table->index('company_uuid', 'reg_goods_written_off_company_ix');
            $table->index('warehouse_uuid', 'reg_goods_written_off_warehouse_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_goods_written_off');
    }
};
