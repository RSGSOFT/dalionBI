<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Document_ПодтверждениеПереоценки
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_revaluation_confirmations', function (Blueprint $table) {
            $table->comment('Подтверждение переоценки');
            $table->uuid('uuid')->primary();
            $table->string('number')->nullable()->comment('Номер');
            $table->dateTime('date')->nullable()->index('doc_revaluation_confirmations_date_ix')->comment('Дата');
            $table->boolean('posted')->default(false)->comment('Проведен');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('author_uuid')->nullable()->comment('Автор');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->decimal('document_amount', 18, 2)->nullable()->comment('Сумма документа');
            $table->bigInteger('version_number')->nullable()->comment('Номер версии');
            $table->dateTime('change_date')->nullable()->comment('Дата изменения');
            $table->uuid('changed_by_uuid')->nullable()->comment('Автор изменения');
            $table->uuid('base_document_uuid')->nullable()->comment('Документ основание');
            $table->uuid('revaluation_act_uuid')->nullable()->comment('Акт переоценки');
            $table->uuid('document_currency_uuid')->nullable()->comment('Валюта документа');
            $table->uuid('price_category_uuid')->nullable()->comment('Категория цен');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('doc_revaluation_confirmations_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('price_category_uuid', 'doc_revaluation_confirmations_price_category_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doc_revaluation_confirmations');
    }
};
