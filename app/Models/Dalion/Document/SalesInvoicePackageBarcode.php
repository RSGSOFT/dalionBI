<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Расходная накладная: строки */
class SalesInvoicePackageBarcode extends WarehouseModel
{
    protected $table = 'doc_sales_invoices_package_barcodes';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'is_scanned' => 'boolean',
        'added_manually' => 'boolean',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\SalesInvoice::class, 'parent_uuid', 'uuid');
    }
}
