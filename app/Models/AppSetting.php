<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;

class AppSetting
{
    public static function get(string $key, ?string $default = null): ?string
    {
        return DB::table('app_settings')->where('key', $key)->value('value') ?? $default;
    }

    public static function set(string $key, ?string $value): void
    {
        DB::table('app_settings')->upsert([['key' => $key, 'value' => $value]], ['key'], ['value']);
    }
}
