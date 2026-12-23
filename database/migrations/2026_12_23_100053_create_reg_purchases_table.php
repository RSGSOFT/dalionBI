<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: AccumulationRegister_Закупки
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_purchases', function (Blueprint $table) {
            $table->comment('Закупки');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_purchases_period_ix')->comment('Период');
            $table->uuid('recorder_uuid')->nullable()->comment('Регистратор');
            $table->string('recorder_type')->nullable()->comment('Тип регистратора');
            $table->integer('line_no')->nullable()->comment('Номер строки');
            $table->boolean('active')->default(true)->comment('Активность');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('cost', 18, 2)->nullable()->comment('Стоимость');
            $table->decimal('accounting_amount', 18, 2)->nullable()->comment('Сумма учетная');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->uuid('incoming_document_uuid')->nullable()->comment('Приходный документ');
            $table->string('incoming_document_type')->nullable()->comment('Приходный документ (тип)');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_purchases_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('product_uuid', 'reg_purchases_product_ix');
            $table->index('contract_uuid', 'reg_purchases_contract_ix');
            $table->index('warehouse_uuid', 'reg_purchases_warehouse_ix');
            $table->index('company_uuid', 'reg_purchases_company_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_purchases');
    }
};
