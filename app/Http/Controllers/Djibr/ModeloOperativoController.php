<?php

namespace App\Http\Controllers\Djibr;

use App\Http\Controllers\Controller;
use App\Services\Djibr\ModeloOperativoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

final class ModeloOperativoController extends Controller
{
    public function index(ModeloOperativoService $service): View
    {
        return view('djibr.modelo-operativo.index', [
            'modelosOperativos' => $service->listar(),
            'systemName' => 'Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemDisplayName' => 'Gestión Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemHeroTitle' => 'Gestión de Declaraciones Juradas de Ingresos, Bienes y Rentas',
            'systemSubtitle' => 'Gestión, seguimiento y monitoreo',
            'systemVersion' => config('djibr.version'),
            'coreUrl' => config('djibr.core.portal_url'),
        ]);
    }

    public function store(Request $request, ModeloOperativoService $service): JsonResponse
    {
        return $this->guardar($request, $service);
    }

    public function update(Request $request, int $modelo, ModeloOperativoService $service): JsonResponse
    {
        return $this->guardar($request, $service, $modelo);
    }

    public function destroy(Request $request, int $modelo, ModeloOperativoService $service): JsonResponse
    {
        try {
            $ok = $service->eliminar($modelo, (int) $request->session()->get('djibr.admin.usuario_id', 0));
            return response()->json([
                'ok' => $ok,
                'message' => $ok ? 'Modelo desactivado con trazabilidad.' : 'El modelo no existe o ya estaba desactivado.',
            ], $ok ? 200 : 404);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => 'No se pudo desactivar el modelo.'], 500);
        }
    }

    private function guardar(Request $request, ModeloOperativoService $service, ?int $modeloId = null): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'denominacion' => ['required', 'string', 'max:255'],
            'tipo_entidad' => ['required', Rule::in(['Pública', 'Privada', 'Otra'])],
            'nivel_gobierno' => ['required', Rule::in(['Gobierno Nacional', 'Gobierno Regional', 'Gobierno Local', 'No aplica'])],
            'periodos' => ['required', 'array', 'min:1', 'max:30'],
            'periodos.*.anio' => ['required', 'integer', 'between:2000,2100'],
            'periodos.*.fecha_inicio' => ['required', 'date_format:Y-m-d'],
            'periodos.*.fecha_fin' => ['required', 'date_format:Y-m-d'],
        ]);
        $validator->after(function ($validator) use ($request) {
            $seen = [];
            foreach ((array) $request->input('periodos', []) as $i => $p) {
                if (!is_array($p)) continue;
                $year = (int) ($p['anio'] ?? 0);
                $start = $p['fecha_inicio'] ?? null;
                $end = $p['fecha_fin'] ?? null;
                if ($year >= 2000 && $year <= 2100) {
                    if (isset($seen[$year])) $validator->errors()->add("periodos.$i.anio", 'El año está duplicado.');
                    $seen[$year] = true;
                }
                if (is_string($start) && is_string($end) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)
                    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) {
                    if ($start > $end) $validator->errors()->add("periodos.$i.fecha_fin", 'La fecha fin debe ser posterior o igual al inicio.');
                }
            }
        });
        $valid = $validator->validate();
        try {
            $result = $service->guardar($valid, (int) $request->session()->get('djibr.admin.usuario_id', 0), $modeloId);
            return response()->json(['ok' => true, 'message' => ($result['sync_core']['ok'] ?? false)
                ? 'Modelo guardado y publicado en CORE.'
                : 'Modelo guardado en DJIBR; publicación CORE pendiente.', ...$result]);
        } catch (RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 409);
        } catch (Throwable $e) {
            report($e);
            return response()->json(['ok' => false, 'message' => 'No se pudo guardar el modelo operativo.'], 500);
        }
    }
}
