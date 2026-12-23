<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Ввод остатков по банковскому счету */
class OpeningBank extends WarehouseModel
{
    protected $table = 'doc_opening_bank';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'change_date' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Company::class, 'company_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function baseDocument(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'base_document_type', 'base_document_uuid', 'uuid');
    }

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(OpeningBankBankAccount::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
