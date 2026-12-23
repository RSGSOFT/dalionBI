<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_ТорговоеОборудование
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_equipment', function (Blueprint $table) {
            $table->comment('Торговое оборудование');
            $table->uuid('uuid')->primary();
            $table->string('code')->nullable()->index('cat_equipment_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_equipment_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->string('kod_vida')->nullable()->comment('Код вида');
            $table->string('kod_modeli')->nullable()->comment('Код модели');
            $table->string('kod_versii')->nullable()->comment('Код версии');
            $table->boolean('obrabotka_vneshnyaya')->nullable()->comment('Признак использования внешней обработки');
            $table->text('imya_obrabotki')->nullable()->comment('Имя обработки обслуживания');
            $table->integer('tip_profilya')->nullable()->comment('Тип профиля');
            $table->boolean('podklyuchat_pri_zapuske')->nullable()->comment('Подключать при запуске');
            $table->uuid('store_uuid')->nullable()->comment('Торговый объект');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_equipment_load_ix');
            $table->dateTime('synced_at')->nullable();
            $table->index('store_uuid', 'cat_equipment_store_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_equipment');
    }
};
