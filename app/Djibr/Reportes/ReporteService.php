<?php

namespace App\Djibr\Reportes;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Calc\ConteosCarga;
use App\Djibr\Calc\CorrectivoQuery;
use App\Djibr\Calc\IndicadorCalculator;
use App\Djibr\Calc\ProgramacionMensualQuery;
use App\Djibr\Calc\IsciQuery;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Calc\PreventivoQuery;
use App\Djibr\Calc\PreventivoOportunidadQuery;
use App\Djibr\Calc\SeguimientoQuery;
use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Panel\EstadoResumenVM;
use App\Djibr\Panel\PanelService;
use App\Djibr\Support\FechaEs;
use App\Djibr\Support\NombrePropio;
use App\Djibr\Support\Numero;
use Illuminate\Support\Collection;

/**
 * Datos de los 8 reportes PDF (PLAN §9.5). NO calcula nada por su cuenta: usa los mismos servicios que el Panel
 * (CorrectivoQuery, PreventivoQuery, IsciQuery, IndicadorCalculator), así el PDF y el Panel nunca discrepan.
 */
final class ReporteService
{
    /** Etiquetas de la leyenda del Anexo B.1, en el orden de los cuadros. */
    private const ESTADOS = [
        'PRESENTADO' => 'PRESENTADO',
        'PRESENTACION_TARDIA' => 'PRESENTACIÓN TARDIA',
        'OBSERVADO' => 'OBSERVADO',
        'ENVIADO_POR_PRESENTAR' => 'ENVIADO POR PRESENTAR CGR',
        'NO_PRESENTADO' => 'NO PRESENTADO',
        'PENDIENTE' => 'PENDIENTE',
    ];

    public function __construct(
        private readonly AniosHabilitadosResolver $anios,
        private readonly IndicadorCalculator $indicador,
        private readonly CorrectivoQuery $correctivo,
        private readonly PreventivoQuery $preventivo,
        private readonly PreventivoOportunidadQuery $preventivoOportunidad,
        private readonly SeguimientoQuery $seguimiento,
        private readonly IsciQuery $isci,
        private readonly OrganoCargoResolver $organo,
        private readonly PanelService $panel,
        private readonly LogoReporte $logo,
        private readonly ProgramacionMensualQuery $mensual,
    ) {}

    /**
     * @return array<string, mixed> todo lo que necesita la vista del reporte
     *
     * @throws ReporteSinCargaException el año no tiene carga
     */
    public function datos(ReporteTipo $tipo, int $entidadId, int $anio, int $mes, ?int $mesCumple = null, ?int $mesPresenta = null, array $estadoFiltro = [], bool $sinDni = false): array
    {
        return CurrentEntidad::usar($entidadId, function () use ($tipo, $entidadId, $anio, $mes, $mesCumple, $mesPresenta, $estadoFiltro, $sinDni) {
            $carga = CargasVigentes::deEntidad($entidadId, $this->anios->paraEntidadDeSesion($entidadId))[$anio] ?? null;

            if ($carga === null) {
                throw new ReporteSinCargaException($anio);
            }

            $entidad = $this->panel->entidad($entidadId);
            $base = [
                'tipo' => $tipo,
                'titulo' => $tipo->clase() === 'preventivo'
                    ? str_replace(['—', '–'], '-', $tipo->titulo($anio))
                    : $tipo->titulo($anio),
                'subtitulo' => $tipo->subtitulo(),
                'anio' => $anio,
                'entidad' => $entidad->nombre,
                'logo' => $this->logo->dataUri($entidad, $entidadId),
                'corte' => FechaEs::cortaConHora($carga->fecha_corte),
                'generado' => FechaEs::cortaConHora(now()),
                'usuario' => ContextoSesion::ctx()['usuario_nombre'] ?? 'Usuario',
                'mes' => $mes,
                'sinDni' => $tipo->clase() === 'preventivo' && $sinDni,
                'op' => $tipo->oportunidad(),
            ];

            return $base + match ($tipo->clase()) {
                'monitoreo' => $this->monitoreo($tipo, $entidadId, $anio, $carga),
                'correctivo' => $this->correctivo($tipo, $entidadId, $anio),
                'preventivo' => $tipo === ReporteTipo::PERIODICA_PREVENTIVO
                    ? $this->preventivo($entidadId, $anio, $mesCumple, $mesPresenta, $estadoFiltro, $sinDni)
                    : $this->preventivoOportunidad($tipo, $entidadId, $anio, $mesCumple, $mesPresenta, $estadoFiltro, $sinDni),
                'seguimiento' => $this->seguimiento($tipo, $entidadId, $anio),
                'isci' => $this->isci($entidadId, $anio),
            };
        });
    }

