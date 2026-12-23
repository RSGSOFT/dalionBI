<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Контрагенты
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_counterparties', function (Blueprint $table) {
            $table->comment('Контрагенты');
            $table->uuid('uuid')->primary();
            $table->bigInteger('code')->nullable()->index('cat_counterparties_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_counterparties_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->text('full_name')->nullable()->comment('Наименование полное');
            $table->string('counterparty_type')->nullable()->comment('Вид контрагента');
            $table->uuid('main_contract_uuid')->nullable()->comment('Основной договор контрагента');
            $table->uuid('main_counterparty_account_uuid')->nullable()->comment('Основной счет контрагента');
            $table->string('inn')->nullable()->comment('ИНН');
            $table->string('kpp')->nullable()->comment('КПП');
            $table->string('okpo')->nullable()->comment('Код по ОКПО');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('employee_uuid')->nullable()->comment('Сотрудник');
            $table->text('postal_address')->nullable()->comment('Почтовый адрес');
            $table->text('legal_address')->nullable()->comment('Юридический адрес');
            $table->string('phones')->nullable()->comment('Контактные телефоны');
            $table->uuid('region_uuid')->nullable()->comment('Регион');
            $table->boolean('manufacturer')->nullable()->comment('Производитель');
            $table->boolean('is_vat_payer')->nullable()->comment('Плательщик НДС');
            $table->boolean('amount_includes_vat')->nullable()->comment('Сумма включает НДС');
            $table->text('shipping_address')->nullable()->comment('Адрес отгрузки');
            $table->uuid('order_contract_uuid')->nullable()->comment('Договор для заказов');
            $table->string('declaration_name')->nullable()->comment('Наименование для декларации');
            $table->uuid('work_schedule_uuid')->nullable()->comment('График работы сотрудника');
            $table->uuid('workplace_uuid')->nullable()->comment('Место работы');
            $table->string('ogrn')->nullable()->comment('ОГРН');
            $table->string('okato')->nullable()->comment('ОКАТО');
            $table->uuid('main_alcohol_license_uuid')->nullable()->comment('Основная лицензия на алкоголь');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->string('email')->nullable()->comment('Адрес электронной почты');
            $table->boolean('is_foreign')->nullable()->comment('За пределами РФ');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_counterparties_load_ix');
            $table->dateTime('synced_at')->nullable();
        });

        Schema::create('cat_counterparties_contact_info', function (Blueprint $table) {
            $table->comment('Контрагенты: Контактная информация');
            $table->uuid('parent_uuid')->comment('Ссылка на объект');
            $table->integer('line_no')->comment('Номер строки');
            $table->text('full_name')->nullable()->comment('ФИО');
            $table->text('phone')->nullable()->comment('Телефон');
            $table->text('address')->nullable()->comment('Адрес');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->uuid('position_uuid')->nullable()->comment('Должность');
            $table->primary(['parent_uuid', 'line_no'], 'cat_counterparties_contact_info_pk');
            $table->foreign('parent_uuid', 'cat_counterparties_contact_info_fk')->references('uuid')->on('cat_counterparties')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_counterparties_contact_info');
        Schema::dropIfExists('cat_counterparties');
    }
};
