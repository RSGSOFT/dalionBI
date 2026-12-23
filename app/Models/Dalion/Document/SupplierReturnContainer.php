<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Возврат товаров поставщику: строки */
class SupplierReturnContainer extends WarehouseModel
{
    protected $table = 'doc_supplier_returns_containers';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\SupplierReturn::class, 'parent_uuid', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Batch::class, 'batch_uuid', 'uuid');
    }
}
