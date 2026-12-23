<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: AccumulationRegister_ДвиженияДенежныхСредств
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_cash_movements', function (Blueprint $table) {
            $table->comment('Движения денежных средств');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_cash_movements_period_ix')->comment('Период');
            $table->uuid('recorder_uuid')->nullable()->comment('Регистратор');
            $table->string('recorder_type')->nullable()->comment('Тип регистратора');
            $table->integer('line_no')->nullable()->comment('Номер строки');
            $table->boolean('active')->default(true)->comment('Активность');
            $table->decimal('amount', 18, 2)->nullable()->comment('Сумма');
            $table->decimal('management_amount', 18, 2)->nullable()->comment('Сумма упр. учета');
            $table->uuid('company_uuid')->nullable()->comment('Фирма');
            $table->uuid('bank_account_or_cashbox_uuid')->nullable()->comment('Банковский счет / касса');
            $table->string('bank_account_or_cashbox_type')->nullable()->comment('Банковский счет / касса (тип)');
            $table->uuid('cash_flow_item_uuid')->nullable()->comment('Статья ДДС');
            $table->string('money_type')->nullable()->comment('Вид денежных средств');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_cash_movements_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('company_uuid', 'reg_cash_movements_company_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_cash_movements');
    }
};
