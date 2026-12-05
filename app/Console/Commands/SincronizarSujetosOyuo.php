<?php

namespace App\Console\Commands;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Core\VinculadorAutomatico;
use App\Models\Carga;
use App\Models\Registro;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Log;

/** Sincroniza NUEVAS identidades, sin reemplazar vinculaciones ni modificar Excel. */
final class SincronizarSujetosOyuo extends Command
{
    protected $signature = 'djibr:oyuo-sincronizar {--entidad= : ID obligatorio de entidad CORE} {--aplicar : Confirma inserción de nuevos sujetos}';
    protected $description = 'Previsualiza o sincroniza Sujetos obligados + OyUO (sin alterar asignaciones)';

    public function handle(VinculadorAutomatico $vinculador): int
    {
        $id = filter_var($this->option('entidad'), FILTER_VALIDATE_INT);
        if ($id === false || $id < 1) {
            $this->error('Debe indicar --entidad=ID válido.');
            return self::FAILURE;
        }
        $id = (int) $id;
        if (!Schema::hasTable('djibr_sujetos_oyuo')) {
            $this->error('F41A requiere primero la migración del directorio.');
            return self::FAILURE;
        }
        if (!DB::table('djibr_entidades')->where('id', $id)->exists()) {
            $this->error('Entidad inexistente en DJIBR.');
            return self::FAILURE;
        }

        $candidatos = CurrentEntidad::usar($id, function () use ($id) {
            $anios = Carga::query()->distinct()->pluck('anio')->map(fn ($v) => (int) $v)->all();
            $vigentes = CargasVigentes::deEntidad($id, $anios);
            if (!$vigentes) { return []; }
            $cargas = array_values($vigentes);
            usort($cargas, fn ($a, $b) => $b->anio <=> $a->anio);
            $prioridad = [];
            foreach ($cargas as $n => $carga) { $prioridad[$carga->id] = $n; }
            $registros = Registro::query()->whereIn('carga_id', array_keys($prioridad))
                ->whereNotNull('dni')->orderByDesc('id')->get()
                ->sort(fn ($a, $b) => [
                    $prioridad[$a->carga_id] ?? PHP_INT_MAX,
                    ($a->fecha_cese !== null || trim((string) ($a->tipo_cese ?? '')) !== '') ? 1 : 0,
                    -$a->id,
                ] <=> [
                    $prioridad[$b->carga_id] ?? PHP_INT_MAX,
                    ($b->fecha_cese !== null || trim((string) ($b->tipo_cese ?? '')) !== '') ? 1 : 0,
                    -$b->id,
                ]);
            $actual = [];
            foreach ($registros as $r) {
                $dni = trim((string) $r->dni);
                if ($dni !== '' && !isset($actual[$dni])) { $actual[$dni] = $r; }
            }
            $resultado = [];
            foreach ($actual as $r) {
                // Misma regla de cese del KPI: fecha_cese O tipo_cese informados.
                if ($r->fecha_cese !== null || trim((string) ($r->tipo_cese ?? '')) !== '') { continue; }
                $dni = trim((string) $r->dni);
                $cargo = trim((string) $r->cargo);
                $cargoClave = mb_strtolower(preg_replace('/\s+/u', ' ', $cargo) ?? $cargo, 'UTF-8');
                if ($cargoClave === '' || mb_strlen($cargoClave) > 400) { continue; }
                $clave = $dni.'|'.$cargoClave;
                $resultado[$clave] = [
                    'entidad_id' => $id, 'dni' => $dni, 'cargo' => $cargo,
                    'cargo_clave' => $cargoClave, 'nombre' => (string) $r->nombre,
                    'fecha_inicio_referencia' => $r->fecha_inicio?->format('Y-m-d'),
                ];
            }
            return array_values($resultado);
        });

        $existentes = DB::table('djibr_sujetos_oyuo')->where('entidad_id', $id)
            ->get(['dni', 'cargo_clave'])->mapWithKeys(fn ($r) => [$r->dni.'|'.$r->cargo_clave => true])->all();
        $nuevos = array_values(array_filter($candidatos, fn ($r) => !isset($existentes[$r['dni'].'|'.$r['cargo_clave']])));
        $this->line('F41A_CONTEO entidad='.$id.' activos_candidatos='.count($candidatos).' existentes='.count($existentes).' nuevos='.count($nuevos));
        if (!$this->option('aplicar')) {
            try {
                $plan = $vinculador->ejecutar($id, false);
                $this->line($this->resumenVinculos($id, $plan));
            } catch (\Throwable $e) {
                Log::warning('DJIBR_R114_OYUO_PREVIEW_FALLO', [
                    'entidad_id' => $id, 'clase' => get_class($e),
                ]);
                $this->error('R114_PREVIEW_BLOQUEADO: CORE no pudo validar los cargos.');
                return self::FAILURE;
            }
            $this->info('F41A_PREVIEW_OK: sin escrituras. Use --aplicar solo tras validar conteos.');
            return self::SUCCESS;
        }
        $insertados = 0;
        DB::transaction(function () use ($id, $nuevos, &$insertados) {
            // Serializa las altas de una misma entidad. Verifica otra vez dentro
            // del bloqueo porque una importación y la tarea diaria pueden coincidir.
            DB::table('djibr_entidades')->where('id', $id)->lockForUpdate()->first(['id']);
            foreach ($nuevos as $item) {
                // Clave estable: entidad + DNI + cargo normalizado. Nunca
                // reemplazar registros existentes ni modificar oyuo_core_id.
                $yaExiste = DB::table('djibr_sujetos_oyuo')
                    ->where('entidad_id', $id)
                    ->where('dni', $item['dni'])
                    ->where('cargo_clave', $item['cargo_clave'])
                    ->exists();
                if ($yaExiste) { continue; }
                $ahora = now();
                $insertados += DB::table('djibr_sujetos_oyuo')->insertOrIgnore($item + [
                    'oyuo_core_id' => null, 'created_at' => $ahora, 'updated_at' => $ahora,
                ]) ? 1 : 0;
            }
        });
        $this->info('F41A_SYNC_OK: insertados='.$insertados.' vinculaciones_previas_intactas=SI');
        // La importación y la tarea diaria usan este mismo comando.
        // Vincular solo después de insertar; las asociaciones manuales son intocables.
        try {
            $plan = $vinculador->ejecutar($id, true);
            $this->info($this->resumenVinculos($id, $plan));
        } catch (\Throwable $e) {
            Log::warning('DJIBR_R114_OYUO_VINCULACION_FALLO', [
                'entidad_id' => $id, 'clase' => get_class($e),
            ]);
            $this->error('R114_VINCULACION_BLOQUEADA: no se aplicaron relaciones inseguras.');
            return self::FAILURE;
        }
        return self::SUCCESS;
    }

    private function resumenVinculos(int $id, array $plan): string
    {
        return sprintf(
            'R114_OYUO entidad=%d pendientes=%d unicos=%d ambiguos=%d sin_match=%d vinculados_nuevos=%d',
            $id, $plan['pendientes'], $plan['unicos'], $plan['ambiguos'],
            $plan['sin_match'], $plan['aplicados']
        );
    }
}
