<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Платежное поручение */
class PaymentOrder extends WarehouseModel
{
    protected $table = 'doc_payment_orders';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'payment_term' => 'date',
        'incoming_date' => 'date',
        'change_date' => 'datetime',
        'sent_to_bank' => 'boolean',
    ];

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\BankAccount::class, 'bank_account_uuid', 'uuid');
    }

    public function counterpartyBankAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\BankAccount::class, 'counterparty_bank_account_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function expenseItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\ExpenseItem::class, 'expense_item_uuid', 'uuid');
    }

    public function responsible(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'responsible_uuid', 'uuid');
    }

    public function cashFlowItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\CashflowItem::class, 'cash_flow_item_uuid', 'uuid');
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Store::class, 'store_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }

    public function settlementDetails(): HasMany
    {
        return $this->hasMany(PaymentOrderSettlementDetail::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
