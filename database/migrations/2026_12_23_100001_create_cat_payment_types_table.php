<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_ВидыОплаты
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_payment_types', function (Blueprint $table) {
            $table->comment('Виды оплаты');
            $table->uuid('uuid')->primary();
            $table->bigInteger('code')->nullable()->index('cat_payment_types_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->decimal('commission_percent', 18, 2)->nullable()->comment('Процент комиссии');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->string('payment_method')->nullable()->comment('Тип оплаты');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_payment_types_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'cat_payment_types_counterparty_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_payment_types');
    }
};
