<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ПриходныйКассовыйОрдер
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_cash_receipts', function (Blueprint $table) {
            $table->comment('Приходный кассовый ордер');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_cash_receipts_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('cashbox_uuid')->nullable()->comment('Касса');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->bigInteger('document_multiplier')->nullable()->comment('Кратность документа');
            $table->decimal('document_rate', 18, 4)->nullable()->comment('Курс документа');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->text('received_from')->nullable()->comment('Принято от');
            $table->text('basis')->nullable()->comment('Основание');
            $table->text('attachment')->nullable()->comment('Приложение');
            $table->bigInteger('receipt_number')->nullable()->comment('Номер чека');
            $table->dateTime('receipt_date')->nullable()->comment('Дата чека');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->boolean('auto_cash_receipt_on_retail_sale')->nullable()->comment('Автоматически приходовать деньги в кассу при розничной продаже');
            $table->uuid('cash_flow_item_uuid')->nullable()->comment('Статья ДДС');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_cash_receipts_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'doc_cash_receipts_counterparty_ix');
            $table->index('company_uuid', 'doc_cash_receipts_company_ix');
        });

        Schema::create('doc_cash_receipts_settlement_details', function (Blueprint $table) {
            $table->comment('Приходный кассовый ордер: Взаиморасчеты');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->decimal('settlement_rate', 18, 4)->nullable()->comment('Курс взаиморасчетов');
            $table->bigInteger('settlement_multiplier')->nullable()->comment('Кратность взаиморасчетов');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->decimal('vat_amount', 18, 2)->nullable()->comment('Сумма НДС');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->decimal('settlement_amount', 18, 2)->nullable()->comment('Сумма взаиморасчетов');
            $table->uuid('settlement_basis_uuid')->nullable()->comment('Основание взаиморасчетов');
            $table->string('settlement_basis_type')->nullable()->comment('Основание взаиморасчетов (тип)');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_cash_receipts_settlement_details_pk');
            $table->foreign('parent_uuid', 'doc_cash_receipts_settlement_details_fk')->references('uuid')->on('doc_cash_receipts')->cascadeOnDelete();
            $table->index('contract_uuid', 'doc_cash_receipts_settlement_details_contract_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_cash_receipts_settlement_details');
        Schema::dropIfExists('doc_cash_receipts');
    }
};
