<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Перемещение денег */
class CashTransfer extends WarehouseModel
{
    protected $table = 'doc_cash_transfers';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'change_date' => 'datetime',
        'create_cash_orders' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function senderCashbox(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Cashbox::class, 'sender_cashbox_uuid', 'uuid');
    }

    public function recipientCashbox(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Cashbox::class, 'recipient_cashbox_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function cashFlowItem(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\CashflowItem::class, 'cash_flow_item_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }
}
