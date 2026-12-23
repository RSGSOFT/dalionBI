<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Расходный кассовый ордер: строки */
class CashPaymentSettlementDetail extends WarehouseModel
{
    protected $table = 'doc_cash_payments_settlement_details';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\CashPayment::class, 'parent_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function settlementBasis(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'settlement_basis_type', 'settlement_basis_uuid', 'uuid');
    }
}
