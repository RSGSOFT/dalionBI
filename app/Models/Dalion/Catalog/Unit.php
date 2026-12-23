<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;

/** Единицы измерения */
class Unit extends WarehouseModel
{
    protected $table = 'cat_units';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
    ];
}
