<?php

namespace App\Models\Dalion\Register;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Курсы валют */
class CurrencyRate extends WarehouseModel
{
    protected $table = 'reg_currency_rates';

    protected $casts = [
        'period' => 'datetime',
    ];

    public function currency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'currency_uuid', 'uuid');
    }
}
