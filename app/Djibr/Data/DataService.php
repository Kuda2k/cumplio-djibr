<?php

namespace App\Djibr\Data;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Calc\Estado;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Panel\PermisosVM;
use App\Djibr\Support\FechaEs;
use App\Djibr\Support\NombrePropio;
use App\Models\Carga;
use App\Models\Feriado;
use App\Models\Registro;
use Illuminate\Database\Eloquent\Builder;

/** Datos de la pantalla Data (PLAN §9.3), todo desde la base y siempre de la entidad activa. */
final class DataService
{
    public const TABS = ['cargas', 'acumulada', 'feriados'];

    public function __construct(private readonly AniosHabilitadosResolver $anios) {}

    /**
     * @param  array{corte?: mixed, q?: mixed, op?: mixed, estado?: mixed, pagina?: mixed}  $consulta
     */
    public function build(int $entidadId, ?int $anio = null, string $tab = 'cargas', array $consulta = [], ?ResultadoCargaVM $resultado = null): DataVM
    {
        return CurrentEntidad::usar($entidadId, function () use ($entidadId, $anio, $tab, $consulta, $resultado) {
            $ctx = ContextoSesion::ctx();
            $habilitados = array_values(array_unique(array_map('intval', $this->anios->paraEntidad($entidadId, $ctx))));
            rsort($habilitados, SORT_NUMERIC);
            $puede = PermisosVM::desdeCtx($ctx);
            // Un año explicitamente habilitado no necesita consultar todas las cargas
            // para calcular el año predeterminado. Conserva exactamente la regla anterior
            // cuando el año no se suministra o no esta habilitado.
            $vigentes = in_array($anio, $habilitados, true)
                ? [] : CargasVigentes::deEntidad($entidadId, $habilitados);
            $anio = CargasVigentes::anioPorDefecto($habilitados, $vigentes, $anio);
            $tab = in_array($tab, self::TABS, true) ? $tab : 'cargas';

            // La tabla de 12 meses y su modal solo se usan en Cargas.
            // Acumulada/Feriados leen sus propios datos: evitar consulta redundante.
            $cargas = $tab === 'cargas'
                ? Carga::where('anio', $anio)->orderBy('mes')->get()
                : collect();
            $porMes = $cargas->keyBy('mes');

            return new DataVM(
                anio: $anio,
                anios: $habilitados,
                tab: $tab,
                puede: $puede,
                meses: array_map(fn (int $mes) => ['mes' => $mes, 'carga' => isset($porMes[$mes]) ? $this->vm($porMes[$mes]) : null], range(1, 12)),
                ultima: $cargas->isEmpty() ? null : $this->vm($cargas->last()),
                mesesConCarga: $cargas->pluck('mes')->all(),
                acumulada: $tab === 'acumulada' ? $this->acumulada($habilitados, $consulta) : null,
                feriados: $tab === 'feriados' ? $this->feriados($anio, $puede) : [],
                resultado: $resultado,
            );
        });
    }

    private function vm(Carga $c): CargaVM
    {
        return new CargaVM($c->id, $c->anio, $c->mes, $c->fecha_corte, $c->total_registros, $c->archivo_nombre, $c->usuario_nombre ?? '-', $c->created_at, is_array($c->resumen) ? $c->resumen : []);
    }

