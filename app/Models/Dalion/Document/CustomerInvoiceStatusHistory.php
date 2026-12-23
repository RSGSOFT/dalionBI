<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Счет: строки */
class CustomerInvoiceStatusHistory extends WarehouseModel
{
    protected $table = 'doc_customer_invoices_status_history';

    protected $primaryKey = null;

    public $incrementing = false;

    protected $casts = [
        'change_date' => 'datetime',
    ];

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\CustomerInvoice::class, 'parent_uuid', 'uuid');
    }
}
