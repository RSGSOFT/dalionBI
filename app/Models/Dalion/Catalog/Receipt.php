<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Чеки */
class Receipt extends WarehouseModel
{
    protected $table = 'cat_receipts';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
        'open_date' => 'datetime',
        'close_date' => 'datetime',
    ];

    public function device(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Equipment::class, 'device_uuid', 'uuid');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Client::class, 'client_uuid', 'uuid');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'warehouse_uuid', 'uuid');
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Employee::class, 'cashier_uuid', 'uuid');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Employee::class, 'employee_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ReceiptItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(ReceiptDiscount::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ReceiptPayment::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
