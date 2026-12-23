<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Номенклатура */
class Product extends WarehouseModel
{
    protected $table = 'cat_products';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_folder' => 'boolean',
        'is_deleted' => 'boolean',
        'barcode_includes_quantity' => 'boolean',
        'service' => 'boolean',
        'characteristic_required' => 'boolean',
        'use_characteristics' => 'boolean',
        'export_to_scales' => 'boolean',
        'is_alcohol' => 'boolean',
        'fixed_supplier' => 'boolean',
        'min_stock_by_characteristic' => 'boolean',
        'order_by_characteristic' => 'boolean',
        'track_by_warehouses' => 'boolean',
        'container' => 'boolean',
        'is_kit' => 'boolean',
        'use_storage_mode' => 'boolean',
        'certificate' => 'boolean',
        'is_tobacco' => 'boolean',
        'use_max_discount' => 'boolean',
        'is_beer_keg' => 'boolean',
        'is_archived' => 'boolean',
        'is_draft_beer' => 'boolean',
        'allow_fractional_quantity' => 'boolean',
        'is_mercury' => 'boolean',
        'is_footwear' => 'boolean',
        'is_clothing' => 'boolean',
        'ask_quantity' => 'boolean',
        'is_perfume' => 'boolean',
        'is_alternative_tobacco' => 'boolean',
        'is_dairy' => 'boolean',
        'is_packaged_water' => 'boolean',
    ];

    public function reportUnit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'report_unit_uuid', 'uuid');
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'base_unit_uuid', 'uuid');
    }

    public function productCategory(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\ProductCategory::class, 'product_category_uuid', 'uuid');
    }

    public function mainSupplier(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'main_supplier_uuid', 'uuid');
    }

    public function orderUnit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'order_unit_uuid', 'uuid');
    }

    public function fiscalCompany(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'fiscal_company_uuid', 'uuid');
    }

    public function draftBeerProduct(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'draft_beer_product_uuid', 'uuid');
    }

    public function consignor(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'consignor_uuid', 'uuid');
    }

    public function parentFolder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'parent_uuid', 'uuid');
    }

    public function childRecords(): HasMany
    {
        return $this->hasMany(self::class, 'parent_uuid', 'uuid');
    }

    public function manufacturer(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'manufacturer_type', 'manufacturer_uuid', 'uuid');
    }

    public function priceTagTemplate(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'price_tag_template_type', 'price_tag_template_uuid', 'uuid');
    }

    public function labelTemplate(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'label_template_type', 'label_template_uuid', 'uuid');
    }
}
