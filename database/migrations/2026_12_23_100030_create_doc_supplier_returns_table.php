<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ВозвратТоваровПоставщику
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_supplier_returns', function (Blueprint $table) {
            $table->comment('Возврат товаров поставщику');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_supplier_returns_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->boolean('amount_includes_vat')->nullable()->comment('Сумма включает НДС');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->decimal('settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов');
            $table->bigInteger('settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->boolean('pick_supplier_prices')->nullable()->comment('Подбирать цены поставщиков');
            $table->date('payment_date')->nullable()->comment('Дата оплаты');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->uuid('consignee_uuid')->nullable()->comment('Грузополучатель');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_supplier_returns_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('contract_uuid', 'doc_supplier_returns_contract_ix');
            $table->index('warehouse_uuid', 'doc_supplier_returns_warehouse_ix');
            $table->index('company_uuid', 'doc_supplier_returns_company_ix');
            $table->index('counterparty_uuid', 'doc_supplier_returns_counterparty_ix');
        });

        Schema::create('doc_supplier_returns_items', function (Blueprint $table) {
            $table->comment('Возврат товаров поставщику: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->uuid('purchase_document_uuid')->nullable()->comment('Документ закупки');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_supplier_returns_items_pk');
            $table->foreign('parent_uuid', 'doc_supplier_returns_items_fk')->references('uuid')->on('doc_supplier_returns')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_supplier_returns_items_product_ix');
        });

        Schema::create('doc_supplier_returns_containers', function (Blueprint $table) {
            $table->comment('Возврат товаров поставщику: Тара');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('quantity')->nullable()->comment('Количество');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->decimal('price', 20, 4)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->primary(['parent_uuid', 'line_no'], 'doc_supplier_returns_containers_pk');
            $table->foreign('parent_uuid', 'doc_supplier_returns_containers_fk')->references('uuid')->on('doc_supplier_returns')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_supplier_returns_containers_product_ix');
        });

        Schema::create('doc_supplier_returns_package_barcodes', function (Blueprint $table) {
            $table->comment('Возврат товаров поставщику: Штрихкоды упаковок');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->boolean('is_scanned')->nullable()->comment('Считана');
            $table->boolean('added_manually')->nullable()->comment('Добавлена вручную');
            $table->string('gtin')->nullable()->comment('GTIN');
            $table->string('serial_number')->nullable()->comment('Серийный номер');
            $table->text('barcode')->nullable()->comment('Штрихкод');
            $table->primary(['parent_uuid', 'line_no'], 'doc_supplier_returns_package_barcodes_pk');
            $table->foreign('parent_uuid', 'doc_supplier_returns_package_barcodes_fk')->references('uuid')->on('doc_supplier_returns')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_supplier_returns_package_barcodes');
        Schema::dropIfExists('doc_supplier_returns_containers');
        Schema::dropIfExists('doc_supplier_returns_items');
        Schema::dropIfExists('doc_supplier_returns');
    }
};
