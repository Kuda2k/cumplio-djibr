<?php

declare(strict_types=1);

use App\Http\Controllers\Integraciones\CoreDjiIndicadoresController;
use Illuminate\Support\Facades\Route;

// Ruta SIN grupo web: no acepta cookies ni tickets de ingreso al usuario.
Route::get('/internal/core/indicadores-dji', CoreDjiIndicadoresController::class)
    ->middleware('throttle:600,1')
    ->name('internal.core.indicadores-dji');
