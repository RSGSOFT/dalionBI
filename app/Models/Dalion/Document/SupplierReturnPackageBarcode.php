<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Возврат товаров поставщику: строки */
class SupplierReturnPackageBarcode extends WarehouseModel
{
    protected $table = 'doc_supplier_returns_package_barcodes';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'is_scanned' => 'boolean',
        'added_manually' => 'boolean',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\SupplierReturn::class, 'parent_uuid', 'uuid');
    }
}
