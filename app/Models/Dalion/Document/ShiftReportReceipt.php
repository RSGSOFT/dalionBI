<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Отчет кассовой смены: строки */
class ShiftReportReceipt extends WarehouseModel
{
    protected $table = 'doc_shift_reports_receipts';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\ShiftReport::class, 'parent_uuid', 'uuid');
    }

    public function receipt(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Receipt::class, 'receipt_uuid', 'uuid');
    }
}
