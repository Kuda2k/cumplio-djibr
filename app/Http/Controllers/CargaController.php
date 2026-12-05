<?php

namespace App\Http\Controllers;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CoreContext;
use App\Djibr\Data\ResultadoCargaVM;
use App\Djibr\Import\CargaExistenteException;
use App\Djibr\Import\CargaImporter;
use App\Djibr\Import\InvalidReportException;
use App\Djibr\Import\ValidaArchivo;
use App\Djibr\Support\FechaEs;
use App\Models\Carga;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Cargas del reporte de la Contraloría (PLAN §7.4 y §10). La entidad sale siempre de la sesión,
 * nunca del formulario; los recursos se resuelven con EntidadScope (otra entidad → 404).
 */
class CargaController extends Controller
{
    private const MAX_ERRORES_EN_PANTALLA = 20;

    public function __construct(
        private readonly CargaImporter $importador,
        private readonly AuditoriaService $auditoria,
    ) {}

    public function store(Request $request): RedirectResponse|Response
    {
        Gate::authorize('create', Carga::class);

        $ctx = $this->contexto();
        $anio = $this->entero($request->input('anio'), AniosHabilitadosResolver::ANIO_MIN, AniosHabilitadosResolver::ANIO_MAX);
        $mes = $this->entero($request->input('mes'), 1, 12);

        return $this->guardar($request, fn (UploadedFile $archivo) => $this->importador->importar(
            $ctx->entidadId, $anio, $mes, $archivo, $ctx, $request->boolean('reemplazar'),
        ), $anio, exigeArchivo: true);
    }

    public function update(Request $request, Carga $carga): RedirectResponse|Response
    {
        Gate::authorize('update', $carga);

        $ctx = $this->contexto();
        $mes = $this->entero($request->input('mes', $carga->mes), 1, 12);
        $reemplazar = $request->boolean('reemplazar');

        // Con archivo nuevo se reimporta (y, si cambió el mes, se mueve); sin archivo solo se mueve.
        // `file()` (no `hasFile()`): un archivo que PHP rechazó (p. ej. por tamaño) debe dar su error, no pasar por «solo mover».
        if ($request->file('archivo') !== null) {
            return $this->guardar($request, fn (UploadedFile $archivo) => $this->importador->importar(
                $ctx->entidadId, $carga->anio, $mes, $archivo, $ctx, $reemplazar, $carga,
            ), $carga->anio, exigeArchivo: true);
        }

        return $this->guardar($request, fn () => $this->importador->mover($carga, $mes, $ctx, $reemplazar), $carga->anio, exigeArchivo: false);
    }

    public function destroy(Carga $carga): RedirectResponse
    {
        Gate::authorize('delete', $carga);

        $this->importador->eliminar($carga, $this->contexto());

        // Ruta relativa: conserva HTTPS del navegador aun detrás de Cloudflare/Traefik/Nginx.
        return redirect()->away(route('data', ['anio' => $carga->anio, 'tab' => 'cargas'], false))
            ->with('mensaje', 'Se eliminó la carga de '.FechaEs::mes($carga->mes).' '.$carga->anio.'.');
    }

    public function archivo(Carga $carga): StreamedResponse
    {
        Gate::authorize('download', $carga);

        abort_unless(Storage::disk('local')->exists($carga->archivo_path), 404);

        // El Excel original trae DNI y nombres: queda registrado quién lo bajó (sin ningún dato de las filas).
        $this->auditoria->registrar('CARGA_DESCARGADA', $carga->entidad_id, $this->contexto()->usuarioId, ['carga_id' => $carga->id, 'anio' => $carga->anio, 'mes' => $carga->mes]);

        return Storage::disk('local')->download($carga->archivo_path, $carga->archivo_nombre, ['Cache-Control' => 'no-store']);
    }

    /**
     * Ejecuta la operación y traduce el resultado: éxito → redirige con el resumen; errores del reporte →
     * redirige con la lista (no se guardó nada); mes ya cargado → 409 con el mensaje (PLAN §7.4, paso 3).
     *
     * @param  callable(UploadedFile): Carga|callable(): Carga  $operacion
     */
    private function guardar(Request $request, callable $operacion, int $anio, bool $exigeArchivo): RedirectResponse|Response
    {
        // La redirección debe permanecer en el origen HTTPS del iframe DJIBR.
        $destino = route('data', ['anio' => $anio, 'tab' => 'cargas'], false);

        try {
            $archivo = $request->file('archivo');

            if ($exigeArchivo) {
                $this->comprobarSubida($archivo);
            }

            $carga = $operacion($archivo);
        } catch (CargaExistenteException $e) {
            return app(DataController::class)->conResultado($request, new ResultadoCargaVM(errores: [$e->getMessage()]), 409);
        } catch (InvalidReportException $e) {
            return redirect()->away($destino)->with('carga_resultado', (new ResultadoCargaVM(errores: array_slice($e->mensajes(), 0, self::MAX_ERRORES_EN_PANTALLA)))->toArray());
        }

        return redirect()->away($destino)->with('carga_resultado', $this->resumen($carga)->toArray());
    }

    private function resumen(Carga $carga): ResultadoCargaVM
    {
        $resumen = $carga->resumen;
        $nombres = ['INICIO' => 'Inicio', 'PERIODICA' => 'Periódica', 'CESE' => 'Cese'];
        $estados = [
            'PRESENTADO' => 'Presentado', 'PRESENTACION_TARDIA' => 'Presentación tardía', 'NO_PRESENTADO' => 'No presentado',
            'ENVIADO_POR_PRESENTAR' => 'Enviado por presentar', 'PENDIENTE' => 'Pendiente', 'OBSERVADO' => 'Observado',
        ];

        return new ResultadoCargaVM(
            resumen: [
                'titulo' => 'Carga de '.FechaEs::mes($carga->mes).' '.$carga->anio.' guardada (ID '.$carga->id.')',
                'registros' => $carga->total_registros,
                'corte' => FechaEs::cortaConHora($carga->fecha_corte),
                'oportunidades' => $this->rotular($resumen['oportunidades'] ?? [], $nombres),
                'estados' => $this->rotular($resumen['estados'] ?? [], $estados),
            ],
            advertencias: $resumen['advertencias'] ?? [],
        );
    }

    /**
     * @param  array<string, int>  $conteos
     * @param  array<string, string>  $nombres
     * @return array<string, int>
     */
    private function rotular(array $conteos, array $nombres): array
    {
        $rotulados = [];
        foreach ($nombres as $codigo => $nombre) {
            if (isset($conteos[$codigo])) {
                $rotulados[$nombre] = $conteos[$codigo];
            }
        }

        return $rotulados;
    }

    /** Un PHP que rechazó la subida (p. ej. por tamaño) llega como archivo no válido. */
    private function comprobarSubida(?UploadedFile $archivo): void
    {
        if ($archivo === null) {
            throw new InvalidReportException([ValidaArchivo::tipo()]);
        }

        if (! $archivo->isValid()) {
            $demasiadoGrande = in_array($archivo->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

            throw new InvalidReportException([$demasiadoGrande
                ? ValidaArchivo::tamano()
                : ValidaArchivo::tipo()]);
        }
    }

    private function contexto(): CoreContext
    {
        return ContextoSesion::contexto() ?? abort(401);
    }

    private function entero(mixed $valor, int $min, int $max): int
    {
        $n = filter_var($valor, FILTER_VALIDATE_INT);

        abort_unless($n !== false && $n >= $min && $n <= $max, 422);

        return $n;
    }
}
