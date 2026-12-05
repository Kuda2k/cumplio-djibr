<?php

namespace App\Http\Controllers;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Models\Feriado;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;

/**
 * Feriados (PLAN §10). Los plazos se calculan en días hábiles, así que cada cambio mueve los días de retraso.
 * La entidad sale siempre de la sesión; `{feriado}` se resuelve con EntidadScope (el de otra entidad → 404).
 */
class FeriadoController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function store(Request $request): RedirectResponse
    {
        $global = $request->boolean('global');
        Gate::authorize($global ? 'createGlobal' : 'create', Feriado::class);

        $datos = $this->validar($request);

        if (is_string($datos)) {
            return $this->volver(null, $datos);
        }

        $entidadId = $global ? null : CurrentEntidad::id();

        if ($this->existe($datos['fecha'], $entidadId)) {
            return $this->volver($datos['fecha'], $this->duplicado($global));
        }

        $feriado = Feriado::create($datos + ['entidad_id' => $entidadId, 'creado_por' => ContextoSesion::contexto()?->usuarioId]);
        $this->auditar('FERIADO_CREADO', $feriado);

        return $this->volver($datos['fecha'], null, 'Se agregó el feriado del '.$feriado->fecha->format('d/m/Y').'.');
    }

    public function update(Request $request, Feriado $feriado): RedirectResponse
    {
        Gate::authorize('update', $feriado);

        $datos = $this->validar($request);

        if (is_string($datos)) {
            return $this->volver($feriado->fecha->toDateString(), $datos);
        }

        if ($this->existe($datos['fecha'], $feriado->entidad_id, $feriado->id)) {
            return $this->volver($feriado->fecha->toDateString(), $this->duplicado($feriado->esGlobal()));
        }

        $feriado->update($datos);
        $this->auditar('FERIADO_EDITADO', $feriado);

        return $this->volver($datos['fecha'], null, 'Se guardó el feriado del '.$feriado->fecha->format('d/m/Y').'.');
    }

    public function destroy(Feriado $feriado): RedirectResponse
    {
        Gate::authorize('delete', $feriado);

        $this->auditar('FERIADO_ELIMINADO', $feriado);
        $feriado->delete();

        return $this->volver($feriado->fecha->toDateString(), null, 'Se eliminó el feriado del '.$feriado->fecha->format('d/m/Y').'.');
    }

    /** @return array{fecha: string, tipo: string, motivo: string}|string los datos limpios o el mensaje del primer error */
    private function validar(Request $request): array|string
    {
        $validador = Validator::make($request->all(), [
            'fecha' => ['required', 'date_format:Y-m-d'],
            'tipo' => ['required', 'string', 'in:Nacional,Sector Público'],
            'motivo' => ['required', 'string', 'max:200'],
        ], [
            'fecha.required' => 'Indica la fecha del feriado.',
            'fecha.date_format' => 'La fecha del feriado no es válida.',
            'tipo.required' => 'Indica el tipo de feriado.',
            'tipo.max' => 'El tipo de feriado es muy largo (máx. 40 caracteres).',
            'motivo.required' => 'Indica el motivo del feriado.',
            'motivo.max' => 'El motivo es muy largo (máx. 200 caracteres).',
        ]);

        if ($validador->fails()) {
            return $validador->errors()->first();
        }

        $datos = $validador->validated();
        $fecha = CarbonImmutable::createFromFormat('Y-m-d', $datos['fecha']);

        if ($fecha === false || $fecha->toDateString() !== $datos['fecha'] || $fecha->year < AniosHabilitadosResolver::ANIO_MIN || $fecha->year > AniosHabilitadosResolver::ANIO_MAX) {
            return 'La fecha del feriado no es válida.';
        }

        return ['fecha' => $datos['fecha'], 'tipo' => trim($datos['tipo']), 'motivo' => trim($datos['motivo'])];
    }

    private function existe(string $fecha, ?int $entidadId, ?int $salvo = null): bool
    {
        return Feriado::withoutGlobalScopes()
            ->where('fecha', $fecha)
            ->when($entidadId === null, fn ($q) => $q->whereNull('entidad_id'), fn ($q) => $q->where('entidad_id', $entidadId))
            ->when($salvo !== null, fn ($q) => $q->where('id', '!=', $salvo))
            ->exists();
    }

    private function duplicado(bool $global): string
    {
        return $global ? 'Ya existe un feriado global en esa fecha.' : 'Ya existe un feriado de tu entidad en esa fecha.';
    }

    /** El detalle de auditoría lleva ids, fecha y tipo; nunca datos personales. */
    private function auditar(string $accion, Feriado $feriado): void
    {
        $this->auditoria->registrar($accion, CurrentEntidad::id(), ContextoSesion::contexto()?->usuarioId, [
            'feriado_id' => $feriado->id,
            'fecha' => $feriado->fecha->toDateString(),
            'tipo' => $feriado->tipo,
            'global' => $feriado->esGlobal(),
        ]);
    }

    private function volver(?string $fecha, ?string $error, ?string $mensaje = null): RedirectResponse
    {
        $anio = $fecha === null ? (int) now()->year : (int) substr($fecha, 0, 4);
        $respuesta = redirect()->route('data', ['anio' => $anio, 'tab' => 'feriados']);

        return $error !== null ? $respuesta->with('feriado_error', $error) : $respuesta->with('mensaje', $mensaje);
    }
}
