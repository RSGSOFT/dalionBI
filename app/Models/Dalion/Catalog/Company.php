<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Фирмы */
class Company extends WarehouseModel
{
    protected $table = 'cat_companies';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
        'registration_date' => 'date',
    ];

    public function mainBankAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\BankAccount::class, 'main_bank_account_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }
}
