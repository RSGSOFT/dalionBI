<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ПереносВзаиморасчетов
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_settlement_transfers', function (Blueprint $table) {
            $table->comment('Перенос взаиморасчетов');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_settlement_transfers_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->string('operation_type')->nullable()->comment('Вид операции');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->date('payment_due_date')->nullable()->comment('Дата платежа');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_settlement_transfers_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'doc_settlement_transfers_counterparty_ix');
        });

        Schema::create('doc_settlement_transfers_incoming', function (Blueprint $table) {
            $table->comment('Перенос взаиморасчетов: Приход');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->decimal('payment_amount', 18, 2)->nullable()->comment('Сумма платежа');
            $table->uuid('settlement_basis_uuid')->nullable()->comment('Основание взаиморасчетов');
            $table->string('settlement_basis_type')->nullable()->comment('Основание взаиморасчетов (тип)');
            $table->primary(['parent_uuid', 'line_no'], 'doc_settlement_transfers_incoming_pk');
            $table->foreign('parent_uuid', 'doc_settlement_transfers_incoming_fk')->references('uuid')->on('doc_settlement_transfers')->cascadeOnDelete();
            $table->index('counterparty_uuid', 'doc_settlement_transfers_incoming_counterparty_ix');
            $table->index('contract_uuid', 'doc_settlement_transfers_incoming_contract_ix');
        });

        Schema::create('doc_settlement_transfers_outgoing', function (Blueprint $table) {
            $table->comment('Перенос взаиморасчетов: Расход');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->decimal('payment_amount', 18, 2)->nullable()->comment('Сумма платежа');
            $table->uuid('settlement_basis_uuid')->nullable()->comment('Основание взаиморасчетов');
            $table->string('settlement_basis_type')->nullable()->comment('Основание взаиморасчетов (тип)');
            $table->primary(['parent_uuid', 'line_no'], 'doc_settlement_transfers_outgoing_pk');
            $table->foreign('parent_uuid', 'doc_settlement_transfers_outgoing_fk')->references('uuid')->on('doc_settlement_transfers')->cascadeOnDelete();
            $table->index('counterparty_uuid', 'doc_settlement_transfers_outgoing_counterparty_ix');
            $table->index('contract_uuid', 'doc_settlement_transfers_outgoing_contract_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_settlement_transfers_outgoing');
        Schema::dropIfExists('doc_settlement_transfers_incoming');
        Schema::dropIfExists('doc_settlement_transfers');
    }
};
