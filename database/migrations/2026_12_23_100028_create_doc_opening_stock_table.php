<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ВводОстатковТовары
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_opening_stock', function (Blueprint $table) {
            $table->comment('Ввод остатков товаров');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_opening_stock_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->integer('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->boolean('amount_includes_vat')->nullable()->comment('Сумма включает НДС');
            $table->boolean('use_vat')->nullable()->comment('Учитывать НДС');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_opening_stock_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_opening_stock_company_ix');
            $table->index('warehouse_uuid', 'doc_opening_stock_warehouse_ix');
        });

        Schema::create('doc_opening_stock_items', function (Blueprint $table) {
            $table->comment('Ввод остатков товаров: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->uuid('customs_declaration_uuid')->nullable()->comment('Номер ГТД');
            $table->date('shelf_life')->nullable()->comment('Срок годности');
            $table->uuid('country_of_origin_uuid')->nullable()->comment('Страна происхождения');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->primary(['parent_uuid', 'line_no'], 'doc_opening_stock_items_pk');
            $table->foreign('parent_uuid', 'doc_opening_stock_items_fk')->references('uuid')->on('doc_opening_stock')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_opening_stock_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_opening_stock_items');
        Schema::dropIfExists('doc_opening_stock');
    }
};
