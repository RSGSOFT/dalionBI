<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Закупки */
class Purchase extends WarehouseModel
{
    protected $table = 'reg_purchases';

    protected $casts = [
        'period' => 'datetime',
        'active' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function incomingDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'incoming_document_type', 'incoming_document_uuid', 'uuid');
    }

    public function recorder(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'recorder_type', 'recorder_uuid', 'uuid');
    }
}
