<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Контрагенты: строки */
class CounterpartyContactInfo extends WarehouseModel
{
    protected $table = 'cat_counterparties_contact_info';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'parent_uuid', 'uuid');
    }
}
