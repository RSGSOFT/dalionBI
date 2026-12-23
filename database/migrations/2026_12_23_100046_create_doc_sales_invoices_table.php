<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_РасходнаяНакладная
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_sales_invoices', function (Blueprint $table) {
            $table->comment('Расходная накладная');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_sales_invoices_date_ix')->comment('Дата');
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
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->decimal('settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов');
            $table->bigInteger('settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->uuid('consignee_uuid')->nullable()->comment('Грузополучатель');
            $table->uuid('invoice_uuid')->nullable()->comment('Счет');
            $table->date('payment_date')->nullable()->comment('Дата оплаты');
            $table->boolean('created_from_transfer')->nullable()->comment('Сформирован из перемещения');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_sales_invoices_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('contract_uuid', 'doc_sales_invoices_contract_ix');
            $table->index('warehouse_uuid', 'doc_sales_invoices_warehouse_ix');
            $table->index('company_uuid', 'doc_sales_invoices_company_ix');
            $table->index('price_category_uuid', 'doc_sales_invoices_price_category_ix');
            $table->index('counterparty_uuid', 'doc_sales_invoices_counterparty_ix');
        });

        Schema::create('doc_sales_invoices_items', function (Blueprint $table) {
            $table->comment('Расходная накладная: Товары');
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
            $table->decimal('discount_percent', 18, 2)->nullable()->comment('% скидки');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->decimal('discount_amount', 18, 2)->nullable()->comment('Сумма скидки');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_sales_invoices_items_pk');
            $table->foreign('parent_uuid', 'doc_sales_invoices_items_fk')->references('uuid')->on('doc_sales_invoices')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_sales_invoices_items_product_ix');
        });

        Schema::create('doc_sales_invoices_services', function (Blueprint $table) {
            $table->comment('Расходная накладная: Услуги');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->string('content')->nullable()->comment('Содержание');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->integer('row_id')->nullable()->comment('Идентификатор строки');
            $table->decimal('discount_amount', 18, 2)->nullable()->comment('Сумма скидки');
            $table->decimal('discount_percent', 18, 2)->nullable()->comment('% скидки');
            $table->decimal('amount_before_discount', 18, 2)->nullable()->comment('Сумма без скидки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_sales_invoices_services_pk');
            $table->foreign('parent_uuid', 'doc_sales_invoices_services_fk')->references('uuid')->on('doc_sales_invoices')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_sales_invoices_services_product_ix');
        });

        Schema::create('doc_sales_invoices_package_barcodes', function (Blueprint $table) {
            $table->comment('Расходная накладная: Штрихкоды упаковок');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->boolean('is_scanned')->nullable()->comment('Считана');
            $table->boolean('added_manually')->nullable()->comment('Добавлена вручную');
            $table->string('gtin')->nullable()->comment('GTIN');
            $table->string('serial_number')->nullable()->comment('Серийный номер');
            $table->text('barcode')->nullable()->comment('Штрихкод');
            $table->primary(['parent_uuid', 'line_no'], 'doc_sales_invoices_package_barcodes_pk');
            $table->foreign('parent_uuid', 'doc_sales_invoices_package_barcodes_fk')->references('uuid')->on('doc_sales_invoices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_sales_invoices_package_barcodes');
        Schema::dropIfExists('doc_sales_invoices_services');
        Schema::dropIfExists('doc_sales_invoices_items');
        Schema::dropIfExists('doc_sales_invoices');
    }
};
