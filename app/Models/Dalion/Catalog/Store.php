<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Торговые объекты */
class Store extends WarehouseModel
{
    protected $table = 'cat_stores';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
        'not_automated' => 'boolean',
    ];

    public function storeManager(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Store::class, 'store_manager_uuid', 'uuid');
    }

    public function purchasePriceCategory(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PriceCategory::class, 'purchase_price_category_uuid', 'uuid');
    }
}
