<?php

namespace App\Http\Controllers\Dji;

use App\Http\Controllers\Controller;
use App\Models\Dji\Catalogo;
use App\Services\Dji\DashboardDataService;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/** Admin: lectura del dashboard heredado; no crea, asigna ni publica modelos. */
final class AdminDashboardController extends Controller
{
    public function __invoke(DashboardDataService $dashboardDataService): View
    {
        $catalogos = Schema::hasTable('dji_catalogos')
            ? Catalogo::query()->withCount('opciones')->orderBy('orden')->orderBy('codigo')->get()
            : collect();

        return view('dji.dashboard', [
            'systemName' => 'Declaraciones Juradas de Intereses',
            'systemDisplayName' => 'Gestión Declaraciones Juradas de Intereses',
            'systemHeroTitle' => 'Gestión de Declaraciones Juradas de Intereses',
            'systemDashboardTitle' => 'DJI',
            'systemSubtitle' => 'Gestión, seguimiento y monitoreo',
            'systemVersion' => config('dji.version'),
            'systemCode' => 'DJI',
            'coreUrl' => config('dji.core.portal_url'),
            'inicioDashboardData' => $dashboardDataService->data(),
            'catalogos' => $catalogos,
        ]);
    }
}