    /** @return array<string, mixed> */
    private function monitoreo(ReporteTipo $tipo, int $entidadId, int $anio, $carga): array
    {
        $op = $tipo->oportunidad();
        $conteos = ConteosCarga::porOportunidadEstado($carga)[$op->value] ?? [];
        $indicador = $this->indicador->desdeConteos($conteos);
        $n = fn (string $estado) => $conteos[$estado] ?? 0;

        $filas = function (array $estados, bool $siempre) use ($n) {
            $filas = [];
            foreach ($estados as $codigo) {
                if ($siempre || $n($codigo) > 0 || in_array($codigo, ['PRESENTADO', 'PRESENTACION_TARDIA', 'NO_PRESENTADO'], true)) {
                    $filas[] = ['estado' => self::ESTADOS[$codigo], 'n' => $n($codigo)];
                }
            }

            return $filas;
        };

        $universo = array_sum($conteos);
        $cuadros = match ($op) {
            Oportunidad::INICIO => ['Universo – Obligados Registrados para DJIBR '.$anio, 'Presentación DJIBR – Dentro del Plazo', 'Presentación DJIBR – No Presentaron'],
            Oportunidad::PERIODICA => ['Universo – Obligados Registrados para DJIBR '.$anio, 'Presentación DJIBR Periódica – Dentro del Plazo', 'Presentación DJIBR Periódica – No presentaron'],
            Oportunidad::CESE => ['Universo DJIBR Cese – Sujetos Obligados Registrados', 'Presentación DJIBR Cese – Dentro del Plazo', 'Presentación DJIBR Cese – No Presentaron'],
        };

        return [
            'cuadros' => [
                ['titulo' => $cuadros[0], 'filas' => $filas(['PRESENTADO', 'PRESENTACION_TARDIA', 'OBSERVADO', 'ENVIADO_POR_PRESENTAR', 'NO_PRESENTADO', 'PENDIENTE'], false), 'total' => $universo],
                ['titulo' => $cuadros[1], 'filas' => $filas(['PRESENTADO', 'ENVIADO_POR_PRESENTAR'], true), 'total' => $indicador->dentro],
                ['titulo' => $cuadros[2], 'filas' => $filas(['PRESENTACION_TARDIA', 'NO_PRESENTADO', 'PENDIENTE'], false), 'total' => $indicador->fuera],
            ],
            'presentacion' => [
                ['etiqueta' => 'Dentro del plazo', 'n' => $indicador->dentro, 'pct' => $indicador->pct === null ? '—' : Numero::decimal($indicador->pct, 2)],
                ['etiqueta' => 'Fuera del plazo', 'n' => $indicador->fuera, 'pct' => $indicador->pct === null ? '—' : Numero::decimal(100 - $indicador->pct, 2)],
                ['etiqueta' => 'Total', 'n' => $indicador->dentro + $indicador->fuera, 'pct' => $indicador->pct === null ? '—' : '100'],
            ],
            'indicador' => $indicador,
            'resumen' => new EstadoResumenVM($conteos),
            'mensual' => $this->mensual->serie($carga->id, $anio, $op),
            'isci' => $tipo === ReporteTipo::INICIO_MONITOREO ? [
                'registros' => $this->isci->cantidad($entidadId, $anio),
                'resultado' => IsciQuery::evaluacion($indicador->pct),
                'pct' => $indicador->pct === null ? '—' : Numero::decimal($indicador->pct, 2).' %',
            ] : null,
        ];
    }

