<?php

use App\Http\Controllers\CargaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\FeriadoController;
use App\Http\Controllers\PadronDeclarantesController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\SesionController;
use App\Http\Middleware\EnsureCoreSession;
use Illuminate\Support\Facades\Route;

// Ver Panel, Data, Dashboard y logo: consultar (PLAN §10). Cargas y feriados validan su permiso en su Policy.
Route::middleware('permiso:consultar')->group(function () {
    Route::get('/', [PanelController::class, 'index'])->name('panel');
    Route::get('/data', [DataController::class, 'index'])->name('data');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/logo', [SesionController::class, 'logo'])->name('logo');
});

Route::post('/data/cargas', [CargaController::class, 'store'])->middleware('throttle:cargas')->name('cargas.store');
Route::put('/data/cargas/{carga}', [CargaController::class, 'update'])->middleware('throttle:cargas')->name('cargas.update');
Route::delete('/data/cargas/{carga}', [CargaController::class, 'destroy'])->name('cargas.destroy');
Route::get('/data/cargas/{carga}/archivo', [CargaController::class, 'archivo'])->name('cargas.archivo');

Route::get('/data/padron', [PadronDeclarantesController::class, 'index'])
    ->middleware('permiso:consultar')->name('padron.index');
Route::post('/data/padron', [PadronDeclarantesController::class, 'store'])
    ->middleware(['permiso:consultar', 'throttle:cargas'])->name('padron.store');

Route::post('/feriados', [FeriadoController::class, 'store'])->name('feriados.store');
Route::put('/feriados/{feriado}', [FeriadoController::class, 'update'])->name('feriados.update');
Route::delete('/feriados/{feriado}', [FeriadoController::class, 'destroy'])->name('feriados.destroy');

Route::get('/reportes/{anio}/{tipo}.pdf', [ReporteController::class, 'show'])
    ->where(['anio' => '[0-9]{4}', 'tipo' => '[a-z-]+'])
    ->middleware(['permiso:consultar', 'permiso:reportar', 'throttle:reportes'])
    ->name('reportes.show');

// Vista previa autenticada, sin generar PDF; mismas restricciones que la descarga.
Route::get('/reportes/{anio}/{tipo}/vista', [ReporteController::class, 'preview'])
    ->where(['anio' => '[0-9]{4}', 'tipo' => '[a-z-]+'])
    ->middleware(['permiso:consultar', 'permiso:reportar', 'throttle:reportes'])
    ->name('reportes.preview');

// Salir funciona aunque la sesión ya haya vencido (muestra "Sesión cerrada" en vez de un 401).
Route::post('/salir', [SesionController::class, 'salir'])->withoutMiddleware(EnsureCoreSession::class)->name('salir');

// SSO de la Administración central: no exige entidad ni usa sesión Web Usuario.
Route::get('/administracion/ingreso', \App\Http\Controllers\Djibr\AdminIngresoController::class)
    ->name('djibr.admin.ingreso');

// Administración DJIBR: ruta separada del Web Usuario, posterior al SSO de sesión.
// Solo permiso «administrar» del CORE o vista demo local explícita (sin acciones de escritura).
Route::get('/adm', \App\Http\Controllers\Djibr\AdminDashboardController::class)
    ->middleware(\App\Http\Middleware\AdminDjibrAccess::class)
    ->name('djibr.admin.dashboard');

// Compatibilidad para enlaces administrativos antiguos; el acceso sigue protegido.
Route::redirect('/administracion', '/adm', 302)->name('djibr.admin.legacy');

// Modelo Operativo DJIBR: CRUD aislado y exclusivamente administrativo.
// No comparte sesiones ni permisos con Web Usuario.
Route::prefix('administracion/modelo-operativo')
    ->name('djibr.modelos.')
    ->middleware([\App\Http\Middleware\AdminDjibrAccess::class, 'throttle:60,1'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Djibr\ModeloOperativoController::class, 'index'])->name('index');
        Route::post('/', [\App\Http\Controllers\Djibr\ModeloOperativoController::class, 'store'])->name('store');
        Route::put('/{modelo}', [\App\Http\Controllers\Djibr\ModeloOperativoController::class, 'update'])
            ->whereNumber('modelo')->name('update');
        Route::delete('/{modelo}', [\App\Http\Controllers\Djibr\ModeloOperativoController::class, 'destroy'])
            ->whereNumber('modelo')->name('destroy');
    });

// Feriados Nacionales DJIBR: Administración central; sin entidad activa y sin modificar el Modelo Operativo.
// El calendario de las entidades hereda estas fechas por entidad_id NULL.
Route::prefix('administracion/feriados-nacionales')
    ->name('djibr.feriados-nacionales.')
    ->middleware([\App\Http\Middleware\AdminDjibrAccess::class, 'throttle:60,1'])
    ->group(function () {
        Route::get('/', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'index'])->name('index');
        Route::get('/crear', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'crear'])->name('crear');
        Route::post('/anios', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'crearAnio'])->name('crear-anio');
        Route::get('/anios/{anio}', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'anio'])
            ->where('anio', '[0-9]{4}')->name('anio');
        Route::post('/anios/{anio}/guardar', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'guardarAnio'])
            ->where('anio', '[0-9]{4}')->name('guardar-anio');
        Route::post('/', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'store'])->name('store');
        Route::put('/{feriado}', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'update'])->whereNumber('feriado')->name('update');
        Route::delete('/{feriado}', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'destroy'])->whereNumber('feriado')->name('destroy');
        Route::post('/importar', [\App\Http\Controllers\Djibr\FeriadosNacionalesController::class, 'import'])->name('import');
    });

// F41B: Directorio institucional DJIBR, exclusivamente lectura hasta validar el servicio OyUO de CORE.
Route::get('/data/oyuo', [\App\Http\Controllers\SujetosOyuoController::class, 'index'])
    ->middleware('permiso:consultar')->name('data.oyuo');

// F41D: escritura individual autorizada y validada contra CORE en cada petición.
Route::post('/data/oyuo/{sujeto}/asignar', [\App\Http\Controllers\SujetosOyuoController::class, 'asignar'])
    ->whereNumber('sujeto')->middleware(['permiso:consultar', 'throttle:30,1'])->name('data.oyuo.asignar');
