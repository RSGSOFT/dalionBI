<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Отчет кассовой смены */
class ShiftReport extends WarehouseModel
{
    protected $table = 'doc_shift_reports';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'amount_includes_vat' => 'boolean',
        'change_date' => 'datetime',
        'auto_cash_receipt_on_retail_sale' => 'boolean',
        'use_vat' => 'boolean',
    ];

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Cashbox::class, 'cashbox_uuid', 'uuid');
    }

    public function priceCategory(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PriceCategory::class, 'price_category_uuid', 'uuid');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function cashFlowItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\CashflowItem::class, 'cash_flow_item_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function linkedOks(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\ShiftReport::class, 'linked_oks_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ShiftReportItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function services(): HasMany
    {
        return $this->hasMany(ShiftReportService::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ShiftReportPayment::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function returnItems(): HasMany
    {
        return $this->hasMany(ShiftReportReturnItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(ShiftReportReceipt::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function summaryAmounts(): HasMany
    {
        return $this->hasMany(ShiftReportSummaryAmount::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function certificates(): HasMany
    {
        return $this->hasMany(ShiftReportCertificate::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function containerOpenings(): HasMany
    {
        return $this->hasMany(ShiftReportContainerOpening::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function markData(): HasMany
    {
        return $this->hasMany(ShiftReportMarkData::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function ismpData(): HasMany
    {
        return $this->hasMany(ShiftReportIsmpData::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
