<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Платежное поручение: строки */
class PaymentOrderSettlementDetail extends WarehouseModel
{
    protected $table = 'doc_payment_orders_settlement_details';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\PaymentOrder::class, 'parent_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function cashFlowItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\CashflowItem::class, 'cash_flow_item_uuid', 'uuid');
    }

    public function settlementBasis(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'settlement_basis_type', 'settlement_basis_uuid', 'uuid');
    }
}
