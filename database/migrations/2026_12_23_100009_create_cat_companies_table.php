<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Фирмы
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_companies', function (Blueprint $table) {
            $table->comment('Фирмы');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_companies_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->string('prefix')->nullable()->comment('Префикс');
            $table->uuid('main_bank_account_uuid')->nullable()->comment('Основной банковский счет');
            $table->string('inn')->nullable()->comment('ИНН');
            $table->string('ogrn')->nullable()->comment('ОГРН');
            $table->string('okpo')->nullable()->comment('Код по ОКПО');
            $table->string('tax_office')->nullable()->comment('ИФНС');
            $table->string('okato')->nullable()->comment('ОКАТО');
            $table->string('website')->nullable()->comment('Сайт');
            $table->string('email')->nullable()->comment('Электронная почта');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->string('legal_form')->nullable()->comment('Юр физ лицо');
            $table->date('registration_date')->nullable()->comment('Дата регистрации');
            $table->string('oktmo')->nullable()->comment('ОКТМО');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_companies_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'cat_companies_counterparty_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_companies');
    }
};
