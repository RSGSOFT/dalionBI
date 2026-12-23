<?php

use App\Http\Controllers\AuthController;
use App\Http\Middleware\AdminOnly;
use App\Livewire;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AuthController::class, 'show'])->name('login');
Route::post('/login', [AuthController::class, 'login']);

Route::middleware(AdminOnly::class)->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', Livewire\Overview::class)->name('overview');
    Route::get('/objects/{prefix}', Livewire\Objects::class)->name('objects');
    Route::get('/monitoring', Livewire\Monitoring::class)->name('monitoring');
    Route::get('/schedule', Livewire\Schedule::class)->name('schedule');
    Route::get('/runs', Livewire\Runs::class)->name('runs');
    Route::get('/relations', Livewire\RelationsPage::class)->name('relations');
    Route::get('/mcp-access', Livewire\McpAccess::class)->name('mcp-access');
    Route::get('/settings', Livewire\Settings::class)->name('settings');
});
