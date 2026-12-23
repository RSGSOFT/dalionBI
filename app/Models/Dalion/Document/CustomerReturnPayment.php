<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Возврат товаров от покупателя: строки */
class CustomerReturnPayment extends WarehouseModel
{
    protected $table = 'doc_customer_returns_payments';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\CustomerReturn::class, 'parent_uuid', 'uuid');
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PaymentType::class, 'payment_type_uuid', 'uuid');
    }
}
