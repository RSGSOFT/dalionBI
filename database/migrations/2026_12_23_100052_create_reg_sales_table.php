<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: AccumulationRegister_Продажи
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_sales', function (Blueprint $table) {
            $table->comment('Продажи');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_sales_period_ix')->comment('Период');
            $table->uuid('recorder_uuid')->nullable()->comment('Регистратор');
            $table->string('recorder_type')->nullable()->comment('Тип регистратора');
            $table->integer('line_no')->nullable()->comment('Номер строки');
            $table->boolean('active')->default(true)->comment('Активность');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('cost', 18, 2)->nullable()->comment('Себестоимость');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->decimal('discount_amount', 18, 2)->nullable()->comment('Сумма скидки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->uuid('incoming_document_uuid')->nullable()->comment('Приходный документ');
            $table->string('incoming_document_type')->nullable()->comment('Приходный документ (тип)');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_sales_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('product_uuid', 'reg_sales_product_ix');
            $table->index('company_uuid', 'reg_sales_company_ix');
            $table->index('warehouse_uuid', 'reg_sales_warehouse_ix');
            $table->index('contract_uuid', 'reg_sales_contract_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_sales');
    }
};
