<?php

namespace App\Djibr\Panel;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Calc\ConteosCarga;
use App\Djibr\Calc\Estado;
use App\Djibr\Calc\IndicadorCalculator;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Calc\PreventivoQuery;
use App\Djibr\Calc\PreventivoOportunidadQuery;
use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Feriado;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;
use Carbon\CarbonImmutable;

/**
 * Arma el Panel con los datos reales (PLAN §6 y §9.2). Cada año usa solo su carga de mayor mes; la fecha de
 * referencia es la fecha de corte de esa carga. Las cifras proceden de las cargas de PostgreSQL; solo sus conteos derivados pueden reutilizarse en cache versionada.
 */
final class PanelService
{
    /** El Panel muestra los 5 años habilitados más recientes (PLAN §8.8). */
    private const MAXIMO_BLOQUES = 5;

    public function __construct(
        private readonly AniosHabilitadosResolver $anios,
        private readonly IndicadorCalculator $indicador,
        private readonly PreventivoQuery $preventivo,
        private readonly PreventivoOportunidadQuery $preventivoOportunidad,
    ) {}

    /**
     * Año y mes por defecto (PLAN §9.2): el año habilitado más reciente con carga (si ninguno, el más reciente);
     * el mes actual de Lima si ese es el año en curso, si no el mes de la última carga de ese año.
     *
     * @return array{int, int}
     */
    public function seleccion(int $entidadId, ?int $anio = null, ?int $mes = null): array
    {
        $habilitados = $this->habilitados($entidadId);
        $cargas = CargasVigentes::deEntidad($entidadId, $habilitados);

        // Solo los años que el Panel dibuja (los 5 más recientes) pueden elegirse: un año fuera de esa lista dejaría el
        // selector sin opción marcada y «DJIBR por estado» de un año sin bloque.
        $anio = CargasVigentes::anioPorDefecto(array_slice($habilitados, -self::MAXIMO_BLOQUES), $cargas, $anio);

        if ($mes === null || $mes < 1 || $mes > 12) {
            $ahora = CarbonImmutable::now();
            $mes = $anio === $ahora->year ? $ahora->month : (isset($cargas[$anio]) ? $cargas[$anio]->mes : $ahora->month);
        }

        return [$anio, $mes];
    }

