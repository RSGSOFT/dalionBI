<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Инкассация: строки */
class CashCollectionBanknote extends WarehouseModel
{
    protected $table = 'doc_cash_collections_banknotes';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\CashCollection::class, 'parent_uuid', 'uuid');
    }
}
