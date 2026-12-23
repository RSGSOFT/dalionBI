<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ОтчетКассовойСмены
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_shift_reports', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_shift_reports_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->boolean('amount_includes_vat')->nullable()->comment('Сумма включает НДС');
            $table->uuid('cashbox_uuid')->nullable()->comment('Касса');
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->uuid('cash_flow_item_uuid')->nullable()->comment('Статья ДДС');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->decimal('settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов');
            $table->bigInteger('settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->decimal('cash_amount', 18, 2)->nullable()->comment('Сумма наличные');
            $table->decimal('cashless_amount', 18, 2)->nullable()->comment('Сумма безналичные');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->decimal('sale_amount', 18, 2)->nullable()->comment('Сумма продажи');
            $table->decimal('return_amount', 18, 2)->nullable()->comment('Сумма возврата');
            $table->uuid('linked_oks_uuid')->nullable()->comment('Связанный ОКС');
            $table->decimal('discount_amount', 18, 2)->nullable()->comment('Сумма скидки');
            $table->boolean('auto_cash_receipt_on_retail_sale')->nullable()->comment('Автоматически приходовать деньги в кассу при розничной продаже');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->decimal('pos_rounding_amount', 18, 2)->nullable()->comment('Сумма округлений ККМ');
            $table->uuid('utm_uuid')->nullable()->comment('УТМ');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_shift_reports_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_shift_reports_company_ix');
            $table->index('price_category_uuid', 'doc_shift_reports_price_category_ix');
            $table->index('warehouse_uuid', 'doc_shift_reports_warehouse_ix');
            $table->index('counterparty_uuid', 'doc_shift_reports_counterparty_ix');
            $table->index('contract_uuid', 'doc_shift_reports_contract_ix');
        });

        Schema::create('doc_shift_reports_items', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Товары');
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
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_items_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_items_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_shift_reports_items_product_ix');
            $table->index('company_uuid', 'doc_shift_reports_items_company_ix');
            $table->index('contract_uuid', 'doc_shift_reports_items_contract_ix');
        });

        Schema::create('doc_shift_reports_services', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Услуги');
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
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_services_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_services_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_shift_reports_services_product_ix');
            $table->index('company_uuid', 'doc_shift_reports_services_company_ix');
            $table->index('contract_uuid', 'doc_shift_reports_services_contract_ix');
        });

        Schema::create('doc_shift_reports_payments', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Оплата');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('payment_type_uuid')->nullable()->comment('Вид оплаты');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->decimal('commission_percent', 18, 2)->nullable()->comment('Процент комиссии');
            $table->decimal('commission_amount', 18, 2)->nullable()->comment('Сумма комиссии');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_payments_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_payments_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('counterparty_uuid', 'doc_shift_reports_payments_counterparty_ix');
            $table->index('contract_uuid', 'doc_shift_reports_payments_contract_ix');
        });

        Schema::create('doc_shift_reports_return_items', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Товары возврат');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_return_items_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_return_items_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_shift_reports_return_items_product_ix');
            $table->index('company_uuid', 'doc_shift_reports_return_items_company_ix');
            $table->index('contract_uuid', 'doc_shift_reports_return_items_contract_ix');
        });

        Schema::create('doc_shift_reports_receipts', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Чеки');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('receipt_uuid')->nullable()->comment('Чек');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_receipts_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_receipts_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
        });

        Schema::create('doc_shift_reports_summary_amounts', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Сводные суммы');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('cash_register_uuid')->nullable()->comment('Торговое оборудование');
            $table->bigInteger('pos_number')->nullable()->comment('Номер РМ');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->bigInteger('shift_number')->nullable()->comment('Номер смены');
            $table->decimal('revenue_amount', 18, 2)->nullable()->comment('Сумма выручки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_summary_amounts_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_summary_amounts_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('company_uuid', 'doc_shift_reports_summary_amounts_company_ix');
            $table->index('warehouse_uuid', 'doc_shift_reports_summary_amounts_warehouse_ix');
        });

        Schema::create('doc_shift_reports_certificates', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Сертификаты');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('certificate_type_uuid')->nullable()->comment('Вид сертификата');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->decimal('quantity_used', 18, 3)->nullable()->comment('Количество использовано');
            $table->decimal('used_amount', 18, 2)->nullable()->comment('Сумма использовано');
            $table->date('valid_until')->nullable()->comment('Срок действия');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_certificates_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_certificates_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('company_uuid', 'doc_shift_reports_certificates_company_ix');
            $table->index('contract_uuid', 'doc_shift_reports_certificates_contract_ix');
            $table->index('product_uuid', 'doc_shift_reports_certificates_product_ix');
        });

        Schema::create('doc_shift_reports_container_openings', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Вскрытие тары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->bigInteger('quantity')->nullable()->comment('Количество');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_container_openings_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_container_openings_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_shift_reports_container_openings_product_ix');
        });

        Schema::create('doc_shift_reports_mark_data', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Данные марок');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->dateTime('date')->nullable()->comment('Дата');
            $table->string('mark')->nullable()->comment('Марка');
            $table->string('egais_code')->nullable()->comment('Код ЕГАИС');
            $table->boolean('is_return')->nullable()->comment('Возврат');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_mark_data_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_mark_data_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
        });

        Schema::create('doc_shift_reports_ismp_data', function (Blueprint $table) {
            $table->comment('Отчет кассовой смены: Данные ИС МП');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика');
            $table->dateTime('date')->nullable()->comment('Дата');
            $table->boolean('is_return')->nullable()->comment('Возврат');
            $table->string('ismp_category')->nullable()->comment('Объект маркировки');
            $table->text('marking_code')->nullable()->comment('Код маркировки');
            $table->boolean('aggregate')->nullable()->comment('Агрегат');
            $table->primary(['parent_uuid', 'line_no'], 'doc_shift_reports_ismp_data_pk');
            $table->foreign('parent_uuid', 'doc_shift_reports_ismp_data_fk')->references('uuid')->on('doc_shift_reports')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_shift_reports_ismp_data_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_shift_reports_ismp_data');
        Schema::dropIfExists('doc_shift_reports_mark_data');
        Schema::dropIfExists('doc_shift_reports_container_openings');
        Schema::dropIfExists('doc_shift_reports_certificates');
        Schema::dropIfExists('doc_shift_reports_summary_amounts');
        Schema::dropIfExists('doc_shift_reports_receipts');
        Schema::dropIfExists('doc_shift_reports_return_items');
        Schema::dropIfExists('doc_shift_reports_payments');
        Schema::dropIfExists('doc_shift_reports_services');
        Schema::dropIfExists('doc_shift_reports_items');
        Schema::dropIfExists('doc_shift_reports');
    }
};
