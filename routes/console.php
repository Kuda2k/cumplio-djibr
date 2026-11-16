<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Anti-replay: los `jti` que vencieron hace más de un día ya no hacen falta (PLAN §5.6).
Schedule::command('dji:purgar-tickets')->daily();

// Publicación idempotente: reintenta altas, ampliaciones y desactivaciones pendientes.
Artisan::command('dji:sync-modelos', function (\App\Services\Dji\ModeloCorePublisher $publisher) {
    $result = $publisher->pendientes(30);
    $this->info('DJI -> CORE: '.json_encode($result));
    if ($result['pendientes'] > 0) return 1;
    return 0;
})->purpose('Publicar en CORE modelos operativos DJI pendientes');

Schedule::command('dji:sync-modelos')->everyMinute()->withoutOverlapping(5);

// DJI-OYUO-AUTO: reconciliación de nuevas identidades de TODAS las entidades.
// Exclusivamente altas; conserva las vinculaciones verificadas con CORE.
// Sin --aplicar funciona como vista previa (sin escrituras).
Artisan::command('dji:oyuo-sincronizar-todas {--aplicar : Confirma inserción de nuevos sujetos}', function () {
    $entidades = \Illuminate\Support\Facades\DB::table('dji_entidades')
        ->orderBy('id')->pluck('id');
    $aplicar = (bool) $this->option('aplicar');
    $errores = 0;
    $procesadas = 0;
    foreach ($entidades as $entidadId) {
        $id = (int) $entidadId;
        $salida = null;
        try {
            $codigo = Artisan::call('dji:oyuo-sincronizar', [
                '--entidad' => $id,
                '--aplicar' => $aplicar,
            ]);
            $salida = trim(Artisan::output());
            if ($codigo !== 0) {
                $errores++;
                \Illuminate\Support\Facades\Log::warning('DJI_OYUO_AUTO_FALLO', [
                    'entidad_id' => $id, 'codigo' => $codigo,
                ]);
                $this->warn('OYUO_ENTIDAD_FALLO entidad='.$id.' codigo='.$codigo);
                continue;
            }
            $procesadas++;
            $this->line('OYUO_ENTIDAD_OK entidad='.$id.' '.preg_replace('/\s+/', ' ', $salida));
        } catch (\Throwable $e) {
            $errores++;
            \Illuminate\Support\Facades\Log::warning('DJI_OYUO_AUTO_EXCEPCION', [
                'entidad_id' => $id, 'clase' => get_class($e),
            ]);
            $this->warn('OYUO_ENTIDAD_EXCEPCION entidad='.$id);
        }
    }
    $this->info('OYUO_TODAS procesadas='.$procesadas.' errores='.$errores.' aplicar='.($aplicar ? 'SI' : 'NO'));
    return $errores === 0 ? 0 : 1;
})->purpose('Reconciliar directorio OyUO en todas las entidades DJI; solo altas');

// Respaldo diario: cubre migraciones y cargas fuera del flujo HTTP.
// La sincronización inmediata se dispara desde CargaImporter después del commit.
Schedule::command('dji:oyuo-sincronizar-todas --aplicar')
    ->dailyAt('02:20')->timezone('America/Lima')->withoutOverlapping(120);
