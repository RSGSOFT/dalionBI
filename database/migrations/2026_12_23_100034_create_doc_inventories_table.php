<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ИнвентаризацияТовара
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_inventories', function (Blueprint $table) {
            $table->comment('Инвентаризация товара');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_inventories_date_ix')->comment('Дата');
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
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->boolean('calculate_natural_loss')->nullable()->comment('Рассчитывать ЕУ');
            $table->string('tsd_document_id')->nullable()->comment('ИД документа в ТСД');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->bigInteger('pos_incoming_doc_number')->nullable()->comment('Номер входящего документа ККМ');
            $table->dateTime('pos_incoming_doc_date')->nullable()->comment('Дата входящего документа ККМ');
            $table->boolean('register_purchase_prices')->nullable()->comment('Регистрировать закупочные цены');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_inventories_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_inventories_company_ix');
            $table->index('warehouse_uuid', 'doc_inventories_warehouse_ix');
        });

        Schema::create('doc_inventories_items', function (Blueprint $table) {
            $table->comment('Инвентаризация товара: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->bigInteger('packages')->nullable()->comment('Количество мест');
            $table->uuid('package_unit_uuid')->nullable()->comment('Единица измерения мест');
            $table->uuid('batch_uuid')->nullable()->comment('Партия');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->decimal('quantity_accounting', 18, 3)->nullable()->comment('Количество учет');
            $table->decimal('quantity_extra', 18, 3)->nullable()->comment('Количество доп учет');
            $table->decimal('accounting_factor', 18, 3)->nullable()->comment('Коэффициент учет');
            $table->uuid('accounting_unit_uuid')->nullable()->comment('Единица измерения учет');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена излишков');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->primary(['parent_uuid', 'line_no'], 'doc_inventories_items_pk');
            $table->foreign('parent_uuid', 'doc_inventories_items_fk')->references('uuid')->on('doc_inventories')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_inventories_items_product_ix');
        });

        Schema::create('doc_inventories_containers', function (Blueprint $table) {
            $table->comment('Инвентаризация товара: Тара');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->bigInteger('quantity')->nullable()->comment('Количество');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->decimal('quantity_accounting', 18, 3)->nullable()->comment('Учетное количество');
            $table->decimal('quantity_extra', 18, 3)->nullable()->comment('Доприходуемое количество');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена излишков');
            $table->primary(['parent_uuid', 'line_no'], 'doc_inventories_containers_pk');
            $table->foreign('parent_uuid', 'doc_inventories_containers_fk')->references('uuid')->on('doc_inventories')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_inventories_containers_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_inventories_containers');
        Schema::dropIfExists('doc_inventories_items');
        Schema::dropIfExists('doc_inventories');
    }
};
