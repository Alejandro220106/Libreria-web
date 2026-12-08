<?php

use Illuminate\Support\Facades\Route;
use Src\Auth\Infrastructure\Http\Controllers\TokenController;

// Loaded inside the /api/v1 group of routes/api.php.
// Public on purpose: this is where a client gets its token (brief 4.3).
Route::post('tokens', [TokenController::class, 'store'])->middleware('throttle:tokens');
