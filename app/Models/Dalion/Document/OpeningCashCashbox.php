<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ввод остатков кассы: строки */
class OpeningCashCashbox extends WarehouseModel
{
    protected $table = 'doc_opening_cash_cashboxes';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\OpeningCash::class, 'parent_uuid', 'uuid');
    }

    public function cashbox(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Cashbox::class, 'cashbox_uuid', 'uuid');
    }
}
