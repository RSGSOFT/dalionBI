<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_СтатьиЗатрат
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_expense_items', function (Blueprint $table) {
            $table->comment('Статьи затрат');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_expense_items_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_expense_items_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->boolean('raspredelenie_pribyli')->nullable()->comment('Распределение прибыли');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_expense_items_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_expense_items');
    }
};
