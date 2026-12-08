<?php

use Illuminate\Support\Facades\Route;
use Src\IntegrationLog\Infrastructure\Http\Controllers\LogController;
use Src\IntegrationLog\Infrastructure\Http\Controllers\LogSummaryController;

// Loaded inside the /api/v1 group of routes/api.php.
Route::get('bitacora', [LogController::class, 'index']);
// Observability dashboard data (#63).
Route::get('bitacora/resumen', LogSummaryController::class);
