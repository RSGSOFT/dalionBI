<?php

use App\Http\Controllers\McpController;
use App\Http\Middleware\LocalOnly;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Token access without sessions and cookies.
        then: fn () => Route::post('/mcp', McpController::class)->middleware('throttle:mcp'),
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(LocalOnly::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
