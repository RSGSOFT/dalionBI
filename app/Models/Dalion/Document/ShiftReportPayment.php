<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Отчет кассовой смены: строки */
class ShiftReportPayment extends WarehouseModel
{
    protected $table = 'doc_shift_reports_payments';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\ShiftReport::class, 'parent_uuid', 'uuid');
    }

    public function paymentType(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PaymentType::class, 'payment_type_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function expenseItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\ExpenseItem::class, 'expense_item_uuid', 'uuid');
    }
}
