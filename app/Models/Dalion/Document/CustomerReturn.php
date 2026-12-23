<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Возврат товаров от покупателя */
class CustomerReturn extends WarehouseModel
{
    protected $table = 'doc_customer_returns';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'amount_includes_vat' => 'boolean',
        'change_date' => 'datetime',
        'use_vat' => 'boolean',
        'invoice_date' => 'date',
        'is_cash_return' => 'boolean',
        'payment_date' => 'date',
        'is_retail_return' => 'boolean',
        'pos_incoming_doc_date' => 'datetime',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function priceCategory(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PriceCategory::class, 'price_category_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function oks(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\ShiftReport::class, 'oks_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(CustomerReturnItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CustomerReturnPayment::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
