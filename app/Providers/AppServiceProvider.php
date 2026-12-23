<?php

namespace App\Providers;

use App\Http\Middleware\AdminOnly;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Without this, panel actions sent to /livewire/update would skip the login check.
        Livewire::addPersistentMiddleware([AdminOnly::class]);
        Relation::morphMap(config('dalion_morphs'));
        RateLimiter::for('mcp', fn ($request) => Limit::perMinute(120)->by($request->ip()));
    }
}
