<?php

use App\Http\Controllers\PanelController;
use Illuminate\Support\Facades\Route;

// The engine is an API: its routes live in routes/api.php.
// The only web page is the observability panel (brief 4.4), behind a session login.
Route::get('panel/login', [PanelController::class, 'loginForm'])->name('login');
Route::post('panel/login', [PanelController::class, 'login'])->middleware('throttle:tokens');
Route::post('panel/logout', [PanelController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('panel', [PanelController::class, 'show'])->middleware(['auth', 'can:view-dashboard'])->name('panel');
Route::redirect('dashboard', '/panel');
