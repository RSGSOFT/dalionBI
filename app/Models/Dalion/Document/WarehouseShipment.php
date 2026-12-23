<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Отгрузка товаров со склада */
class WarehouseShipment extends WarehouseModel
{
    protected $table = 'doc_warehouse_shipments';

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
        return $this->belongsTo(\App\Models\Dalion\Document\SalesInvoice::class, 'base_document_uuid', 'uuid');
    }

    public function salesInvoice(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\SalesInvoice::class, 'sales_invoice_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(WarehouseShipmentItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
