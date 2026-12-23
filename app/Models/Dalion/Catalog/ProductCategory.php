<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;

/** Категории товаров */
class ProductCategory extends WarehouseModel
{
    protected $table = 'cat_product_categories';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
        'characteristic_required' => 'boolean',
        'uchityvat_naimenovaniya_svoystv' => 'boolean',
    ];
}
