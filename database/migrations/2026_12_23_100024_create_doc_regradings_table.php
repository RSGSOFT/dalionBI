<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_АктПересортицы
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_regradings', function (Blueprint $table) {
            $table->comment('Акт пересортицы');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_regradings_date_ix')->comment('Дата');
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
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->boolean('close_overruns')->nullable()->comment('Закрывать превышения');
            $table->boolean('inherit_vat')->nullable()->comment('Наследовать НДС');
            $table->uuid('overrun_expense_item_uuid')->nullable()->comment('Статья затрат для превышений');
            $table->boolean('receive_at_purchase_price')->nullable()->comment('Приходовать по закупочной цене');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->boolean('register_purchase_prices')->nullable()->comment('Регистрировать закупочные цены');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_regradings_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_regradings_company_ix');
            $table->index('warehouse_uuid', 'doc_regradings_warehouse_ix');
        });

        Schema::create('doc_regradings_items', function (Blueprint $table) {
            $table->comment('Акт пересортицы: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('new_product_uuid')->nullable()->comment('Новая номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('new_characteristic_uuid')->nullable()->comment('Новая характеристика номенклатуры');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->uuid('new_unit_uuid')->nullable()->comment('Новая единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('new_factor', 18, 3)->nullable()->comment('Новый коэффициент');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('new_quantity', 18, 3)->nullable()->comment('Новое количество');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->bigInteger('new_packages')->nullable()->comment('Новое количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->uuid('new_package_unit_uuid')->nullable()->comment('Новая единица измерения мест');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->decimal('write_off_price', 18, 2)->nullable()->comment('Цена списания');
            $table->decimal('write_off_amount', 18, 2)->nullable()->comment('Сумма списания');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->primary(['parent_uuid', 'line_no'], 'doc_regradings_items_pk');
            $table->foreign('parent_uuid', 'doc_regradings_items_fk')->references('uuid')->on('doc_regradings')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_regradings_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_regradings_items');
        Schema::dropIfExists('doc_regradings');
    }
};
