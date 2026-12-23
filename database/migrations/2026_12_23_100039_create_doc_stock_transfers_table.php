<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ПеремещениеТоваров
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_stock_transfers', function (Blueprint $table) {
            $table->comment('Перемещение товаров');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_stock_transfers_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('recipient_warehouse_uuid')->nullable()->comment('Склад получатель');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->uuid('request_document_uuid')->nullable()->comment('Документ заявка');
            $table->boolean('inter_company_transfer')->nullable()->comment('Перемещение между фирмами');
            $table->uuid('recipient_company_uuid')->nullable()->comment('Фирма получатель');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->boolean('amount_includes_vat')->nullable()->comment('Сумма включает НДС');
            $table->uuid('recipient_counterparty_uuid')->nullable()->comment('Контрагент получатель');
            $table->uuid('recipient_contract_uuid')->nullable()->comment('Договор контрагента получатель');
            $table->decimal('settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов');
            $table->bigInteger('settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов');
            $table->uuid('sender_counterparty_uuid')->nullable()->comment('Контрагент(фирма-отправитель)');
            $table->uuid('sender_contract_uuid')->nullable()->comment('Договор контрагента (фирма-отправитель)');
            $table->decimal('sender_settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов отправитель');
            $table->bigInteger('sender_settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов отправитель');
            $table->boolean('register_purchase_prices')->nullable()->comment('Регистрировать закупочные цены');
            $table->boolean('keep_cost_on_inter_company_transfer')->nullable()->comment('Сохранять себестоимость при перемещении между фирмами');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->boolean('no_confirmation_required')->nullable()->comment('Не требуется подтверждение');
            $table->uuid('license_uuid')->nullable()->comment('Лицензия');
            $table->uuid('recipient_license_uuid')->nullable()->comment('Лицензия получатель');
            $table->boolean('has_marked_goods')->nullable()->comment('Есть маркированные товары');
            $table->boolean('check_marked_transfer')->nullable()->comment('Проверять передачу маркированной продукции');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_stock_transfers_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('warehouse_uuid', 'doc_stock_transfers_warehouse_ix');
            $table->index('company_uuid', 'doc_stock_transfers_company_ix');
            $table->index('price_category_uuid', 'doc_stock_transfers_price_category_ix');
        });

        Schema::create('doc_stock_transfers_items', function (Blueprint $table) {
            $table->comment('Перемещение товаров: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->primary(['parent_uuid', 'line_no'], 'doc_stock_transfers_items_pk');
            $table->foreign('parent_uuid', 'doc_stock_transfers_items_fk')->references('uuid')->on('doc_stock_transfers')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_stock_transfers_items_product_ix');
        });

        Schema::create('doc_stock_transfers_containers', function (Blueprint $table) {
            $table->comment('Перемещение товаров: Тара');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('quantity')->nullable()->comment('Количество');
            $table->decimal('price', 20, 4)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_stock_transfers_containers_pk');
            $table->foreign('parent_uuid', 'doc_stock_transfers_containers_fk')->references('uuid')->on('doc_stock_transfers')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_stock_transfers_containers_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_stock_transfers_containers');
        Schema::dropIfExists('doc_stock_transfers_items');
        Schema::dropIfExists('doc_stock_transfers');
    }
};
