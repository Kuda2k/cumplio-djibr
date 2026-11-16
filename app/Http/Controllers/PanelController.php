<?php

namespace App\Http\Controllers;

use App\Dji\Core\CurrentEntidad;
use App\Dji\Panel\PanelService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function index(Request $request, PanelService $servicio): View
    {
        $entidadId = CurrentEntidad::id();

        [$anio, $mes] = $servicio->seleccion(
            $entidadId,
            filter_var($request->query('anio'), FILTER_VALIDATE_INT) ?: null,
            filter_var($request->query('mes'), FILTER_VALIDATE_INT) ?: null,
        );

        return view('panel.index', ['panel' => $servicio->build($entidadId, $anio, $mes)]);
    }
}
