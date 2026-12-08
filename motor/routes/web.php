<?php

use Illuminate\Support\Facades\Route;

// The engine is an API: its routes live in routes/api.php.
// The observability dashboard (#63) is a static page that reads GET /api/v1/bitacora/resumen.
Route::view('/dashboard', 'dashboard');
