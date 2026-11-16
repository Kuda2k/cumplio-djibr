<?php

use App\Http\Controllers\SaludController;
use Illuminate\Support\Facades\Route;

// Fuera del grupo `web`: debe responder aunque la BD (sesión) esté caída y sin cookies.
Route::get('/salud', SaludController::class)->name('salud');

// Identificador publico de destino: permite comprobar que dji.test realmente llega a DJI.
Route::get('/salud/dji', static fn () => response()->json(['system' => 'DJI', 'service' => 'cumplio-dji-dev']))
    ->name('salud.dji');
