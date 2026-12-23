<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Отчет кассовой смены: строки */
class ShiftReportCertificate extends WarehouseModel
{
    protected $table = 'doc_shift_reports_certificates';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'valid_until' => 'date',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\ShiftReport::class, 'parent_uuid', 'uuid');
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'unit_uuid', 'uuid');
    }

    public function characteristic(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'characteristic_uuid', 'uuid');
    }

    public function packageUnit(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Unit::class, 'package_unit_uuid', 'uuid');
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Batch::class, 'batch_uuid', 'uuid');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'product_uuid', 'uuid');
    }
}
