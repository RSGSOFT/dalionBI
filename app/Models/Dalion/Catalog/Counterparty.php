<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Контрагенты */
class Counterparty extends WarehouseModel
{
    protected $table = 'cat_counterparties';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_folder' => 'boolean',
        'is_deleted' => 'boolean',
        'manufacturer' => 'boolean',
        'is_vat_payer' => 'boolean',
        'amount_includes_vat' => 'boolean',
        'is_foreign' => 'boolean',
    ];

    public function mainContract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'main_contract_uuid', 'uuid');
    }

    public function mainCounterpartyAccount(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\BankAccount::class, 'main_counterparty_account_uuid', 'uuid');
    }

    public function orderContract(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Contract::class, 'order_contract_uuid', 'uuid');
    }

    public function workplace(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Warehouse::class, 'workplace_uuid', 'uuid');
    }

    public function parentFolder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Counterparty::class, 'parent_uuid', 'uuid');
    }

    public function childRecords(): HasMany
    {
        return $this->hasMany(self::class, 'parent_uuid', 'uuid');
    }

    public function contactInfo(): HasMany
    {
        return $this->hasMany(CounterpartyContactInfo::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
