<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// DALION OData: Catalog_Номенклатура
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cat_products', function (Blueprint $table) {
            $table->comment('Номенклатура');
            $table->uuid('uuid')->primary();
            $table->bigInteger('code')->nullable()->index('cat_products_code_ix')->comment('Код');
            $table->string('name')->nullable()->comment('Наименование');
            $table->uuid('parent_uuid')->nullable()->index('cat_products_parent_ix')->comment('Родитель');
            $table->boolean('is_folder')->default(false)->comment('Это группа');
            $table->boolean('is_deleted')->default(false)->comment('Пометка удаления');
            $table->string('full_name')->nullable()->comment('Наименование полное');
            $table->uuid('report_unit_uuid')->nullable()->comment('Единица измерения отчетов');
            $table->uuid('base_unit_uuid')->nullable()->comment('Базовая единица измерения');
            $table->uuid('measure_uuid')->nullable()->comment('Мера измерения');
            $table->boolean('barcode_includes_quantity')->nullable()->comment('Штрих-код включает количество');
            $table->boolean('service')->nullable()->comment('Услуга');
            $table->uuid('main_image_uuid')->nullable()->comment('Основное изображение');
            $table->uuid('product_category_uuid')->nullable()->comment('Категория товара');
            $table->text('comment')->nullable()->comment('Комментарий');
            $table->boolean('characteristic_required')->nullable()->comment('Обязательное заполнение характеристики');
            $table->string('sku')->nullable()->comment('Артикул');
            $table->uuid('manufacturer_uuid')->nullable()->comment('Производитель');
            $table->string('manufacturer_type')->nullable()->comment('Производитель (тип)');
            $table->integer('storage_period')->nullable()->comment('Срок хранения (дней)');
            $table->uuid('customs_declaration_uuid')->nullable()->comment('Номер ГТД');
            $table->uuid('country_of_origin_uuid')->nullable()->comment('Страна происхождения');
            $table->string('vat_rate')->nullable()->comment('Ставка НДС');
            $table->uuid('price_tag_template_uuid')->nullable()->comment('Макет ценника');
            $table->string('price_tag_template_type')->nullable()->comment('Макет ценника (тип)');
            $table->uuid('label_template_uuid')->nullable()->comment('Макет этикетки');
            $table->string('label_template_type')->nullable()->comment('Макет этикетки (тип)');
            $table->boolean('use_characteristics')->nullable()->comment('Использовать характеристики номенклатуры');
            $table->boolean('export_to_scales')->nullable()->comment('Выгружать в весы');
            $table->decimal('alcohol_volume', 18, 5)->nullable()->comment('Объем алкоголь');
            $table->uuid('assortment_group_uuid')->nullable()->comment('Ассортиментная группа');
            $table->boolean('is_alcohol')->nullable()->comment('Алкоголь');
            $table->decimal('container_volume', 18, 4)->nullable()->comment('Емкость потребительской тары');
            $table->uuid('alcohol_product_type_uuid')->nullable()->comment('Вид алкогольной продукции');
            $table->uuid('alcohol_manufacturer_uuid')->nullable()->comment('Производитель алкоголя');
            $table->uuid('template_uuid')->nullable()->comment('Шаблон');
            $table->boolean('fixed_supplier')->nullable()->comment('Фиксированный поставщик');
            $table->uuid('main_supplier_uuid')->nullable()->comment('Основной поставщик');
            $table->boolean('min_stock_by_characteristic')->nullable()->comment('Минимальный остаток отдельно для характеристики');
            $table->boolean('order_by_characteristic')->nullable()->comment('Возможность заказа отдельно для характеристики');
            $table->text('declaration_name')->nullable()->comment('Наименование для декларации');
            $table->uuid('order_unit_uuid')->nullable()->comment('Единица измерения заказов');
            $table->uuid('fiscal_company_uuid')->nullable()->comment('Фирма ФР');
            $table->boolean('track_by_warehouses')->nullable()->comment('Вести по складам');
            $table->uuid('natural_loss_sale_rate_uuid')->nullable()->comment('Норма естественной убыли по реализации');
            $table->uuid('natural_loss_storage_rate_uuid')->nullable()->comment('Норма естественной убыли по хранению');
            $table->boolean('container')->nullable()->comment('Тара');
            $table->boolean('is_kit')->nullable()->comment('Комплект');
            $table->string('gost_tu')->nullable()->comment('ГОСТ/ТУ');
            $table->bigInteger('shelf_life')->nullable()->comment('Срок годности продукции');
            $table->bigInteger('storage_mode_from')->nullable()->comment('Режим хранения начало');
            $table->bigInteger('storage_mode_to')->nullable()->comment('Режим хранения конец');
            $table->boolean('use_storage_mode')->nullable()->comment('Использовать режим хранения');
            $table->text('composition')->nullable()->comment('Состав');
            $table->decimal('alcohol_content', 18, 3)->nullable()->comment('Содержание безводного спирта');
            $table->boolean('certificate')->nullable()->comment('Сертификат');
            $table->bigInteger('certificate_months')->nullable()->comment('Кол месяцев действия сертификата');
            $table->boolean('is_tobacco')->nullable()->comment('Табачные изделия');
            $table->boolean('use_max_discount')->nullable()->comment('Макс скидка использовать');
            $table->decimal('max_discount_value', 18, 2)->nullable()->comment('Макс скидка значение');
            $table->boolean('is_beer_keg')->nullable()->comment('Пивная кега');
            $table->boolean('is_archived')->nullable()->comment('Архивная');
            $table->uuid('fiscal_register_group_uuid')->nullable()->comment('Группа товаров для привязки к ФР');
            $table->boolean('is_draft_beer')->nullable()->comment('Разливное пиво');
            $table->text('website_description')->nullable()->comment('Описание для выгрузки на сайт');
            $table->uuid('draft_beer_product_uuid')->nullable()->comment('Номенклатура разливное пиво');
            $table->boolean('allow_fractional_quantity')->nullable()->comment('Разрешено дробное количество');
            $table->string('payment_subject_type')->nullable()->comment('Признак предмета расчета');
            $table->uuid('product_classifier_uuid')->nullable()->comment('Классификатор продукции');
            $table->uuid('mercury_unit_uuid')->nullable()->comment('Единица измерения');
            $table->decimal('mercury_factor', 21, 6)->nullable()->comment('Коэффициент');
            $table->uuid('mercury_packaging_uuid')->nullable()->comment('Упаковка потребительского уровня при производстве');
            $table->boolean('is_mercury')->nullable()->comment('Меркурий');
            $table->uuid('consignor_uuid')->nullable()->comment('Комитент');
            $table->string('product_classifier_guid')->nullable()->comment('Классификатор продукции GUID');
            $table->string('mercury_unit_guid')->nullable()->comment('Единица измерения в меркурии GUID');
            $table->string('mercury_packaging_guid')->nullable()->comment('Упаковка фасовки в меркурии GUID');
            $table->boolean('is_footwear')->nullable()->comment('Обувь');
            $table->boolean('is_clothing')->nullable()->comment('Одежда');
            $table->uuid('hs_code_uuid')->nullable()->comment('Код ТНВЭД');
            $table->boolean('ask_quantity')->nullable()->comment('Запрос количества');
            $table->uuid('conformity_certificate_uuid')->nullable()->comment('Сертификат соответствия');
            $table->boolean('is_perfume')->nullable()->comment('Парфюмерия');
            $table->boolean('is_alternative_tobacco')->nullable()->comment('Альтернативный табак');
            $table->boolean('is_dairy')->nullable()->comment('Молочная продукция');
            $table->boolean('is_packaged_water')->nullable()->comment('Упакованная вода');
            $table->string('ismp_category')->nullable()->comment('Объект маркировки');
            $table->uuid('label_printer_group_uuid')->nullable()->comment('Группа товаров для привязки к принтерам марок');
            $table->dateTime('missing_since')->nullable()->comment('Нет в 1С с');
            $table->unsignedBigInteger('load_id')->nullable()->index('cat_products_load_ix');
            $table->dateTime('synced_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cat_products');
    }
};
