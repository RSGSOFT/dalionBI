<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ввод остатков товаров: строки */
class OpeningStockItem extends WarehouseModel
{
    protected $table = 'doc_opening_stock_items';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'shelf_life' => 'date',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\OpeningStock::class, 'parent_uuid', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'unit_uuid', 'uuid');
    }

    public function packageUnit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'package_unit_uuid', 'uuid');
    }
}
