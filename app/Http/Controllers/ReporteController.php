<?php

namespace App\Http\Controllers;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Panel\PanelService;
use App\Djibr\Reportes\GotenbergPdf;
use App\Djibr\Reportes\ReporteHtml;
use App\Djibr\Reportes\ReporteNoDisponibleException;
use App\Djibr\Reportes\ReporteService;
use App\Djibr\Reportes\ReporteSinCargaException;
use App\Djibr\Reportes\ReporteTipo;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Los reportes HTML y PDF comparten permisos, datos y plantilla; no se persisten. */
class ReporteController extends Controller
{
    public function preview(
        Request $request,
        int $anio,
        string $tipo,
        ReporteService $reportes,
        ReporteHtml $html,
        AniosHabilitadosResolver $anios,
        PanelService $panel,
    ): Response {
        // Vista previa Monitoreo y Correctivo en sus tres oportunidades; cálculos separados.
        // resolver() comprueba la entidad, los períodos autorizados y la carga vigente.
        abort_unless(in_array($tipo, [
            ReporteTipo::INICIO_MONITOREO->value,
            ReporteTipo::PERIODICA_MONITOREO->value,
            ReporteTipo::CESE_MONITOREO->value,
            ReporteTipo::INICIO_CORRECTIVO->value,
            ReporteTipo::PERIODICA_CORRECTIVO->value,
            ReporteTipo::CESE_CORRECTIVO->value,
            ReporteTipo::INICIO_ISCI->value,
            ReporteTipo::PERIODICA_PREVENTIVO->value,
            ReporteTipo::INICIO_PREVENTIVO->value,
            ReporteTipo::CESE_PREVENTIVO->value,
            ReporteTipo::PERIODICA_SEGUIMIENTO->value,
            ReporteTipo::CESE_SEGUIMIENTO->value,
        ], true), 404);

        [$entidadId, $reporte, $mes, $datos] = $this->resolver($request, $anio, $tipo, $reportes, $anios, $panel);
        $documentos = $html->armar($datos);

        $urlPdf = route('reportes.show', ['anio' => $anio, 'tipo' => $tipo]);
        if ($reporte->clase() === 'preventivo') {
            $filtros = array_filter([
                'mes_cumple' => $datos['mesCumple'] ?? null,
                'mes_presenta' => $datos['mesPresenta'] ?? null,
                'estado_djibr' => ($datos['estadoFiltro'] ?? []) === [] ? null : $datos['estadoFiltro'],
                'sin_dni' => ($datos['sinDni'] ?? false) ? 1 : null,
            ], fn ($v) => $v !== null);
            $urlPdf .= $filtros === [] ? '' : '?'.http_build_query($filtros);
        }
        $urlVolver = route('panel');

        // El HTML se obtiene de la misma plantilla que utiliza Gotenberg.
        // La barra de acciones se añade solo a la vista web: nunca al PDF.
        $acciones = '<nav class="djibr-previa-acciones" aria-label="Acciones del reporte">'
            . '<span>DJIBR · '.e(match ($reporte->oportunidad()) {
                \App\Djibr\Calc\Oportunidad::INICIO => 'Inicio',
                \App\Djibr\Calc\Oportunidad::PERIODICA => 'Periódica',
                \App\Djibr\Calc\Oportunidad::CESE => 'Cese',
            }).' · '.e(ucfirst($reporte->clase())).' · '.e((string) $anio).'</span>'
            . '<div><a href="'.e($urlVolver).'">Volver al menú</a>'
            . '<a class="djibr-previa-generar" href="'.e($urlPdf).'" target="_blank" rel="noopener noreferrer">Generar / abrir PDF</a></div>'
            . '</nav>';
        $estilos = '<style>'
            . 'body.pdf{max-width:210mm;margin:0 auto;padding:18px 22px;background:#fff}'
            . 'html{background:#e9eff4}'
            . '.djibr-previa-acciones{font-family:Arial,sans-serif;display:flex;align-items:center;justify-content:space-between;'
            . 'gap:16px;padding:12px 16px;margin:0 0 20px;border:1px solid #bed6e5;border-radius:12px;'
            . 'background:#f6fbff;color:#12435d;font-size:13px}'
            . '.djibr-previa-acciones div{display:flex;gap:10px;align-items:center;flex-wrap:wrap}'
            . '.djibr-previa-acciones a{display:inline-block;padding:8px 12px;border:1px solid #a5c8da;'
            . 'border-radius:8px;color:#075985;text-decoration:none}'
            . '.djibr-previa-acciones .djibr-previa-generar{background:#075985;color:#fff;border-color:#075985}'
            . '[data-djibr-paginas] tr[hidden]{display:none!important}'
            . '.djibr-paginador{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;'
            . 'margin:12px 0 20px;padding:11px 13px;background:#f6faff;border:1px solid #d5e4ef;'
            . 'border-radius:9px;color:#23465c;font:12px Arial,sans-serif}'
            . '.djibr-paginador__controles{display:flex;align-items:center;gap:5px;flex-wrap:wrap}'
            . '.djibr-paginador button{min-width:30px;min-height:29px;padding:5px 9px;border:1px solid #c9dbea;'
            . 'border-radius:6px;background:#fff;color:#13547a;cursor:pointer;font:inherit}'
            . '.djibr-paginador button[aria-current=page]{background:#087ab4;color:#fff;border-color:#087ab4;font-weight:700}'
            . '.djibr-paginador button:disabled{opacity:.45;cursor:not-allowed}'
            . '.djibr-paginador button:focus-visible{outline:2px solid #087ab4;outline-offset:2px}'
            . '.djibr-paginador__puntos{padding:0 3px}'
            . '.djibr-paginador__selector{display:inline-flex;align-items:center;gap:7px;font:inherit}'
            . '.djibr-paginador__selector select{border:1px solid #c9dbea;border-radius:6px;padding:5px 10px;background:#fff;color:#13547a;font:inherit}'
            . '@media print{.djibr-paginador{display:none!important}[data-djibr-paginas] tr[hidden]{display:table-row!important}}'
            . '@media(max-width:720px){body.pdf{padding:12px}.djibr-previa-acciones{flex-direction:column;align-items:stretch}}'
            . '@media print{html{background:#fff}body.pdf{padding:0}.djibr-previa-acciones{display:none}}'
            . '</style>';
        // En el iframe, la barra de acciones pertenece al panel DJIBR.
        // Al abrir /vista directamente, la barra propia debe permanecer visible
        // para no perder los controles Volver y Generar PDF.
        $enPanel = $request->query('panel') === '1';
        $estilos .= '<style>body.pdf>.pdf-cab{display:none!important}'
            .($enPanel ? '.djibr-previa-acciones{display:none!important}' : '')
            .'</style>';
        // F17: paginacion solo en vista HTML; el documento enviado a Gotenberg queda completo.
        // Recurso JavaScript del mismo origen, compatible con CSP sin unsafe-inline para scripts.
        $paginador = '<script defer src="'.e(asset('djibr/reportes/paginador-html.js')).'?v=2.0.1"></script>';
        $vista = str_replace('</head>', $estilos.$paginador.'</head>', $documentos['html']);
        $vista = str_replace('<body class="pdf">', '<body class="pdf">'.$acciones, $vista);

        // Usar la misma lista de ancestros autorizados que las demás vistas DJIBR.
        // El portal CORE está autorizado por DJIBR_FRAME_ANCESTORS, sin comodines.
        $frameAncestors = \App\Http\Middleware\SecurityHeaders::ancestros(
            (string) config('djibr.frame_ancestors')
        );

        $formAction = $reporte->clase() === 'preventivo' ? "'self'" : "'none'";
        return response($vista, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Cache-Control' => 'private, no-store, max-age=0',
            'Content-Security-Policy' => "default-src 'none'; img-src data:; style-src 'unsafe-inline'; script-src 'self'; font-src data:; form-action {$formAction}; base-uri 'none'; frame-ancestors {$frameAncestors}",
        ]);
    }

    public function show(
        Request $request,
        int $anio,
        string $tipo,
        ReporteService $reportes,
        ReporteHtml $html,
        GotenbergPdf $gotenberg,
        AniosHabilitadosResolver $anios,
        PanelService $panel,
        AuditoriaService $auditoria,
    ): Response {
        [$entidadId, $reporte, $mes, $datos] = $this->resolver($request, $anio, $tipo, $reportes, $anios, $panel);
        $documentos = $html->armar($datos);

        // Mantener intacta la salida HTML local de depuración existente.
        if ($request->boolean('html') && app()->environment('local')) {
            return response($documentos['html'], 200, ['Content-Type' => 'text/html; charset=utf-8', 'Cache-Control' => 'no-store']);
        }

        try {
            $pdf = $gotenberg->render($documentos['html'], $documentos['footer']);
        } catch (ReporteNoDisponibleException $e) {
            return response()->view('errors.503', ['mensaje' => $e->getMessage()], 503);
        }

        $auditoria->registrar('REPORTE_PDF', $entidadId, ContextoSesion::contexto()?->usuarioId, array_filter([
            'tipo' => $reporte->value,
            'anio' => $anio,
            'mes_cumple' => $reporte->clase() === 'preventivo' ? ($datos['mesCumple'] ?? null) : null,
            'mes_presenta' => $reporte->clase() === 'preventivo' ? ($datos['mesPresenta'] ?? null) : null,
            'estado_djibr' => $reporte->clase() === 'preventivo' && ($datos['estadoFiltro'] ?? []) !== [] ? implode(',', $datos['estadoFiltro']) : null,
            'sin_dni' => $reporte->clase() === 'preventivo' ? (bool) ($datos['sinDni'] ?? false) : null,
            'registros' => isset($datos['filas']) ? count($datos['filas']) : null,
        ], fn ($v) => $v !== null));

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="DJIBR_'.$anio.'_'.$reporte->value.'_'.now()->format('Ymd').'.pdf"',
            'Cache-Control' => 'no-store',
        ]);
    }

    /** Reglas compartidas de acceso y consulta entre la previa y el PDF. */
    private function resolver(
        Request $request,
        int $anio,
        string $tipo,
        ReporteService $reportes,
        AniosHabilitadosResolver $anios,
        PanelService $panel,
    ): array {
        $entidadId = CurrentEntidad::id();
        $reporte = ReporteTipo::tryFrom($tipo);
        abort_if($reporte === null || ! in_array($anio, $anios->paraEntidadDeSesion($entidadId), true), 404);

        $mes = $this->mes($request, $panel, $entidadId, $anio);
        try {
            $mesCumple = $reporte->clase() === 'preventivo'
                ? $this->mesFiltro($request, 'mes_cumple') : null;
            $mesPresenta = $reporte->clase() === 'preventivo'
                ? $this->mesFiltro($request, 'mes_presenta') : null;
            $estadoFiltro = $reporte->clase() === 'preventivo'
                ? $this->estadoFiltro($request) : [];
            $sinDni = false;
            if ($reporte->clase() === 'preventivo') {
                $modo = $request->query('sin_dni');
                abort_unless($modo === null || $modo === '0' || $modo === '1', 422);
                $sinDni = $modo === '1';
            }
            $datos = $reportes->datos($reporte, $entidadId, $anio, $mes, $mesCumple, $mesPresenta, $estadoFiltro, $sinDni);
        } catch (ReporteSinCargaException) {
            abort(404);
        }

        return [$entidadId, $reporte, $mes, $datos];
    }

    /** Estados DJIBR: seleccion multiple validada y con orden estable. */
    private function estadoFiltro(Request $request): array
    {
        $valores = $request->query('estado_djibr', []);
        if ($valores === '' || $valores === null) {
            $valores = [];
        }
        abort_unless(is_array($valores) && count($valores) <= 4, 422);
        $permitidos = ['DENTRO_DEL_PLAZO', 'PRESENTADO', 'PRESENTACION_TARDIA', 'NO_PRESENTADO'];
        foreach ($valores as $valor) {
            abort_unless(is_string($valor) && in_array($valor, $permitidos, true), 422);
        }
        $valores = array_values(array_unique($valores));
        $alternar = $request->query('alternar_estado');
        if ($alternar !== null) {
            abort_unless(is_string($alternar) && in_array($alternar, $permitidos, true), 422);
            if (in_array($alternar, $valores, true)) {
                $valores = array_values(array_diff($valores, [$alternar]));
            } else {
                $valores[] = $alternar;
            }
        }
        return array_values(array_filter($permitidos, fn ($estado) => in_array($estado, $valores, true)));
    }

    /** ?mes= solo lo usa Preventivo; conserva la selección existente del Panel. */
    private function mes(Request $request, PanelService $panel, int $entidadId, int $anio): int
    {
        $mes = filter_var($request->query('mes'), FILTER_VALIDATE_INT);

        return $mes !== false && $mes >= 1 && $mes <= 12 ? $mes : $panel->seleccion($entidadId, $anio)[1];
    }
    /** Mes de filtro; ausente o vacio = todos. */
    private function mesFiltro(Request $request, string $campo): ?int
    {
        $valor = $request->query($campo);
        if ($valor === null || $valor === '') {
            return null;
        }
        $mes = filter_var($valor, FILTER_VALIDATE_INT);
        abort_if($mes === false || $mes < 1 || $mes > 12, 422);
        return (int) $mes;
    }

}
