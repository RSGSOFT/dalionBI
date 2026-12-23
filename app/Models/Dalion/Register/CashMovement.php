<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Движения денежных средств */
class CashMovement extends WarehouseModel
{
    protected $table = 'reg_cash_movements';

    protected $casts = [
        'period' => 'datetime',
        'active' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function cashFlowItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\CashflowItem::class, 'cash_flow_item_uuid', 'uuid');
    }

    public function bankAccountOrCashbox(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'bank_account_or_cashbox_type', 'bank_account_or_cashbox_uuid', 'uuid');
    }

    public function recorder(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'recorder_type', 'recorder_uuid', 'uuid');
    }
}
