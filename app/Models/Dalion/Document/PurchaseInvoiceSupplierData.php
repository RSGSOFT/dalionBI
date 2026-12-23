<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Приходная накладная: строки */
class PurchaseInvoiceSupplierData extends WarehouseModel
{
    protected $table = 'doc_purchase_invoices_supplier_data';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'service' => 'boolean',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\PurchaseInvoice::class, 'parent_uuid', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'unit_uuid', 'uuid');
    }
}
