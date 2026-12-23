<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Скидки
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_discounts', function (Blueprint $table) {
            $table->comment('Скидки');
            $table->uuid('uuid')->primary();
            $table->bigInteger('code')->nullable()->index('cat_discounts_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_discounts_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->boolean('is_active')->nullable()->comment('Активность');
            $table->string('discount_kind')->nullable()->comment('Вид скидки');
            $table->decimal('value', 18, 2)->nullable()->comment('Значение');
            $table->string('value_type')->nullable()->comment('Тип значения');
            $table->string('purpose')->nullable()->comment('Назначение');
            $table->date('start_date')->nullable()->comment('Дата начала действия');
            $table->date('end_date')->nullable()->comment('Дата окончания действия');
            $table->time('vremya_deystviya_nach')->nullable()->comment('Время действия нач');
            $table->time('vremya_deystviya_kon')->nullable()->comment('Время действия кон');
            $table->boolean('ispolzovanie_summa_cheka_nach')->nullable()->comment('Использование сумма чека нач');
            $table->boolean('ispolzovanie_summa_cheka_kon')->nullable()->comment('Использование сумма чека кон');
            $table->decimal('summa_cheka_nach', 18, 2)->nullable()->comment('Сумма чека нач');
            $table->decimal('summa_cheka_kon', 18, 2)->nullable()->comment('Сумма чека кон');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->string('den_nedeli_nach')->nullable()->comment('День недели нач');
            $table->uuid('gruppa_kart_uuid')->nullable()->comment('Группа карт');
            $table->boolean('brat_naimenovanie_skidki_iz_klienta')->nullable()->comment('Брать наименование скидки из клиента');
            $table->string('den_nedeli_kon')->nullable()->comment('День недели кон');
            $table->decimal('kol_pozitsii_nach', 18, 3)->nullable()->comment('Кол позиции нач');
            $table->boolean('ispolzovanie_den_nedeli_nach')->nullable()->comment('Использование день недели нач');
            $table->boolean('ispolzovanie_den_nedeli_kon')->nullable()->comment('Использование день недели кон');
            $table->uuid('podarochnyy_sertifikat_uuid')->nullable()->comment('Подарочный сертификат');
            $table->uuid('kharakteristika_sertifikata_uuid')->nullable()->comment('Характеристика сертификата');
            $table->boolean('yavlyaetsya_sertifikatom')->nullable()->comment('Является сертификатом');
            $table->boolean('ispolzovanie_kol_pozitsii_nach')->nullable()->comment('Использование кол позиции нач');
            $table->boolean('ispolzovanie_kol_pozitsii_kon')->nullable()->comment('Использование кол позиции кон');
            $table->decimal('kol_pozitsii_kon', 18, 3)->nullable()->comment('Кол позиции кон');
            $table->decimal('summa_pozitsii_nach', 18, 2)->nullable()->comment('Сумма позиции нач');
            $table->boolean('ispolzovanie_summa_pozitsii_nach')->nullable()->comment('Использование сумма позиции нач');
            $table->boolean('ispolzovanie_summa_pozitsii_kon')->nullable()->comment('Использование сумма позиции кон');
            $table->decimal('summa_pozitsii_kon', 18, 2)->nullable()->comment('Сумма позиции кон');
            $table->string('sostoyanie_karty')->nullable()->comment('Состояние карты');
            $table->text('obekty_vygruzki_strokoy')->nullable()->comment('Объекты выгрузки строкой');
            $table->boolean('vklyucheno_ogranichenie_obektov_vygruzki')->nullable()->comment('Включено ограничение объектов выгрузки');
            $table->integer('frontol5xpos_prioritet')->nullable()->comment('Frontol5 Приоритет');
            $table->text('frontol5_identifikatory_tovarov_strokoy')->nullable()->comment('Frontol5 идентификаторы товаров строкой');
            $table->text('frontol5_znacheniya_skidok_strokoy')->nullable()->comment('Frontol5 значения скидок строкой');
            $table->text('frontol5_tipy_znacheniy_strokoy')->nullable()->comment('Frontol5 типы значений строкой');
            $table->decimal('formula_kolichestvo_na', 18, 3)->nullable()->comment('на каждые');
            $table->decimal('formula_kolichestvo_iz', 18, 3)->nullable()->comment('из');
            $table->boolean('ispolzovat_diapazon_znacheniy_dlya_ruchnoy_skidki')->nullable()->comment('Использовать диапазон значений для ручной скидки');
            $table->decimal('maksimalnoe_znachenie_diapazona_ruchnoy_skidki', 18, 2)->nullable()->comment('Максимальное значение диапазона ручной скидки');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_discounts_load_ix');
            $table->dateTime('synced_at')->nullable();
        });

        Schema::create('cat_discounts_items', function (Blueprint $table) {
            $table->comment('Скидки: Товары');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->uuid('product_uuid')->nullable()->comment('Номенклатура');
            $table->primary(['parent_uuid', 'line_no'], 'cat_discounts_items_pk');
            $table->foreign('parent_uuid', 'cat_discounts_items_fk')->references('uuid')->on('cat_discounts')->cascadeOnDelete();
            $table->index('product_uuid', 'cat_discounts_items_product_ix');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_discounts_items');
        Schema::dropIfExists('cat_discounts');
    }
};
