<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ОтгрузкаТоваровСоСклада
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_warehouse_shipments', function (Blueprint $table) {
            $table->comment('Отгрузка товаров со склада');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_warehouse_shipments_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->uuid('sales_invoice_uuid')->nullable()->comment('Расходная накладная');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_warehouse_shipments_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_warehouse_shipments_company_ix');
            $table->index('warehouse_uuid', 'doc_warehouse_shipments_warehouse_ix');
        });

        Schema::create('doc_warehouse_shipments_items', function (Blueprint $table) {
            $table->comment('Отгрузка товаров со склада: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->primary(['parent_uuid', 'line_no'], 'doc_warehouse_shipments_items_pk');
            $table->foreign('parent_uuid', 'doc_warehouse_shipments_items_fk')->references('uuid')->on('doc_warehouse_shipments')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_warehouse_shipments_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_warehouse_shipments_items');
        Schema::dropIfExists('doc_warehouse_shipments');
    }
};
