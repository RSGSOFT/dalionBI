<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;

/** Валюты */
class Currency extends WarehouseModel
{
    protected $table = 'cat_currencies';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
    ];
}
