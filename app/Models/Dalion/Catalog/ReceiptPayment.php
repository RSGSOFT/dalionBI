<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Чеки: строки */
class ReceiptPayment extends WarehouseModel
{
    protected $table = 'cat_receipts_payments';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Receipt::class, 'parent_uuid', 'uuid');
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PaymentType::class, 'payment_type_uuid', 'uuid');
    }
}
