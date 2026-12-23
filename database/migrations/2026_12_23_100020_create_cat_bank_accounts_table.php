<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_БанковскиеСчета
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_bank_accounts', function (Blueprint $table) {
            $table->comment('Банковские счета');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_bank_accounts_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('owner_uuid')->nullable()->index('cat_bank_accounts_owner_ix')->comment('Владелец');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->string('account_number')->nullable()->comment('Номер счета');
            $table->uuid('bank_uuid')->nullable()->comment('Банк');
            $table->uuid('settlement_bank_uuid')->nullable()->comment('Банк для расчетов');
            $table->string('account_kind')->nullable()->comment('Вид счета');
            $table->date('open_date')->nullable()->comment('Дата открытия');
            $table->date('close_date')->nullable()->comment('Дата закрытия');
            $table->text('tekst_naznacheniya')->nullable()->comment('Текст назначения');
            $table->text('tekst_korrespondenta')->nullable()->comment('Текст корреспондента');
            $table->uuid('currency_uuid')->nullable()->comment('Валюта');
            $table->boolean('summa_bez_kopeek')->nullable()->comment('Сумма без копеек');
            $table->boolean('mesyats_propisyu')->nullable()->comment('Месяц прописью');
            $table->string('nomer_idata_razresheniya')->nullable()->comment('Номер и дата разрешения');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_bank_accounts_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_bank_accounts');
    }
};
