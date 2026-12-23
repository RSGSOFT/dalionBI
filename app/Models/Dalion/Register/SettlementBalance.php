<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Взаиморасчеты */
class SettlementBalance extends WarehouseModel
{
    protected $table = 'reg_settlement_balances';

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function settlementBasis(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'settlement_basis_type', 'settlement_basis_uuid', 'uuid');
    }
}
