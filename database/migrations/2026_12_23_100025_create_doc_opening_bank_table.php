<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ВводОстатковБанк
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_opening_bank', function (Blueprint $table) {
            $table->comment('Ввод остатков по банковскому счету');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_opening_bank_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->integer('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->string('base_document_type')->nullable()->comment('Документ основание (тип)');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_opening_bank_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'doc_opening_bank_company_ix');
        });

        Schema::create('doc_opening_bank_bank_accounts', function (Blueprint $table) {
            $table->comment('Ввод остатков по банковскому счету: Банковские счета');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('bank_account_uuid')->nullable()->comment('Банковский счет');
            $table->decimal('management_amount', 18, 2)->nullable()->comment('Сумма упр');
            $table->decimal('amount_currency', 18, 2)->nullable()->comment('Сумма вал');
            $table->bigInteger('row_id')->nullable()->comment('Идентификатор строки');
            $table->primary(['parent_uuid', 'line_no'], 'doc_opening_bank_bank_accounts_pk');
            $table->foreign('parent_uuid', 'doc_opening_bank_bank_accounts_fk')->references('uuid')->on('doc_opening_bank')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_opening_bank_bank_accounts');
        Schema::dropIfExists('doc_opening_bank');
    }
};
