<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_АктПереоценки
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_revaluations', function (Blueprint $table) {
            $table->comment('Акт переоценки');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_revaluations_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->boolean('save_pricing')->nullable()->comment('Записывать расценку');
            $table->uuid('created_on_device_uuid')->nullable()->comment('ТО создания');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->boolean('suspends_discounts')->nullable()->comment('Приостанавливает скидки');
            $table->date('promo_start_date')->nullable()->comment('Дата начала акции');
            $table->date('promo_end_date')->nullable()->comment('Дата окончания акции');
            $table->boolean('change_flag')->nullable()->comment('Флаг изменения');
            $table->boolean('created_from_group_act')->nullable()->comment('Создан из акта по группе');
            $table->date('modified_date')->nullable()->comment('Дата модификации');
            $table->uuid('modified_by_uuid')->nullable()->comment('Автор модификации');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_revaluations_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('price_category_uuid', 'doc_revaluations_price_category_ix');
        });

        Schema::create('doc_revaluations_items', function (Blueprint $table) {
            $table->comment('Акт переоценки: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->decimal('actual_markup', 18, 2)->nullable()->comment('Фактическая наценка');
            $table->decimal('purchase_price', 18, 2)->nullable()->comment('Закупочная цена');
            $table->decimal('cost', 18, 2)->nullable()->comment('Себестоимость');
            $table->decimal('old_markup', 18, 2)->nullable()->comment('Старая наценка');
            $table->date('promo_stop_date')->nullable()->comment('Дата прекращения акции');
            $table->string('promo_stop_reason')->nullable()->comment('Причина прекращения акции');
            $table->primary(['parent_uuid', 'line_no'], 'doc_revaluations_items_pk');
            $table->foreign('parent_uuid', 'doc_revaluations_items_fk')->references('uuid')->on('doc_revaluations')->cascadeOnDelete();
            $table->index('product_uuid', 'doc_revaluations_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_revaluations_items');
        Schema::dropIfExists('doc_revaluations');
    }
};
