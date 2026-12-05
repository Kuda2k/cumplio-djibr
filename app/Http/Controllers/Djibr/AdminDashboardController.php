<?php

namespace App\Http\Controllers\Djibr;

use App\Http\Controllers\Controller;
use App\Models\Djibr\Catalogo;
use App\Services\Djibr\DashboardDataService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Admin: lectura del dashboard heredado; no crea, asigna ni publica modelos. */
final class AdminDashboardController extends Controller
{
    public function __invoke(DashboardDataService $dashboardDataService): View
    {
        $catalogos = Schema::hasTable('djibr_catalogos')
            ? Catalogo::query()->withCount('opciones')->orderBy('orden')->orderBy('codigo')->get()
            : collect();

        return view('djibr.dashboard', [
            'systemName' => 'Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemDisplayName' => 'Gestión Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemHeroTitle' => 'Gestión de Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemDashboardTitle' => 'DJIBR',
            'systemSubtitle' => 'Gestión, seguimiento y monitoreo',
            'systemVersion' => config('djibr.version'),
            'systemCode' => 'DJIBR',
            'coreUrl' => config('djibr.core.portal_url'),
            'inicioDashboardData' => $dashboardDataService->data(),
            'catalogos' => $catalogos,
        ]);
    }
}
