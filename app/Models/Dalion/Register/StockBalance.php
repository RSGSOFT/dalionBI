<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Остатки номенклатуры */
class StockBalance extends WarehouseModel
{
    protected $table = 'reg_stock_balances';

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }
}
