<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_Инкассация
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_cash_collections', function (Blueprint $table) {
            $table->comment('Инкассация');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_cash_collections_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->uuid('bank_account_uuid')->nullable()->comment('Банковский счет');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->bigInteger('document_multiplier')->nullable()->comment('Кратность документа');
            $table->decimal('document_rate', 18, 4)->nullable()->comment('Курс документа');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('cashbox_uuid')->nullable()->comment('Касса');
            $table->string('issue_to')->nullable()->comment('Выдать');
            $table->string('basis')->nullable()->comment('Основание');
            $table->string('attachment')->nullable()->comment('Приложение');
            $table->string('by_document')->nullable()->comment('По документу');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->uuid('cash_flow_item_uuid')->nullable()->comment('Статья ДДС');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_cash_collections_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_cash_collections_company_ix');
        });

        Schema::create('doc_cash_collections_banknotes', function (Blueprint $table) {
            $table->comment('Инкассация: Купюры');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('banknote_uuid')->nullable()->comment('Купюра');
            $table->bigInteger('quantity')->nullable()->comment('Количество');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_cash_collections_banknotes_pk');
            $table->foreign('parent_uuid', 'doc_cash_collections_banknotes_fk')->references('uuid')->on('doc_cash_collections')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_cash_collections_banknotes');
        Schema::dropIfExists('doc_cash_collections');
    }
};
