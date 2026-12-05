<?php

declare(strict_types=1);

namespace App\Services\Djibr;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Core\CatalogoOyuoCore;
use App\Djibr\Core\CurrentEntidad;
use Illuminate\Support\Facades\DB;
use DomainException;

/**
 * Dashboard 04. Lectura exclusivamente por entidad y carga anual vigente.
 * Relación acreditada: entidad + DNI + cargo_clave; ningún órgano se infiere del cargo.
 * Los estados cuentan obligaciones del Excel, no personas únicas.
 */
final class RankingOrganicoService
{
    public function __construct(private readonly CatalogoOyuoCore $core) {}

    /** @return array<string,mixed> */
    public function datos(int $entidadId, int $anio): array
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio): array {
            $carga = CargasVigentes::deEntidad($entidadId, [$anio])[$anio] ?? null;
            if ($carga === null) {
                return [
                    'disponible' => false,
                    'motivo' => 'Este año todavía no tiene una carga DJIBR vigente. No se publican cifras sin fuente.',
                ];
            }

            $asignaciones = [];
            foreach (DB::table('djibr_sujetos_oyuo')
                ->where('entidad_id', $entidadId)
                ->get(['dni', 'cargo_clave', 'oyuo_core_id']) as $sujeto) {
                $clave = trim((string) $sujeto->dni).'|'.(string) $sujeto->cargo_clave;
                $asignaciones[$clave] = $sujeto->oyuo_core_id === null ? null : (int) $sujeto->oyuo_core_id;
            }

            // La fuente del nombre es exclusivamente el catálogo autorizado de CORE.
            // Si CORE no responde, no se presenta un ranking aparentemente certificado.
            try {
                $catalogo = $this->core->obtenerParaLectura($entidadId);
            } catch (\Throwable $e) {
                return [
                    'disponible' => false,
                    'motivo' => 'No se pudo validar el catálogo de órganos y unidades orgánicas de CORE. El ranking no se muestra para evitar atribuciones incorrectas.',
                ];
            }

            $filas = [];
            foreach ($catalogo as $id => $organo) {
                $nombre = trim((string) ($organo['nombre'] ?? ''));
                if ((int) $id <= 0 || $nombre === '') {
                    throw new DomainException('El catálogo CORE contiene un órgano o unidad orgánica inválido.');
                }
                $filas[(int) $id] = $this->fila($nombre, (int) $id);
            }
            $cantidadOrganos = count($filas); // KPI: conserva el total del catálogo CORE.
            $sinAsignacion = $this->fila('Sin asignación', null);
            $totales = $this->fila('Total general', null);
            $noReconocidos = 0;

            DB::table('djibr_registros')
                ->where('entidad_id', $entidadId)
                ->where('carga_id', (int) $carga->id)
                ->select(['id', 'dni', 'cargo', 'estado'])
                ->orderBy('id')
                ->chunkById(500, function ($registros) use (&$filas, &$sinAsignacion, &$totales, &$noReconocidos, $asignaciones): void {
                    foreach ($registros as $registro) {
                        $dni = trim((string) $registro->dni);
                        $cargo = trim((string) $registro->cargo);
                        $claveCargo = mb_strtolower(preg_replace('/\s+/u', ' ', $cargo) ?? $cargo, 'UTF-8');
                        $clave = $dni.'|'.$claveCargo;
                        $id = $asignaciones[$clave] ?? null;
                        $estado = (string) $registro->estado;

                        $grupo = match ($estado) {
                            'PRESENTADO' => 'presentado',
                            'PRESENTACION_TARDIA' => 'tardia',
                            'NO_PRESENTADO' => 'no_presentado',
                            default => 'otros',
                        };

                        if ($id !== null && isset($filas[$id])) {
                            $filas[$id][$grupo]++;
                            $filas[$id]['total']++;
                        } else {
                            $sinAsignacion[$grupo]++;
                            $sinAsignacion['total']++;
                            if ($id !== null) {
                                $noReconocidos++;
                            }
                        }
                        $totales[$grupo]++;
                        $totales['total']++;
                    }
                }, 'id');

            // No se oculta ningún registro: suma exhaustiva por estado y por órgano.
            if ($totales['total'] !== (int) $carga->total_registros) {
                throw new DomainException('El total de la carga vigente no coincide con sus registros. No se publica el ranking.');
            }
            $sumas = ['presentado' => 0, 'tardia' => 0, 'no_presentado' => 0, 'otros' => 0, 'total' => 0];
            foreach (array_merge(array_values($filas), [$sinAsignacion]) as $fila) {
                foreach (array_keys($sumas) as $clave) {
                    $sumas[$clave] += $fila[$clave];
                }
            }
            foreach ($sumas as $clave => $valor) {
                if ($valor !== $totales[$clave]) {
                    throw new DomainException('La conciliación del ranking por estado no coincide: '.$clave);
                }
            }

            foreach ($filas as &$fila) {
                $fila['avance'] = $this->avance($fila);
            }
            unset($fila);
            // R108: no mostrar órganos sin obligaciones; preserva la conciliación previa
            // y el total real del catálogo CORE para los KPIs.
            $filas = array_values(array_filter(
                $filas,
                static fn (array $fila): bool => $fila['total'] > 0
            ));
            usort($filas, static function (array $a, array $b): int {
                if ($a['total'] === 0 && $b['total'] > 0) return 1;
                if ($b['total'] === 0 && $a['total'] > 0) return -1;
                return ($b['avance'] ?? -1) <=> ($a['avance'] ?? -1)
                    ?: $b['presentado'] <=> $a['presentado']
                    ?: strcmp($a['nombre'], $b['nombre'])
                    ?: $a['id'] <=> $b['id'];
            });
            $posicion = 0;
            foreach ($filas as &$fila) {
                $fila['posicion'] = $fila['total'] > 0 ? ++$posicion : null;
            }
            unset($fila);
            $sinAsignacion['avance'] = $this->avance($sinAsignacion);
            $totales['avance'] = $this->avance($totales);

            return [
                'disponible' => true,
                'anio' => $anio,
                'mes' => (int) $carga->mes,
                'filas' => $filas,
                'sinAsignacion' => $sinAsignacion,
                'totales' => $totales,
                'cantidadOrganos' => $cantidadOrganos,
                'conObligaciones' => $posicion,
                'noReconocidos' => $noReconocidos,
                'criterio' => 'Avance = presentadas dentro del plazo / total de obligaciones × 100. No es el indicador ponderado del Observatorio.',
            ];
        });
    }

    /** @return array<string,mixed> */
    private function fila(string $nombre, ?int $id): array
    {
        return [
            'id' => $id,
            'nombre' => $nombre,
            'presentado' => 0,
            'tardia' => 0,
            'no_presentado' => 0,
            'otros' => 0,
            'total' => 0,
            'avance' => null,
            'posicion' => null,
        ];
    }

    private function avance(array $fila): ?float
    {
        return $fila['total'] > 0 ? round(100.0 * $fila['presentado'] / $fila['total'], 1) : null;
    }
}
