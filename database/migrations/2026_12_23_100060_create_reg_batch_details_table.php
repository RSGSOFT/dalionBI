<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: InformationRegister_РеквизитыПартийНоменклатуры
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_batch_details', function (Blueprint $table) {
            $table->comment('Реквизиты партий номенклатуры');
            $table->id();
            $table->date('shelf_life')->nullable()->comment('Срок годности');
            $table->uuid('customs_declaration_uuid')->nullable()->comment('Номер ГТД');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->dateTime('batch_date')->nullable()->comment('Дата партии');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('cost', 18, 2)->nullable()->comment('Стоимость');
            $table->uuid('country_of_origin_uuid')->nullable()->comment('Страна происхождения');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->string('batch_status')->nullable()->comment('Статус партии');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->boolean('is_active_record')->nullable()->comment('Активная запись');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->uuid('incoming_document_uuid')->nullable()->comment('Приходный документ');
            $table->string('incoming_document_type')->nullable()->comment('Приходный документ (тип)');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_batch_details_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('product_uuid', 'reg_batch_details_product_ix');
            $table->index('contract_uuid', 'reg_batch_details_contract_ix');
            $table->index('warehouse_uuid', 'reg_batch_details_warehouse_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_batch_details');
    }
};
