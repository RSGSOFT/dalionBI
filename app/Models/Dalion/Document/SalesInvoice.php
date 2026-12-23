<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Расходная накладная */
class SalesInvoice extends WarehouseModel
{
    protected $table = 'doc_sales_invoices';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'amount_includes_vat' => 'boolean',
        'use_vat' => 'boolean',
        'change_date' => 'datetime',
        'payment_date' => 'date',
        'created_from_transfer' => 'boolean',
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

    public function consignee(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'consignee_uuid', 'uuid');
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\CustomerInvoice::class, 'invoice_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesInvoiceItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function services(): HasMany
    {
        return $this->hasMany(SalesInvoiceService::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function packageBarcodes(): HasMany
    {
        return $this->hasMany(SalesInvoicePackageBarcode::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
