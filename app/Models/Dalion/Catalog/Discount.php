<?php

namespace App\Models\Dalion\Catalog;

use App\Models\Dalion\WarehouseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Скидки */
class Discount extends WarehouseModel
{
    protected $table = 'cat_discounts';

    protected $primaryKey = 'uuid';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $casts = [
        'is_folder' => 'boolean',
        'is_deleted' => 'boolean',
        'is_active' => 'boolean',
        'start_date' => 'date',
        'end_date' => 'date',
        'ispolzovanie_summa_cheka_nach' => 'boolean',
        'ispolzovanie_summa_cheka_kon' => 'boolean',
        'brat_naimenovanie_skidki_iz_klienta' => 'boolean',
        'ispolzovanie_den_nedeli_nach' => 'boolean',
        'ispolzovanie_den_nedeli_kon' => 'boolean',
        'yavlyaetsya_sertifikatom' => 'boolean',
        'ispolzovanie_kol_pozitsii_nach' => 'boolean',
        'ispolzovanie_kol_pozitsii_kon' => 'boolean',
        'ispolzovanie_summa_pozitsii_nach' => 'boolean',
        'ispolzovanie_summa_pozitsii_kon' => 'boolean',
        'vklyucheno_ogranichenie_obektov_vygruzki' => 'boolean',
        'ispolzovat_diapazon_znacheniy_dlya_ruchnoy_skidki' => 'boolean',
    ];

    public function podarochnyySertifikat(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Product::class, 'podarochnyy_sertifikat_uuid', 'uuid');
    }

    public function kharakteristikaSertifikata(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Characteristic::class, 'kharakteristika_sertifikata_uuid', 'uuid');
    }

    public function parentFolder(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Dalion\Catalog\Discount::class, 'parent_uuid', 'uuid');
    }

    public function childRecords(): HasMany
    {
        return $this->hasMany(self::class, 'parent_uuid', 'uuid');
    }

    public function items(): HasMany
    {
        return $this->hasMany(DiscountItem::class, 'parent_uuid', 'uuid')->orderBy('line_no');
    }
}
