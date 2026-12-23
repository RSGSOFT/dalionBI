<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Прием товаров на склад */
class WarehouseReceipt extends WarehouseModel
{
    protected $table = 'doc_warehouse_receipts';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'change_date' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function baseDocument(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\PurchaseInvoice::class, 'base_document_uuid', 'uuid');
    }

    public function receiptInvoice(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\PurchaseInvoice::class, 'receipt_invoice_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WarehouseReceiptItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function containers(): HasMany
    {
        return $this->hasMany(WarehouseReceiptContainer::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
