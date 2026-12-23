<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: AccumulationRegister_Взаиморасчеты
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_settlement_balances', function (Blueprint $table) {
            $table->comment('Взаиморасчеты');
            $table->id();
            $table->date('snapshot_date')->comment('Дата снимка');
            $table->dateTime('taken_at')->comment('Время снимка');
            $table->decimal('amount_currency', 18, 2)->nullable()->comment('Сумма вал');
            $table->decimal('management_amount', 18, 2)->nullable()->comment('Сумма упр');
            $table->uuid('contract_uuid')->nullable()->comment('Договор контрагента');
            $table->uuid('settlement_basis_uuid')->nullable()->comment('Основание взаиморасчетов');
            $table->string('settlement_basis_type')->nullable()->comment('Основание взаиморасчетов (тип)');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_settlement_balances_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('contract_uuid', 'reg_settlement_balances_contract_ix');
            $table->index('snapshot_date', 'reg_settlement_balances_date_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_settlement_balances');
    }
};
