<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Денежные средства */
class CashBalance extends WarehouseModel
{
    protected $table = 'reg_cash_balances';

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function bankAccountOrCashbox(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'bank_account_or_cashbox_type', 'bank_account_or_cashbox_uuid', 'uuid');
    }
}
