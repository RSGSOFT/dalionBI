<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_УстановкаЦенНоменклатурыПоставщика
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_supplier_price_lists', function (Blueprint $table) {
            $table->comment('Установка цен номенклатуры поставщика');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_supplier_price_lists_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_supplier_price_lists_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'doc_supplier_price_lists_counterparty_ix');
        });

        Schema::create('doc_supplier_price_lists_items', function (Blueprint $table) {
            $table->comment('Установка цен номенклатуры поставщика: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->text('supplier_product')->nullable()->comment('Номенклатура поставщика');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->bigInteger('supplier_product_code')->nullable()->comment('Код номенклатуры поставщика');
            $table->decimal('deviation_minus', 18, 2)->nullable()->comment('Отклонение минус');
            $table->decimal('deviation_plus', 18, 2)->nullable()->comment('Отклонение плюс');
            $table->primary(['parent_uuid', 'line_no'], 'doc_supplier_price_lists_items_pk');
            $table->foreign('parent_uuid', 'doc_supplier_price_lists_items_fk')->references('uuid')->on('doc_supplier_price_lists')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_supplier_price_lists_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_supplier_price_lists_items');
        Schema::dropIfExists('doc_supplier_price_lists');
    }
};
