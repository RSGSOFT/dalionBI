<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_ДоговорыКонтрагентов
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_contracts', function (Blueprint $table) {
            $table->comment('Договоры контрагентов');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_contracts_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('owner_uuid')->nullable()->index('cat_contracts_owner_ix')->comment('Владелец');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->date('date')->nullable()->comment('Дата');
            $table->uuid('settlement_currency_uuid')->nullable()->comment('Валюта взаиморасчетов');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->date('contract_start_date')->nullable()->comment('Дата начала действия договора');
            $table->date('contract_end_date')->nullable()->comment('Дата окончания действия договора');
            $table->date('contract_termination_date')->nullable()->comment('Дата расторжения договора');
            $table->string('number')->nullable()->comment('Номер');
            $table->text('note')->nullable()->comment('Примечание');
            $table->string('status')->nullable()->comment('Статус');
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->integer('delivery_term')->nullable()->comment('Срок поставки');
            $table->integer('debt_days')->nullable()->comment('Число дней задолженности');
            $table->string('contract_type')->nullable()->comment('Вид договора');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->boolean('allow_price_edit_in_receipt')->nullable()->comment('Разрешить редактировать цены в приходных документах');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_contracts_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'cat_contracts_company_ix');
            $table->index('price_category_uuid', 'cat_contracts_price_category_ix');
            $table->index('store_uuid', 'cat_contracts_store_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_contracts');
    }
};
