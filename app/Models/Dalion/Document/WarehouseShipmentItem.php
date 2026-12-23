<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Отгрузка товаров со склада: строки */
class WarehouseShipmentItem extends WarehouseModel
{
    protected $table = 'doc_warehouse_shipments_items';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\WarehouseShipment::class, 'parent_uuid', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'unit_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }

    public function packageUnit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'package_unit_uuid', 'uuid');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Batch::class, 'batch_uuid', 'uuid');
    }
}
