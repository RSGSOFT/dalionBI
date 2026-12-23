<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: AccumulationRegister_ДенежныеСредства
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_cash_balances', function (Blueprint $table) {
            $table->comment('Денежные средства');
            $table->id();
            $table->date('snapshot_date')->comment('Дата снимка');
            $table->dateTime('taken_at')->comment('Время снимка');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->decimal('management_amount', 18, 2)->nullable()->comment('Сумма упр. учета');
            $table->string('money_type')->nullable()->comment('Вид денежных средств');
            $table->uuid('bank_account_or_cashbox_uuid')->nullable()->comment('Банковский счет / касса');
            $table->string('bank_account_or_cashbox_type')->nullable()->comment('Банковский счет / касса (тип)');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_cash_balances_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'reg_cash_balances_company_ix');
            $table->index('snapshot_date', 'reg_cash_balances_date_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_cash_balances');
    }
};
