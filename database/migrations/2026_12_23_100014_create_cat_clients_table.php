<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Клиенты
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_clients', function (Blueprint $table) {
            $table->comment('Клиенты');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_clients_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_clients_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->date('registration_date')->nullable()->comment('Дата регистрации');
            $table->string('gender')->nullable()->comment('Пол');
            $table->dateTime('updated_date')->nullable()->comment('Дата обновления');
            $table->boolean('ne_uchastvuet_vrassylkakh')->nullable()->comment('Не участвует в рассылках');
            $table->bigInteger('kod_dlya_sinkhronizatsii')->nullable()->comment('Код для синхронизации');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_clients_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_clients');
    }
};
