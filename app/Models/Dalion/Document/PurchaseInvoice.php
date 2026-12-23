<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Приходная накладная */
class PurchaseInvoice extends WarehouseModel
{
    protected $table = 'doc_purchase_invoices';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'register_supplier_prices' => 'boolean',
        'amount_includes_vat' => 'boolean',
        'use_vat' => 'boolean',
        'change_date' => 'datetime',
        'invoice_date' => 'date',
        'payment_date' => 'date',
        'pick_supplier_prices' => 'boolean',
        'created_from_transfer' => 'boolean',
        'edoc_incoming_date' => 'datetime',
        'pos_incoming_doc_date' => 'datetime',
        'register_purchase_prices' => 'boolean',
        'has_discrepancies' => 'boolean',
        'has_primary_document' => 'boolean',
    ];

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function supplierOrder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\SupplierOrder::class, 'supplier_order_uuid', 'uuid');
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
        return $this->hasMany(PurchaseInvoiceItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function services(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceService::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function containers(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceContainer::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function supplierData(): HasMany
    {
        return $this->hasMany(PurchaseInvoiceSupplierData::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function packageBarcodes(): HasMany
    {
        return $this->hasMany(PurchaseInvoicePackageBarcode::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
