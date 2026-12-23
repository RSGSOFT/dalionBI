<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Отчет кассовой смены: строки */
class ShiftReportMarkData extends WarehouseModel
{
    protected $table = 'doc_shift_reports_mark_data';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'is_return' => 'boolean',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\ShiftReport::class, 'parent_uuid', 'uuid');
    }
}
