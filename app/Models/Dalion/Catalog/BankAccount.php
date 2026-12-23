<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Банковские счета */
class BankAccount extends WarehouseModel
{
    protected $table = 'cat_bank_accounts';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
        'open_date' => 'date',
        'close_date' => 'date',
        'summa_bez_kopeek' => 'boolean',
        'mesyats_propisyu' => 'boolean',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'currency_uuid', 'uuid');
    }
}
