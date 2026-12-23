<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: InformationRegister_КурсыВалют
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_currency_rates', function (Blueprint $table) {
            $table->comment('Курсы валют');
            $table->id();
            $table->dateTime('period')->nullable()->index('reg_currency_rates_period_ix')->comment('Период');
            $table->decimal('rate', 18, 4)->nullable()->comment('Курс');
            $table->bigInteger('multiplicity')->nullable()->comment('Кратность');
            $table->uuid('currency_uuid')->nullable()->comment('Валюта');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_currency_rates_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_currency_rates');
    }
};
