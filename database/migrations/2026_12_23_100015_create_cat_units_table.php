<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_ЕдиницыИзмерения
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_units', function (Blueprint $table) {
            $table->comment('Единицы измерения');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_units_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('owner_uuid')->nullable()->index('cat_units_owner_ix')->comment('Владелец');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->decimal('factor', 18, 3)->nullable()->comment('Коэффициент');
            $table->uuid('classifier_unit_uuid')->nullable()->comment('Единица по классификатору');
            $table->decimal('volume', 18, 3)->nullable()->comment('Объем');
            $table->decimal('weight', 18, 3)->nullable()->comment('Вес');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_units_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_units');
    }
};
