<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Цены номенклатуры поставщиков */
class SupplierPrice extends WarehouseModel
{
    protected $table = 'reg_supplier_prices';

    protected $casts = [
        'period' => 'datetime',
        'active' => 'boolean',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'currency_uuid', 'uuid');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'supplier_uuid', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }

    public function recorder(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'recorder_type', 'recorder_uuid', 'uuid');
    }
}
