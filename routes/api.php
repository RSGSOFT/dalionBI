<?php

use App\Http\Controllers\McpController;
use Illuminate\Support\Facades\Route;

// Everything here is open to any IP address (see LocalOnly), without sessions and cookies.
// Each route must check its own key.
Route::post('/mcp', McpController::class)->middleware('throttle:mcp');
