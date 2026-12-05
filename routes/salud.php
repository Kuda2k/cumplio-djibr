<?php

use App\Http\Controllers\SaludController;
use Illuminate\Support\Facades\Route;

// Fuera del grupo `web`: debe responder aunque la BD (sesión) esté caída y sin cookies.
Route::get('/salud', SaludController::class)->name('salud');

// Identificador publico de destino: permite comprobar que djibr.test realmente llega a DJIBR.
Route::get('/salud/djibr', static fn () => response()->json(['system' => 'DJIBR', 'service' => 'cumplio-djibr-dev']))
    ->name('salud.djibr');
