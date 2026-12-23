<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ПлатежноеПоручение
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_payment_orders', function (Blueprint $table) {
            $table->comment('Платежное поручение');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_payment_orders_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->uuid('bank_account_uuid')->nullable()->comment('Банковский счет');
            $table->uuid('counterparty_bank_account_uuid')->nullable()->comment('Банковский счет контрагента');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->string('payment_kind')->nullable()->comment('Вид платежа');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->bigInteger('document_multiplier')->nullable()->comment('Кратность документа');
            $table->decimal('document_rate', 18, 4)->nullable()->comment('Курс документа');
            $table->text('payment_purpose')->nullable()->comment('Назначение платежа');
            $table->integer('priority')->nullable()->comment('Очередность');
            $table->date('payment_term')->nullable()->comment('Срок платежа');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->string('incoming_number')->nullable()->comment('Входящий номер');
            $table->date('incoming_date')->nullable()->comment('Входящая дата');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->text('recipient_text')->nullable()->comment('Текст получателя');
            $table->text('payer_text')->nullable()->comment('Текст плательщика');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->string('budget_date_indicator')->nullable()->comment('Показатель даты');
            $table->string('budget_number_indicator')->nullable()->comment('Показатель номера');
            $table->string('budget_basis_indicator')->nullable()->comment('Показатель основания');
            $table->string('budget_period_indicator')->nullable()->comment('Показатель периода');
            $table->string('budget_type_indicator')->nullable()->comment('Показатель типа платежа');
            $table->string('originator_status')->nullable()->comment('Статус составителя платежного документа');
            $table->string('budget_code')->nullable()->comment('Код БК');
            $table->string('okato_code')->nullable()->comment('Код ОКАТО');
            $table->boolean('sent_to_bank')->nullable()->comment('Отправлен в клиент банк');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->uuid('responsible_uuid')->nullable()->comment('Ответственный');
            $table->string('payment_id')->nullable()->comment('Идентификатор платежа');
            $table->uuid('cash_flow_item_uuid')->nullable()->comment('Статья ДДС');
            $table->string('payer_kpp')->nullable()->comment('КПППлательщика');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->string('income_type_code')->nullable()->comment('Код вида дохода');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_payment_orders_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'doc_payment_orders_counterparty_ix');
            $table->index('company_uuid', 'doc_payment_orders_company_ix');
            $table->index('store_uuid', 'doc_payment_orders_store_ix');
        });

        Schema::create('doc_payment_orders_settlement_details', function (Blueprint $table) {
            $table->comment('Платежное поручение: Взаиморасчеты');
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
            $table->uuid('cash_flow_item_uuid')->nullable()->comment('Статья ДДС');
            $table->primary(['parent_uuid', 'line_no'], 'doc_payment_orders_settlement_details_pk');
            $table->foreign('parent_uuid', 'doc_payment_orders_settlement_details_fk')->references('uuid')->on('doc_payment_orders')->cascadeOnDelete();
            $table->index('contract_uuid', 'doc_payment_orders_settlement_details_contract_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_payment_orders_settlement_details');
        Schema::dropIfExists('doc_payment_orders');
    }
};
