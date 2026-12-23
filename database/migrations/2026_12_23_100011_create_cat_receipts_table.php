<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Чеки
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_receipts', function (Blueprint $table) {
            $table->comment('Чеки');
            $table->uuid('uuid')->primary();
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->bigInteger('number')->nullable()->comment('Номер');
            $table->dateTime('open_date')->nullable()->comment('Дата открытия');
            $table->dateTime('close_date')->nullable()->comment('Дата закрытия');
            $table->string('check_type')->nullable()->comment('Тип чека');
            $table->bigInteger('cashier_code')->nullable()->comment('Кассир');
            $table->uuid('device_uuid')->nullable()->comment('ТО');
            $table->string('status')->nullable()->comment('Статус');
            $table->bigInteger('pos_number')->nullable()->comment('Номер РМ');
            $table->uuid('client_uuid')->nullable()->comment('Клиент');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->uuid('warehouse_uuid')->nullable()->comment('Склад');
            $table->bigInteger('shift_number')->nullable()->comment('Номер смены');
            $table->uuid('cashier_uuid')->nullable()->comment('Кассир ККМ');
            $table->bigInteger('employee_code')->nullable()->comment('Код сотрудника');
            $table->uuid('employee_uuid')->nullable()->comment('Сотрудник');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_receipts_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('warehouse_uuid', 'cat_receipts_warehouse_ix');
            $table->index('cashier_uuid', 'cat_receipts_cashier_ix');
            $table->index('close_date', 'cat_receipts_close_date_ix');
        });

        Schema::create('cat_receipts_items', function (Blueprint $table) {
            $table->comment('Чеки: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->decimal('price', 18, 2)->nullable()->comment('Цена');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->decimal('discount_amount', 18, 2)->nullable()->comment('Сумма скидки');
            $table->decimal('quantity', 18, 3)->nullable()->comment('Количество');
            $table->decimal('discount_raw', 18, 2)->nullable()->comment('Сумма скидки без округления');
            $table->decimal('rounding', 18, 2)->nullable()->comment('Сумма округления');
            $table->boolean('storno')->nullable()->comment('Сторно');
            $table->integer('position')->nullable()->comment('Номер позиции');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('department_uuid')->nullable()->comment('Отдел');
            $table->primary(['parent_uuid', 'line_no'], 'cat_receipts_items_pk');
            $table->foreign('parent_uuid', 'cat_receipts_items_fk')->references('uuid')->on('cat_receipts')->cascadeOnDelete();
            $table->index('product_uuid', 'cat_receipts_items_product_ix');
            $table->index('company_uuid', 'cat_receipts_items_company_ix');
        });

        Schema::create('cat_receipts_discounts', function (Blueprint $table) {
            $table->comment('Чеки: Скидки');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->string('discount_type')->nullable()->comment('Тип скидки');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->bigInteger('discount_group_code')->nullable()->comment('Код группы скидок');
            $table->bigInteger('discount_code')->nullable()->comment('Код скидки');
            $table->boolean('on_check')->nullable()->comment('Скидка на чек');
            $table->integer('item_position')->nullable()->comment('Номер позиции товара');
            $table->uuid('discount_uuid')->nullable()->comment('Скидка');
            $table->primary(['parent_uuid', 'line_no'], 'cat_receipts_discounts_pk');
            $table->foreign('parent_uuid', 'cat_receipts_discounts_fk')->references('uuid')->on('cat_receipts')->cascadeOnDelete();
        });

        Schema::create('cat_receipts_payments', function (Blueprint $table) {
            $table->comment('Чеки: Оплата');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('payment_type_uuid')->nullable()->comment('Вид оплаты');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->primary(['parent_uuid', 'line_no'], 'cat_receipts_payments_pk');
            $table->foreign('parent_uuid', 'cat_receipts_payments_fk')->references('uuid')->on('cat_receipts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_receipts_payments');
        Schema::dropIfExists('cat_receipts_discounts');
        Schema::dropIfExists('cat_receipts_items');
        Schema::dropIfExists('cat_receipts');
    }
};