    /** @return array<string, mixed> */
    private function correctivo(ReporteTipo $tipo, int $entidadId, int $anio): array
    {
        $op = $tipo->oportunidad();
        $filas = $this->correctivo->filas($entidadId, $anio, $op);

        // Periódica: por plazo y nombre. Inicio y Cese ya vienen por fecha de inicio y nombre.
        if ($op === Oportunidad::PERIODICA) {
            $filas = $filas->sort(fn ($a, $b) => [$a['dias']->plazo?->toDateString() ?? '9999', $a['registro']->nombre] <=> [$b['dias']->plazo?->toDateString() ?? '9999', $b['registro']->nombre])->values();
        }

        $texto = match ($op) {
            Oportunidad::INICIO => 'Sujetos Obligados que no presentaron su DJIBR Inicio',
            Oportunidad::PERIODICA => 'Sujetos Obligados que no presentaron su DJIBR Periódica',
            Oportunidad::CESE => 'Sujetos Obligados que no presentaron su DJIBR Cese',
        };

        $columnas = [
            ['clave' => 'id', 'titulo' => 'ID'],
            ['clave' => 'nombre', 'titulo' => 'Nombres y Apellidos (Sujetos Obligados)'],
            ['clave' => 'dni', 'titulo' => 'DNI'],
            ['clave' => 'organo', 'titulo' => 'Órgano o Unidad Orgánica (Cargo)'],
            ['clave' => 'inicio', 'titulo' => 'Inicio en el Cargo'],
        ];

        // REGLA ÚNICA CORRECTIVO CESE F15:
        // Conservar la fecha de inicio como dato informativo y AÑADIR fecha de cese.
        // Debió, días hábiles restantes y días hábiles de retraso proceden de
        // PlazoCalculator, cuyo punto de partida para CESE es fecha_cese.
        // Día hábil 15 = 0 restantes; desde el hábil 16, restantes '-' y retraso -1.
        // No se modifica ni se usa la fecha de corte del Excel para calcular.
        if ($op === Oportunidad::CESE) {
            $columnas[] = ['clave' => 'cese', 'titulo' => 'Fecha de Cese'];
        }
        $columnas[] = ['clave' => 'debio', 'titulo' => $op === Oportunidad::PERIODICA ? 'Debió Presentar DJIBR' : 'Debió Presentación DJIBR'];
        $columnas[] = ['clave' => 'restantes', 'titulo' => 'Días hábiles restantes Presentación DJIBR'];
        $columnas[] = ['clave' => 'retraso', 'titulo' => 'Días hábiles retraso Presentación DJIBR'];

        return [
            'linea' => ": : {$texto}: ".$filas->count(),
            'columnas' => $columnas,
            'filas' => $filas->values()->map(fn (array $f, int $i) => [
                'id' => (string) ($i + 1),
                'nombre' => NombrePropio::formatear($f['registro']->nombre),
                'dni' => $f['registro']->dni,
                'organo' => $this->organo->resolver($f['registro']->cargo, $f['registro']->dni, $entidadId),
                'inicio' => FechaEs::corta($f['registro']->fecha_inicio),
                'cese' => FechaEs::corta($f['registro']->fecha_cese),
                'debio' => FechaEs::corta($f['dias']->plazo),
                'restantes' => $f['dias']->restantes === null ? '-' : (string) $f['dias']->restantes,
                'retraso' => $f['dias']->retraso === null ? '-' : (string) $f['dias']->retraso,
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function preventivo(int $entidadId, int $anio, ?int $mesCumple, ?int $mesPresenta = null, array $estadoFiltro = [], bool $sinDni = false): array
    {
        $personas = $this->preventivo->personas($entidadId, $anio, $mesCumple, $mesPresenta);
        if ($estadoFiltro !== []) {
            $personas = $personas->filter(fn ($p) => in_array($p->estado, $estadoFiltro, true))->values();
        }
        $etiquetasEstado = [
            'DENTRO_DEL_PLAZO' => 'Dentro del plazo',
            'PRESENTADO' => 'Presentado',
            'PRESENTACION_TARDIA' => 'Presentación tardía',
            'NO_PRESENTADO' => 'No presentado',
        ];
        return [
            'mesCumple' => $mesCumple,
            'mesPresenta' => $mesPresenta,
            'estadoFiltro' => $estadoFiltro,
            'linea' => 'Sujetos Obligados que deben presentar su DJIBR Periódica: '.$personas->count(),
            'columnas' => [
                ['clave' => 'id', 'titulo' => 'ID'],
                ['clave' => 'nombre', 'titulo' => 'Nombres y Apellidos'],
                ...($sinDni ? [] : [['clave' => 'dni', 'titulo' => 'DNI']]),
                ['clave' => 'organo', 'titulo' => 'Órgano o Unidad Orgánica (Cargo)'],
                ['clave' => 'inicio', 'titulo' => 'Inicio en el Cargo'],
                ['clave' => 'cumple', 'titulo' => 'Cumple año'],
                ['clave' => 'plazo', 'titulo' => 'Plazo Máximo (15 días hábiles)'],
                ['clave' => 'estado', 'titulo' => 'Estado DJIBR'],
            ],
            'filas' => $personas->values()->map(fn ($p, int $i) => [
                'id' => (string) ($i + 1),
                'nombre' => NombrePropio::formatear($p->nombre),
                ...($sinDni ? [] : ['dni' => $p->dni]),
                'organo' => $this->organo->resolver($p->cargo, $p->dni, $entidadId),
                'inicio' => FechaEs::corta($p->fechaInicio),
                'cumple' => FechaEs::corta($p->cumple),
                'plazo' => FechaEs::corta($p->plazoMaximo),
                'estado' => $etiquetasEstado[$p->estado],
                'estado_codigo' => $p->estado,
            ])->all(),
        ];
    }

    /** Preventivo Inicio/Cese: calendario habil y fecha institucional actual. */
    private function preventivoOportunidad(ReporteTipo $tipo, int $entidadId, int $anio, ?int $mesBase, ?int $mesPlazo, array $estadoFiltro, bool $sinDni): array
    {
        $op = $tipo->oportunidad();
        $filas = $this->preventivoOportunidad->filas($entidadId, $anio, $op);
        // Mismo mecanismo de filtros de Periódica, aplicado a las fechas reales de Inicio/Cese.
        if ($mesBase !== null) {
            $filas = $filas->filter(fn (array $f) => $f['base']->month === $mesBase);
        }
        if ($mesPlazo !== null) {
            $filas = $filas->filter(fn (array $f) => $f['plazo']->month === $mesPlazo);
        }
        if ($estadoFiltro !== []) {
            $filas = $filas->filter(fn (array $f) => in_array($f['estado'], $estadoFiltro, true));
        }
        $filas = $filas->values();
        $estados = ['DENTRO_DEL_PLAZO' => 'Dentro del plazo', 'PRESENTADO' => 'Presentado',
            'PRESENTACION_TARDIA' => 'Presentación tardía', 'NO_PRESENTADO' => 'No presentado'];
        return [
            'mesCumple' => $mesBase,
            'mesPresenta' => $mesPlazo,
            'estadoFiltro' => $estadoFiltro,
            'linea' => 'Sujetos obligados DJIBR '. $op->rotulo() .': '.$filas->count(),
            'filas' => $filas->values()->map(fn (array $f, int $i) => [
                'id' => (string) ($i + 1),
                'nombre' => NombrePropio::formatear($f['registro']->nombre),
                'dni' => $sinDni ? null : $f['registro']->dni,
                'organo' => $this->organo->resolver($f['registro']->cargo, $f['registro']->dni, $entidadId),
                'inicio' => FechaEs::corta($f['registro']->fecha_inicio),
                'cese' => FechaEs::corta($f['registro']->fecha_cese),
                'base' => FechaEs::corta($f['base']),
                'plazo' => FechaEs::corta($f['plazo']),
                'estado' => $estados[$f['estado']] ?? $f['estado'],
                'estado_codigo' => $f['estado'],
            ])->all(),
        ];
    }

    /** Seguimiento Periódica/Cese con el mismo formato listado que Inicio ISCI. */
    private function seguimiento(ReporteTipo $tipo, int $entidadId, int $anio): array
    {
        $op = $tipo->oportunidad();
        $registros = $this->seguimiento->registros($entidadId, $anio, $op);
        return [
            'linea' => 'Sujetos obligados con DJIBR '. $op->rotulo() .' registrada en '.$anio.': '.$registros->count(),
            'filas' => $registros->values()->map(fn ($r, int $i) => [
                'id' => (string) ($i + 1),
                'nombre' => NombrePropio::formatear($r->nombre),
                'dni' => $r->dni,
                'organo' => $this->organo->resolver($r->cargo, $r->dni, $entidadId),
                'inicio' => FechaEs::corta($r->fecha_inicio),
                'cese' => FechaEs::corta($r->fecha_cese),
                'estado' => $r->estado->rotulo(),
            ])->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function isci(int $entidadId, int $anio): array
    {
        // F23: ISCI es un reporte de REGISTRO, no el subconjunto correctivo.
        // IsciQuery aplica la oportunidad INICIO y el año de fecha_inicio
        // sobre las cargas vigentes de la entidad; no usa fecha_corte como fecha del sujeto.
        $registros = $this->isci->registros($entidadId, $anio);

        return [
            'linea' => 'Sujetos Obligados con DJIBR de Inicio registrada en '.$anio.': '.$registros->count(),
            'columnas' => [
                ['clave' => 'id', 'titulo' => 'ID'],
                ['clave' => 'nombre', 'titulo' => 'Nombres y Apellidos'],
                ['clave' => 'dni', 'titulo' => 'DNI'],
                ['clave' => 'organo', 'titulo' => 'Órgano o Unidad Orgánica (Cargo)'],
                ['clave' => 'inicio', 'titulo' => 'Fecha Inicio en el Cargo'],
            ],
            'filas' => $registros->values()->map(fn ($r, int $i) => [
                'id' => (string) ($i + 1),
                'nombre' => NombrePropio::formatear($r->nombre),
                'dni' => $r->dni,
                'organo' => $this->organo->resolver($r->cargo, $r->dni, $entidadId),
                'inicio' => FechaEs::corta($r->fecha_inicio),
            ])->all(),
        ];
    }
}
