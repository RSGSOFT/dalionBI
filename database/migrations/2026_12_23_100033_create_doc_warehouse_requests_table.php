<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ЗаявкаНаСклад
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_warehouse_requests', function (Blueprint $table) {
            $table->comment('Заявка на склад');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_warehouse_requests_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->date('valid_until')->nullable()->comment('Срок действия');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_warehouse_requests_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_warehouse_requests_company_ix');
            $table->index('store_uuid', 'doc_warehouse_requests_store_ix');
            $table->index('warehouse_uuid', 'doc_warehouse_requests_warehouse_ix');
        });

        Schema::create('doc_warehouse_requests_items', function (Blueprint $table) {
            $table->comment('Заявка на склад: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_warehouse_requests_items_pk');
            $table->foreign('parent_uuid', 'doc_warehouse_requests_items_fk')->references('uuid')->on('doc_warehouse_requests')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_warehouse_requests_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_warehouse_requests_items');
        Schema::dropIfExists('doc_warehouse_requests');
    }
};
