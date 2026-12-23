<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;

/** Партии номенклатуры */
class Batch extends WarehouseModel
{
    protected $table = 'cat_batches';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
    ];
}
