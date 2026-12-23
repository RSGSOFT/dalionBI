<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;

/** Статьи движения денежных средств */
class CashflowItem extends WarehouseModel
{
    protected $table = 'cat_cashflow_items';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
    ];
}
