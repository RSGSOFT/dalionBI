<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Ввод остатков по банковскому счету: строки */
class OpeningBankBankAccount extends WarehouseModel
{
    protected $table = 'doc_opening_bank_bank_accounts';

    protected $primaryKey = null;

    public $incrementing = false;

    public function owningRecord(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\OpeningBank::class, 'parent_uuid', 'uuid');
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\BankAccount::class, 'bank_account_uuid', 'uuid');
    }
}
