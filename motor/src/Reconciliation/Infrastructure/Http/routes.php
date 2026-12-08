<?php

use Illuminate\Support\Facades\Route;
use Src\Reconciliation\Infrastructure\Http\ReconciliationController;

// Loaded inside the authenticated /api/v1 group of routes/api.php (brief 4.2).
Route::get('reconciliaciones', [ReconciliationController::class, 'index']);
Route::post('reconciliaciones/ejecutar', [ReconciliationController::class, 'run'])->can('run-reconciliation');
Route::post('reconciliaciones/{id}/aprobar', [ReconciliationController::class, 'approve'])->whereNumber('id');
Route::post('reconciliaciones/{id}/rechazar', [ReconciliationController::class, 'reject'])->whereNumber('id');
Route::post('reconciliaciones/{id}/revertir', [ReconciliationController::class, 'revert'])->whereNumber('id');
