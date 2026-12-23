<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Перемещение товаров */
class StockTransfer extends WarehouseModel
{
    protected $table = 'doc_stock_transfers';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'change_date' => 'datetime',
        'inter_company_transfer' => 'boolean',
        'use_vat' => 'boolean',
        'amount_includes_vat' => 'boolean',
        'register_purchase_prices' => 'boolean',
        'keep_cost_on_inter_company_transfer' => 'boolean',
        'pos_incoming_doc_date' => 'datetime',
        'no_confirmation_required' => 'boolean',
        'has_marked_goods' => 'boolean',
        'check_marked_transfer' => 'boolean',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function recipientWarehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'recipient_warehouse_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function priceCategory(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PriceCategory::class, 'price_category_uuid', 'uuid');
    }

    public function requestDocument(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\WarehouseRequest::class, 'request_document_uuid', 'uuid');
    }

    public function recipientCompany(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'recipient_company_uuid', 'uuid');
    }

    public function recipientCounterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'recipient_counterparty_uuid', 'uuid');
    }

    public function recipientContract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'recipient_contract_uuid', 'uuid');
    }

    public function senderCounterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'sender_counterparty_uuid', 'uuid');
    }

    public function senderContract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'sender_contract_uuid', 'uuid');
    }

    public function expenseItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\ExpenseItem::class, 'expense_item_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(StockTransferItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function containers(): HasMany
    {
        return $this->hasMany(StockTransferContainer::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
