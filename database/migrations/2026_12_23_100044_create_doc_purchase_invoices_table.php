<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ПриходнаяНакладная
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_purchase_invoices', function (Blueprint $table) {
            $table->comment('Приходная накладная');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_purchase_invoices_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->boolean('register_supplier_prices')->nullable()->comment('Регистрировать цены поставщика');
            $table->boolean('amount_includes_vat')->nullable()->comment('Сумма включает НДС');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->decimal('settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов');
            $table->bigInteger('settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->string('incoming_number')->nullable()->comment('Входящий номер');
            $table->string('invoice_number')->nullable()->comment('Номер счета фактуры');
            $table->date('invoice_date')->nullable()->comment('Дата счета фактуры');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->date('payment_date')->nullable()->comment('Дата оплаты');
            $table->boolean('pick_supplier_prices')->nullable()->comment('Подбирать цены поставщиков');
            $table->uuid('supplier_order_uuid')->nullable()->comment('Заказ поставщику');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->uuid('alcohol_license_uuid')->nullable()->comment('Лицензия на алкоголь');
            $table->string('tsd_document_id')->nullable()->comment('ИД документа в ТСД');
            $table->boolean('created_from_transfer')->nullable()->comment('Сформирован из перемещения');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->string('edoc_incoming_number')->nullable()->comment('Номер входящего документа электронного обмена');
            $table->dateTime('edoc_incoming_date')->nullable()->comment('Дата входящего документа электронного обмена');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->boolean('register_purchase_prices')->nullable()->comment('Регистрировать закупочные цены');
            $table->boolean('has_discrepancies')->nullable()->comment('Есть расхождения');
            $table->boolean('has_primary_document')->nullable()->comment('Есть первичный документ');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_purchase_invoices_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('warehouse_uuid', 'doc_purchase_invoices_warehouse_ix');
            $table->index('contract_uuid', 'doc_purchase_invoices_contract_ix');
            $table->index('company_uuid', 'doc_purchase_invoices_company_ix');
            $table->index('counterparty_uuid', 'doc_purchase_invoices_counterparty_ix');
        });

        Schema::create('doc_purchase_invoices_items', function (Blueprint $table) {
            $table->comment('Приходная накладная: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('price', 20, 4)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->date('shelf_life')->nullable()->comment('Срок годности');
            $table->uuid('customs_declaration_uuid')->nullable()->comment('Номер ГТД');
            $table->uuid('country_of_origin_uuid')->nullable()->comment('Страна происхождения');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_purchase_invoices_items_pk');
            $table->foreign('parent_uuid', 'doc_purchase_invoices_items_fk')->references('uuid')->on('doc_purchase_invoices')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_purchase_invoices_items_product_ix');
            $table->index('warehouse_uuid', 'doc_purchase_invoices_items_warehouse_ix');
        });

        Schema::create('doc_purchase_invoices_services', function (Blueprint $table) {
            $table->comment('Приходная накладная: Услуги');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->string('content')->nullable()->comment('Содержание');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('price', 20, 4)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->boolean('allocate_to_cost')->nullable()->comment('Разносить на себестоимость товаров');
            $table->primary(['parent_uuid', 'line_no'], 'doc_purchase_invoices_services_pk');
            $table->foreign('parent_uuid', 'doc_purchase_invoices_services_fk')->references('uuid')->on('doc_purchase_invoices')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_purchase_invoices_services_product_ix');
            $table->index('counterparty_uuid', 'doc_purchase_invoices_services_counterparty_ix');
            $table->index('contract_uuid', 'doc_purchase_invoices_services_contract_ix');
        });

        Schema::create('doc_purchase_invoices_containers', function (Blueprint $table) {
            $table->comment('Приходная накладная: Тара');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('quantity')->nullable()->comment('Количество');
            $table->decimal('price', 20, 4)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_purchase_invoices_containers_pk');
            $table->foreign('parent_uuid', 'doc_purchase_invoices_containers_fk')->references('uuid')->on('doc_purchase_invoices')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_purchase_invoices_containers_product_ix');
        });

        Schema::create('doc_purchase_invoices_supplier_data', function (Blueprint $table) {
            $table->comment('Приходная накладная: Данные поставщика');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('price', 20, 4)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->uuid('customs_declaration_uuid')->nullable()->comment('Номер ГТД');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->boolean('service')->nullable()->comment('Услуга');
            $table->primary(['parent_uuid', 'line_no'], 'doc_purchase_invoices_supplier_data_pk');
            $table->foreign('parent_uuid', 'doc_purchase_invoices_supplier_data_fk')->references('uuid')->on('doc_purchase_invoices')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_purchase_invoices_supplier_data_product_ix');
        });

        Schema::create('doc_purchase_invoices_package_barcodes', function (Blueprint $table) {
            $table->comment('Приходная накладная: Штрихкоды упаковок');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->boolean('is_scanned')->nullable()->comment('Считана');
            $table->boolean('added_manually')->nullable()->comment('Добавлена вручную');
            $table->string('gtin')->nullable()->comment('GTIN');
            $table->string('serial_number')->nullable()->comment('Серийный номер');
            $table->text('barcode')->nullable()->comment('Штрихкод');
            $table->primary(['parent_uuid', 'line_no'], 'doc_purchase_invoices_package_barcodes_pk');
            $table->foreign('parent_uuid', 'doc_purchase_invoices_package_barcodes_fk')->references('uuid')->on('doc_purchase_invoices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_purchase_invoices_package_barcodes');
        Schema::dropIfExists('doc_purchase_invoices_supplier_data');
        Schema::dropIfExists('doc_purchase_invoices_containers');
        Schema::dropIfExists('doc_purchase_invoices_services');
        Schema::dropIfExists('doc_purchase_invoices_items');
        Schema::dropIfExists('doc_purchase_invoices');
    }
};
