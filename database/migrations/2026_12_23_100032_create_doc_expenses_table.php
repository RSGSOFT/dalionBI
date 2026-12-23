<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_Затраты
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_expenses', function (Blueprint $table) {
            $table->comment('Затраты');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_expenses_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->uuid('expense_item_uuid')->nullable()->comment('Статья затрат');
            $table->decimal('document_rate', 18, 4)->nullable()->comment('Курс документа');
            $table->bigInteger('document_multiplier')->nullable()->comment('Кратность документа');
            $table->uuid('settlement_basis_uuid')->nullable()->comment('Основание взаиморасчетов');
            $table->string('settlement_basis_type')->nullable()->comment('Основание взаиморасчетов (тип)');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->uuid('responsible_uuid')->nullable()->comment('Ответственный');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_expenses_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_expenses_company_ix');
            $table->index('counterparty_uuid', 'doc_expenses_counterparty_ix');
            $table->index('contract_uuid', 'doc_expenses_contract_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_expenses');
    }
};
