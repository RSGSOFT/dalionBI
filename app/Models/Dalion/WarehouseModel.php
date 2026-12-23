<?php

namespace App\Models\Dalion;

use Illuminate\Database\Eloquent\Model;

/** Warehouse tables are filled only by the importer, so models are read-only. */
abstract class WarehouseModel extends Model
{
    public $timestamps = false;

    protected $guarded = ['*'];

    protected static function booted(): void
    {
        static::saving(fn () => false);
        static::deleting(fn () => false);
    }
}
