<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Перенос взаиморасчетов: строки */
class SettlementTransferIncoming extends WarehouseModel
{
    protected $table = 'doc_settlement_transfers_incoming';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\SettlementTransfer::class, 'parent_uuid', 'uuid');
    }

    public function counterparty(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'counterparty_uuid', 'uuid');
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'contract_uuid', 'uuid');
    }

    public function settlementBasis(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'settlement_basis_type', 'settlement_basis_uuid', 'uuid');
    }
}
