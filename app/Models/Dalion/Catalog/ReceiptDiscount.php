<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Чеки: строки */
class ReceiptDiscount extends WarehouseModel
{
    protected $table = 'cat_receipts_discounts';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'on_check' => 'boolean',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Receipt::class, 'parent_uuid', 'uuid');
    }

    public function discount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Discount::class, 'discount_uuid', 'uuid');
    }
}
