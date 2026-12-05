<?php

namespace App\Http\Controllers;

use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Data\DataService;
use App\Djibr\Data\ResultadoCargaVM;
use App\Djibr\Data\SujetosHabilitadosKpi;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DataController extends Controller
{
    public function __construct(
        private readonly DataService $servicio,
        private readonly SujetosHabilitadosKpi $sujetosHabilitadosKpi,
    ) {}

    public function index(Request $request): View
    {
        return $this->vista($request, ResultadoCargaVM::desdeArray(session('carga_resultado')));
    }

    /** Pinta la pestaña Cargas con el resultado de una carga que no se pudo guardar (p. ej. el 409). */
    public function conResultado(Request $request, ResultadoCargaVM $resultado, int $estado): Response
    {
        return response($this->vista($request, $resultado), $estado);
    }

    private function vista(Request $request, ?ResultadoCargaVM $resultado): View
    {
        $data = $this->servicio->build(
            CurrentEntidad::id(),
            filter_var($request->input('anio'), FILTER_VALIDATE_INT) ?: null,
            (string) $request->input('tab', 'cargas'),
            $request->only(['q', 'anios', 'mes_inicio', 'mes_cese', 'mes_presentacion', 'ops', 'estados', 'pagina', 'orden']),
            $resultado,
        );

        abort_unless($data->puede->consultar, 403);

        return view('data.index', [
            'data' => $data,
            'sujetosHabilitados' => $data->tab === 'acumulada'
                ? $this->contarHabilitadosSinRomperPantalla()
                : null,
        ]);
    }
    /** No convertir una caída del KPI en una caída de Data acumulada. */
    private function contarHabilitadosSinRomperPantalla(): ?int
    {
        try {
            return $this->sujetosHabilitadosKpi->contar(CurrentEntidad::id());
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('F43 KPI sujetos habilitados no disponible', [
                'exception' => get_class($e),
            ]);
            return null;
        }
    }
}