    public function build(int $entidadId, int $anioSel, int $mesSel): PanelVM
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anioSel, $mesSel) {
            $habilitados = $this->habilitados($entidadId);
            $cargas = CargasVigentes::deEntidad($entidadId, $habilitados);
            $mostrados = array_slice($habilitados, -self::MAXIMO_BLOQUES);

            // F65.7B: SOLO datos numericos cacheables. Nunca cachear identidad ni permisos CORE.
            // El contexto institucional y permisos se construyen para cada solicitud.
            $metricas = $this->metricasVigentes($entidadId, $anioSel, $mesSel, $habilitados, $mostrados, $cargas);

            return new PanelVM(
                entidad: $this->entidad($entidadId),
                anio: $anioSel,
                mes: $mesSel,
                anios: $mostrados,
                porEstado: new EstadoResumenVM($metricas['estados']),
                totalRegistros: array_sum(array_map(fn (Carga $c) => $c->total_registros, $cargas)), // badge: última carga de cada año habilitado
                bloques: array_map(fn (int $anio) => $this->bloque(
                    $anio, $mesSel, $cargas[$anio] ?? null,
                    $metricas['conteos'][$anio] ?? [], ($metricas['preventivos'][$anio] ?? [])
                ), $mostrados),
                puede: PermisosVM::desdeCtx(ContextoSesion::ctx()),
            );
        });
    }

    /** @return list<int> */
    private function habilitados(int $entidadId): array
    {
        return $this->anios->paraEntidadDeSesion($entidadId);
    }

    public function entidad(int $entidadId): EntidadVM
    {
        $fila = Entidad::find($entidadId);
        $deLaBase = $fila === null ? [] : [
            'entidad_nombre' => $fila->nombre,
            'entidad_logo_url' => $fila->logo_url,
            'titular' => $fila->titular,
            'titular_cargo' => $fila->titular_cargo,
            'funcionario_responsable' => $fila->funcionario_responsable,
            'funcionario_responsable_cargo' => $fila->funcionario_responsable_cargo,
            'operador' => $fila->operador,
        ];

        // Lo que trae la sesión del CORE manda sobre lo guardado en djibr_entidades.
        return EntidadVM::desdeCtx(
            array_filter(ContextoSesion::ctx(), fn ($v) => is_string($v) && trim($v) !== '') + $deLaBase,
            logoPropio: $fila?->logo_cache_path !== null,
        );
    }

    /**
     * Versionado por TODAS las cargas mensuales de los años habilitados.
     * Si se reimporta febrero, la firma cambia aunque noviembre siga vigente.
     * El calculo del panel mantiene la seleccion F21: mayor mes por año.
     * La identidad y los permisos de CORE nunca entran en caché.
     *
     * @param list<int> $habilitados
     * @param list<int> $mostrados
     * @param array<int,Carga> $cargas
     */
    private function metricasVigentes(int $entidadId, int $anioSel, int $mesSel, array $habilitados, array $mostrados, array $cargas): array
    {
        // Una firma versionada de todos los meses cubre actualizaciones tardías
        // e incluso sustituciones de meses que hoy no son la carga vigente.
        $versiones = Carga::query()
            ->whereIn('anio', $habilitados)
            ->orderBy('anio')->orderBy('mes')->orderBy('id')
            ->get(['id', 'anio', 'mes', 'fecha_corte', 'archivo_sha256', 'total_registros', 'updated_at'])
            ->map(fn (Carga $carga) => [
                (int) $carga->anio, (int) $carga->mes, (int) $carga->id,
                (string) $carga->archivo_sha256, (int) $carga->total_registros,
                (string) ($carga->fecha_corte?->format('Y-m-d H:i:s.u') ?? ''),
                (string) ($carga->updated_at?->format('Y-m-d H:i:s.u') ?? ''),
            ])->all();
        // Feriados globales se comparten, particulares solo los de la entidad actual.
        // Se consulta fecha e ID (no motivos ni usuarios) para evitar resultados obsoletos.
        $feriados = Feriado::withoutGlobalScopes()
            ->where(fn ($q) => $q->whereNull('entidad_id')->orWhere('entidad_id', $entidadId))
            ->orderBy('id')->get(['id', 'fecha', 'entidad_id'])
            ->map(fn (Feriado $feriado) => [
                (int) $feriado->id,
                $feriado->entidad_id === null ? null : (int) $feriado->entidad_id,
                $feriado->fecha->toDateString(),
            ])->all();

        $fechaLima = CarbonImmutable::now('America/Lima')->toDateString();
        $firma = hash('sha256', json_encode([
            'f03.4reportes.v1', $entidadId, $anioSel, $mesSel,
            $habilitados, $mostrados, $versiones, $feriados, $fechaLima,
        ], JSON_THROW_ON_ERROR));
        $clave = 'djibr:f65_7b:panel:numeros:'.$firma;

        try {
            $guardadas = Cache::get($clave);
            if (is_array($guardadas)
                && ($guardadas['anios'] ?? null) === $mostrados
                && is_array($guardadas['estados'] ?? null)
                && is_array($guardadas['conteos'] ?? null)
                && is_array($guardadas['preventivos'] ?? null)
                && count($guardadas['conteos']) === count($mostrados)
                && count($guardadas['preventivos']) === count($mostrados)) {
                return $guardadas;
            }
        } catch (Throwable $e) {
            // La disponibilidad del panel no debe depender del subsistema de cache.
            Log::warning('F65_7B_CACHE_LECTURA_NO_DISPONIBLE', ['tipo' => get_class($e)]);
        }

        $metricas = ['anios' => $mostrados, 'estados' => [], 'conteos' => [], 'preventivos' => []];
        $seleccionada = $cargas[$anioSel] ?? null;
        $metricas['estados'] = $seleccionada === null ? [] : ConteosCarga::porEstado($seleccionada);

        foreach ($mostrados as $anio) {
            $carga = $cargas[$anio] ?? null;
            $metricas['conteos'][$anio] = $carga === null ? [] : ConteosCarga::porOportunidadEstado($carga);
            $metricas['preventivos'][$anio] = $carga === null ? [] : [
                'inicio' => $this->preventivoOportunidad->filas($entidadId, $anio, Oportunidad::INICIO)->count(),
                'periodica' => $this->preventivo->personas($entidadId, $anio, $mesSel)->count(),
                'cese' => $this->preventivoOportunidad->filas($entidadId, $anio, Oportunidad::CESE)->count(),
            ];
        }

        try {
            // El TTL acota la retencion, pero cambios de cargas/feriados alteran
            // la clave en el siguiente request, sin esperar a que transcurra el TTL.
            Cache::put($clave, $metricas, 900);
        } catch (Throwable $e) {
            Log::warning('F65_7B_CACHE_ESCRITURA_NO_DISPONIBLE', ['tipo' => get_class($e)]);
        }
        return $metricas;
    }

    /** Construye siempre los objetos de vista actuales (sin guardar PHP classes en cache). */
    private function bloque(int $anio, int $mes, ?Carga $carga, array $conteos, array $preventivo): BloqueVM
    {
        $filas = [];
        foreach (Oportunidad::cases() as $op) {
            $estados = $conteos[$op->value] ?? [];
            $indicador = $this->indicador->desdeConteos($estados);

            $filas[] = new FilaVM(
                op: $op,
                botones: $this->botones($anio, $mes, $op, $carga !== null, [
                    'monitoreo' => array_sum($estados),
                    'correctivo' => $this->correctivos($estados),
                    'preventivo' => $carga !== null ? (int) ($preventivo[$op->slug()] ?? 0) : 0,
                ]),
                pct: $indicador->pct,
                gauge: $indicador->gauge,
            );
        }

        return new BloqueVM(
            anio: $anio,
            total: $carga?->total_registros ?? 0,
            fechaCorte: $carga?->fecha_corte->format('Y-m-d H:i'),
            filas: $filas,
            sinCarga: $carga === null,
        );
    }

    /** @param array<string, int> $estados */
    private function correctivos(array $estados): int
    {
        $n = 0;

        foreach ($estados as $codigo => $cantidad) {
            $n += Estado::tryFrom((string) $codigo)?->esCorrectivo() ? $cantidad : 0;
        }

        return $n;
    }

    /** Los cuatro reportes de cada oportunidad, en orden aprobado. */
    private function botones(int $anio, int $mes, Oportunidad $op, bool $conCarga, array $valores): array
    {
        $href = fn (string $tipo, string $extra = '') => $conCarga ? "/reportes/{$anio}/{$op->slug()}-{$tipo}.pdf{$extra}" : null;
        $seguimiento = $op === Oportunidad::INICIO ? 'isci' : 'seguimiento';
        return [
            new BotonVM('monitoreo', (string) $valores['monitoreo'], 'Monitoreo', $href('monitoreo'), 'normal', 'izq'),
            new BotonVM($seguimiento, $op === Oportunidad::INICIO ? 'ISCI' : 'SEG', 'Seguimiento', $href($seguimiento), 'isci', 'centro'),
            new BotonVM('preventivo', (string) $valores['preventivo'], 'Preventivo', $href('preventivo', $op === Oportunidad::PERIODICA ? "?mes={$mes}" : ''), 'preventivo', 'medio'),
            new BotonVM('correctivo', (string) $valores['correctivo'], 'Correctivo', $href('correctivo'), 'normal', 'der'),
        ];
    }
}
