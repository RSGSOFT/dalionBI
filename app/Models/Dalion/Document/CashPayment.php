<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Расходный кассовый ордер */
class CashPayment extends WarehouseModel
{
    protected $table = 'doc_cash_payments';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'change_date' => 'datetime',
    ];

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Cashbox::class, 'cashbox_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function expenseItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\ExpenseItem::class, 'expense_item_uuid', 'uuid');
    }

    public function cashFlowItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\CashflowItem::class, 'cash_flow_item_uuid', 'uuid');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }

    public function settlementDetails(): HasMany
    {
        return $this->hasMany(CashPaymentSettlementDetail::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
