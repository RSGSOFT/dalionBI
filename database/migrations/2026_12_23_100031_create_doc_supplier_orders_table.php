<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ЗаказПоставщику
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_supplier_orders', function (Blueprint $table) {
            $table->comment('Заказ поставщику');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_supplier_orders_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->date('delivery_date')->nullable()->comment('Дата поставки');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->boolean('amount_includes_vat')->nullable()->comment('Сумма включает НДС');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->decimal('settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов');
            $table->bigInteger('settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов');
            $table->boolean('pick_supplier_prices')->nullable()->comment('Подбирать цены поставщиков');
            $table->string('tsd_document_id')->nullable()->comment('ИД документа в ТСД');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->text('letter_text')->nullable()->comment('Комментарий к заказу при отправке по электронной почте');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_supplier_orders_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_supplier_orders_company_ix');
            $table->index('counterparty_uuid', 'doc_supplier_orders_counterparty_ix');
            $table->index('contract_uuid', 'doc_supplier_orders_contract_ix');
            $table->index('warehouse_uuid', 'doc_supplier_orders_warehouse_ix');
        });

        Schema::create('doc_supplier_orders_items', function (Blueprint $table) {
            $table->comment('Заказ поставщику: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('price', 20, 4)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_supplier_orders_items_pk');
            $table->foreign('parent_uuid', 'doc_supplier_orders_items_fk')->references('uuid')->on('doc_supplier_orders')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_supplier_orders_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_supplier_orders_items');
        Schema::dropIfExists('doc_supplier_orders');
    }
};
