<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Статьи затрат */
class ExpenseItem extends WarehouseModel
{
    protected $table = 'cat_expense_items';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_folder' => 'boolean',
        'is_deleted' => 'boolean',
        'raspredelenie_pribyli' => 'boolean',
    ];

    public function parentFolder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\ExpenseItem::class, 'parent_uuid', 'uuid');
    }

    public function childRecords(): HasMany
    {
        return $this->hasMany(self::class, 'parent_uuid', 'uuid');
    }
}
