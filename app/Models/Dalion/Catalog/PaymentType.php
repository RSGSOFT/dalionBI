<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Виды оплаты */
class PaymentType extends WarehouseModel
{
    protected $table = 'cat_payment_types';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_deleted' => 'boolean',
    ];

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function expenseItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\ExpenseItem::class, 'expense_item_uuid', 'uuid');
    }
}
