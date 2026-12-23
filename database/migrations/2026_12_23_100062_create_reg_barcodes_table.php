<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: InformationRegister_Штрихкоды
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reg_barcodes', function (Blueprint $table) {
            $table->comment('Штрих-коды');
            $table->id();
            $table->uuid('barcode_type_uuid')->nullable()->comment('Тип штрихкода');
            $table->boolean('not_used')->nullable()->comment('Не используется');
            $table->string('node_code')->nullable()->comment('Код узла');
            $table->boolean('is_own_gtin')->nullable()->comment('Собственный');
            $table->uuid('gtin_owner_uuid')->nullable()->comment('Владелец GTIN');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->uuid('characteristic_uuid')->nullable()->comment('Характеристика номенклатуры');
            $table->uuid('unit_uuid')->nullable()->comment('Единица измерения');
            $table->string('barcode')->nullable()->comment('Штрихкод');
            $table->unsignedBigInteger('load_id')->nullable()->index('reg_barcodes_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('product_uuid', 'reg_barcodes_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reg_barcodes');
    }
};
