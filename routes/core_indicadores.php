<?php

declare(strict_types=1);

use App\Http\Controllers\Integraciones\CoreDjibrIndicadoresController;
use Illuminate\Support\Facades\Route;

// Ruta SIN grupo web: no acepta cookies ni tickets de ingreso al usuario.
Route::get('/internal/core/indicadores-djibr', CoreDjibrIndicadoresController::class)
    ->middleware('throttle:600,1')
    ->name('internal.core.indicadores-djibr');
