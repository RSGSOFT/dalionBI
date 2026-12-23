<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ВозвратТоваровОтПокупателя
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_customer_returns', function (Blueprint $table) {
            $table->comment('Возврат товаров от покупателя');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_customer_returns_date_ix')->comment('Дата');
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
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->string('invoice_number')->nullable()->comment('Номер счета фактуры');
            $table->date('invoice_date')->nullable()->comment('Дата счета фактуры');
            $table->string('incoming_number')->nullable()->comment('Входящий номер');
            $table->boolean('is_cash_return')->nullable()->comment('Возврат по кассе');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->decimal('cash_amount', 18, 2)->nullable()->comment('Сумма наличные');
            $table->decimal('cashless_amount', 18, 2)->nullable()->comment('Сумма безналичные');
            $table->uuid('oks_uuid')->nullable()->comment('ОКС');
            $table->decimal('discount_amount', 18, 2)->nullable()->comment('Сумма скидки');
            $table->date('payment_date')->nullable()->comment('Дата оплаты');
            $table->boolean('is_retail_return')->nullable()->comment('Возврат от розничного покупателя');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_customer_returns_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('contract_uuid', 'doc_customer_returns_contract_ix');
            $table->index('warehouse_uuid', 'doc_customer_returns_warehouse_ix');
            $table->index('company_uuid', 'doc_customer_returns_company_ix');
            $table->index('price_category_uuid', 'doc_customer_returns_price_category_ix');
            $table->index('counterparty_uuid', 'doc_customer_returns_counterparty_ix');
        });

        Schema::create('doc_customer_returns_items', function (Blueprint $table) {
            $table->comment('Возврат товаров от покупателя: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->uuid('receipt_batch_uuid')->nullable()->comment('Партия прихода');
            $table->decimal('cost', 18, 2)->nullable()->comment('Себестоимость');
            $table->date('shelf_life')->nullable()->comment('Срок годности');
            $table->uuid('customs_declaration_uuid')->nullable()->comment('Номер ГТД');
            $table->uuid('country_of_origin_uuid')->nullable()->comment('Страна происхождения');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->primary(['parent_uuid', 'line_no'], 'doc_customer_returns_items_pk');
            $table->foreign('parent_uuid', 'doc_customer_returns_items_fk')->references('uuid')->on('doc_customer_returns')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_customer_returns_items_product_ix');
        });

        Schema::create('doc_customer_returns_payments', function (Blueprint $table) {
            $table->comment('Возврат товаров от покупателя: Оплата');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('payment_type_uuid')->nullable()->comment('Вид оплаты');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->primary(['parent_uuid', 'line_no'], 'doc_customer_returns_payments_pk');
            $table->foreign('parent_uuid', 'doc_customer_returns_payments_fk')->references('uuid')->on('doc_customer_returns')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_customer_returns_payments');
        Schema::dropIfExists('doc_customer_returns_items');
        Schema::dropIfExists('doc_customer_returns');
    }
};
