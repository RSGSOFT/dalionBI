<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Перенос взаиморасчетов */
class SettlementTransfer extends WarehouseModel
{
    protected $table = 'doc_settlement_transfers';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'change_date' => 'datetime',
        'payment_due_date' => 'date',
    ];

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function incoming(): HasMany
    {
        return $this->hasMany(SettlementTransferIncoming::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }

    public function outgoing(): HasMany
    {
        return $this->hasMany(SettlementTransferOutgoing::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