    /**
     * Consolidado: una sola carga (la de mayor mes) por cada año habilitado.
     * La selección de años es opcional; sin selección se incluyen todos.
     * Los filtros se aplican sobre cada registro de las cargas seleccionadas.
     * @param list<int> $habilitados
     * @param array<string, mixed> $consulta
     */
    private function acumulada(array $habilitados, array $consulta): AcumuladaVM
    {
        $cargas = Carga::whereIn('anio', $habilitados)->orderBy('anio')->orderByDesc('mes')->get()
            ->unique('anio')->sortByDesc('anio')->values();
        $cortes = $cargas->map(fn (Carga $c) => $this->vm($c))->all();
        $permitidos = array_map('intval', $habilitados);
        $multi = static function (mixed $value, array $allowed): array {
            if (!is_array($value)) return [];
            return array_values(array_unique(array_filter(array_map('intval', $value),
                fn (int $v) => in_array($v, $allowed, true))));
        };
        $seleccion = $multi($consulta['anios'] ?? null, $permitidos);
        $inicio = $multi($consulta['mes_inicio'] ?? null, range(1, 12));
        $cese = $multi($consulta['mes_cese'] ?? null, range(1, 12));
        $presentacion = $multi($consulta['mes_presentacion'] ?? null, range(1, 12));
        $opsPermitidas = array_column(Oportunidad::cases(), 'value');
        $ops = is_array($consulta['ops'] ?? null)
            ? array_values(array_intersect($opsPermitidas, array_filter($consulta['ops'], 'is_string')))
            : [];
        // Estados reales de la declaración jurada importada; NO estados de la carga.
        $estadosPermitidos = ['PRESENTADO', 'PRESENTACION TARDIA', 'NO PRESENTADO'];
        $estados = is_array($consulta['estados'] ?? null)
            ? array_values(array_intersect($estadosPermitidos, array_filter($consulta['estados'], 'is_string')))
            : [];
        $q = is_string($consulta['q'] ?? null) ? trim($consulta['q']) : '';

        $vigentes = $cargas->filter(fn (Carga $c) => $seleccion === [] || in_array($c->anio, $seleccion, true));
        $ids = $vigentes->pluck('id')->all();
        // El total acumulado de cargas se conserva para las estadísticas originales.
        // G1 se calcula más abajo con el MISMO universo filtrado de la tabla.
        $totalAcumulado = $vigentes->sum('total_registros');

        $consultaBase = static function () use ($ids, $ops, $q, $inicio, $cese, $presentacion, $estados): Builder {
            $builder = Registro::whereIn('carga_id', $ids);
            if ($ops !== []) $builder->whereIn('oportunidad', $ops);
            if ($estados !== []) {
                // Acepta tildes y espacios exteriores en el texto original importado.
                $builder->whereIn(\DB::raw("TRANSLATE(UPPER(TRIM(estado_raw)), 'ÁÉÍÓÚÜ', 'AEIOUU')"), $estados);
            }
            if ($q !== '') {
                $patron = '%'.addcslashes($q, '\\%_').'%';
                $builder->where(fn (Builder $w) => $w->where('nombre', 'ILIKE', $patron)
                    ->orWhere('dni', 'ILIKE', $patron));
            }
            // Fechas NULL quedan excluidas solamente cuando hay un filtro de mes activo.
            if ($inicio !== []) $builder->whereRaw('EXTRACT(MONTH FROM fecha_inicio) IN ('.implode(',', $inicio).')');
            if ($cese !== []) $builder->whereRaw('EXTRACT(MONTH FROM fecha_cese) IN ('.implode(',', $cese).')');
            if ($presentacion !== []) $builder->whereRaw('EXTRACT(MONTH FROM fecha_presentacion) IN ('.implode(',', $presentacion).')');
            return $builder;
        };
        // El G1 anual usa exactamente los filtros de la tabla (sin paginación).
        // Agrupación por carga vigente para evitar inferir el año desde la fecha de presentación.
        $porCarga = $ids === [] ? collect() : $consultaBase()
            ->select('carga_id')
            ->selectRaw('COUNT(*) AS total_filtrado')
            ->groupBy('carga_id')
            ->pluck('total_filtrado', 'carga_id');
        $totalesAnuales = array_fill_keys(array_map('intval', $habilitados), 0);
        foreach ($vigentes as $carga) {
            $totalesAnuales[(int) $carga->anio] = (int) ($porCarga[$carga->id] ?? 0);
        }
        krsort($totalesAnuales, SORT_NUMERIC);
        $totalFiltrado = array_sum($totalesAnuales);
        $paginas = max(1, (int) ceil($totalFiltrado / AcumuladaVM::POR_PAGINA));
        $pagina = min($paginas, max(1, (int) ($consulta['pagina'] ?? 1)));
        $registros = $ids === [] ? collect() : $consultaBase()->orderByDesc('anio_presupuestal')
            ->orderBy('numeral')->orderBy('id')->forPage($pagina, AcumuladaVM::POR_PAGINA)->get();
        return new AcumuladaVM(
            corte: $cortes === [] ? null : end($cortes),
            cortes: $cortes,
            filas: $registros->map(fn (Registro $r) => $this->celdas($r))->all(),
            totalCorte: (int) $totalAcumulado,
            totalFiltrado: $totalFiltrado,
            q: $q,
            op: '', estado: '', pagina: $pagina, paginas: $paginas,
            anios: $habilitados, aniosSeleccionados: $seleccion,
            mesInicio: $inicio, mesCese: $cese, mesPresentacion: $presentacion, oportunidades: $ops, estadosSeleccionados: $estados,
            totalesAnuales: $totalesAnuales, totalAcumulado: (int) $totalAcumulado,
        );
    }

    /**
     * Las 16 celdas en el orden del Excel: nombres con NombrePropio, DNI como texto, fechas dd/mm/aaaa y vacíos "-".
     *
     * @return list<string>
     */
    private function celdas(Registro $r): array
    {
        $texto = fn (?string $v) => $v === null || $v === '' ? '-' : $v;

        return [
            (string) $r->numeral,
            $r->tipo_doc,
            $r->dni,
            NombrePropio::formatear($r->nombre),
            $texto($r->cargo),
            $texto($r->tipo_firma),
            $r->oportunidad_raw,
            (string) $r->anio_presupuestal,
            FechaEs::corta($r->fecha_inicio),
            FechaEs::corta($r->fecha_cese),
            FechaEs::corta($r->fecha_presentacion),
            FechaEs::corta($r->fecha_observacion),
            $r->estado_raw,
            $texto($r->rol),
            $texto($r->dias_presentacion),
            $texto($r->tipo_cese),
        ];
    }

    /** @return list<FeriadoVM> los globales y los de la entidad del año, por fecha */
    private function feriados(int $anio, PermisosVM $puede): array
    {
        return Feriado::whereYear('fecha', $anio)->orderBy('fecha')->orderBy('entidad_id')->get()
            ->map(fn (Feriado $f) => new FeriadoVM(
                $f->id, $f->fecha, $f->tipo, $f->motivo, $f->esGlobal(),
                $f->esGlobal() ? $puede->feriadosGlobales : $puede->operar,
            ))->all();
    }
}
