<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Реквизиты партий номенклатуры */
class BatchDetail extends WarehouseModel
{
    protected $table = 'reg_batch_details';

    protected $casts = [
        'shelf_life' => 'date',
        'batch_date' => 'datetime',
        'is_active_record' => 'boolean',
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

    public function batch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Batch::class, 'batch_uuid', 'uuid');
    }

    public function incomingDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'incoming_document_type', 'incoming_document_uuid', 'uuid');
    }
}
