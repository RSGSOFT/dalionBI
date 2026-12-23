<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Категории цен: строки */
class PriceCategoryStore extends WarehouseModel
{
    protected $table = 'cat_price_categories_stores';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'change' => 'boolean',
        'viewed' => 'boolean',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PriceCategory::class, 'parent_uuid', 'uuid');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Store::class, 'store_uuid', 'uuid');
    }
}
