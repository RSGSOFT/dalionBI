<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Договоры контрагентов */
class Contract extends WarehouseModel
{
    protected $table = 'cat_contracts';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
        'date' => 'date',
        'contract_start_date' => 'date',
        'contract_end_date' => 'date',
        'contract_termination_date' => 'date',
        'allow_price_edit_in_receipt' => 'boolean',
    ];

    public function settlementCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'settlement_currency_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function priceCategory(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PriceCategory::class, 'price_category_uuid', 'uuid');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Store::class, 'store_uuid', 'uuid');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'owner_uuid', 'uuid');
    }
}
