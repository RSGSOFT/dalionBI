<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Сотрудники
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_employees', function (Blueprint $table) {
            $table->comment('Сотрудники');
            $table->uuid('uuid')->primary();
            $table->bigInteger('code')->nullable()->index('cat_employees_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_employees_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->uuid('workplace_uuid')->nullable()->comment('Место работы');
            $table->uuid('work_schedule_uuid')->nullable()->comment('График работы сотрудника');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('counterparty_uuid')->nullable()->comment('Контрагент');
            $table->text('position')->nullable()->comment('Должность');
            $table->boolean('export_to_till')->nullable()->comment('Выгружать ВККМ');
            $table->string('receipt_text')->nullable()->comment('Текст для чека');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_employees_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('counterparty_uuid', 'cat_employees_counterparty_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_employees');
    }
};
