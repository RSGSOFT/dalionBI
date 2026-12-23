<?php

namespace App\Models\Dalion\Document;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Подтверждение переоценки */
class RevaluationConfirmation extends WarehouseModel
{
    protected $table = 'doc_revaluation_confirmations';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'date' => 'datetime',
        'posted' => 'boolean',
        'is_deleted' => 'boolean',
        'change_date' => 'datetime',
    ];

    public function baseDocument(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\Revaluation::class, 'base_document_uuid', 'uuid');
    }

    public function revaluationAct(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Document\Revaluation::class, 'revaluation_act_uuid', 'uuid');
    }

    public function documentCurrency(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Currency::class, 'document_currency_uuid', 'uuid');
    }

    public function priceCategory(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\PriceCategory::class, 'price_category_uuid', 'uuid');
    }
}
