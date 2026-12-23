<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Клиенты */
class Client extends WarehouseModel
{
    protected $table = 'cat_clients';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_folder' => 'boolean',
        'is_deleted' => 'boolean',
        'registration_date' => 'date',
        'updated_date' => 'datetime',
        'ne_uchastvuet_vrassylkakh' => 'boolean',
    ];

    public function parentFolder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Client::class, 'parent_uuid', 'uuid');
    }

    public function childRecords(): HasMany
    {
        return $this->hasMany(self::class, 'parent_uuid', 'uuid');
    }
}
