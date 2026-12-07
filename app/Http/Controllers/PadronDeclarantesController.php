<?php

namespace App\Http\Controllers;

use App\Djibr\Calc\CalendarioHabil;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Calc\PlazoCalculator;
use App\Djibr\Core\AniosHabilitadosResolver;
use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Import\InvalidReportException;
use App\Djibr\Import\PadronDeclarantesParser;
use App\Djibr\Import\ValidaArchivo;
use App\Models\Carga;
use App\Models\Registro;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

final class PadronDeclarantesController extends Controller
{
    private const TABLA = 'djibr_padrones_declarantes';

    private const POR_PAGINA = 25;

    public function index(Request $request, AniosHabilitadosResolver $periodos): View
    {
        $entidad = CurrentEntidad::id();
        $anios = $periodos->paraEntidadDeSesion($entidad);
        rsort($anios);
        $anio = filter_var($request->query('anio', $anios[0] ?? null), FILTER_VALIDATE_INT);
        abort_unless(in_array($anio, $anios, true), 403);

        $padron = DB::table(self::TABLA)->where('entidad_id', $entidad)->where('anio', $anio)
            ->orderByDesc('fecha_corte')->orderByDesc('id')->first(['fecha_corte', 'filas', 'excluidas']);
        $filas = $padron === null ? [] : json_decode($padron->filas, true, flags: JSON_THROW_ON_ERROR);
        $pagina = max(1, min(LengthAwarePaginator::resolveCurrentPage(), (int) ceil(count($filas) / self::POR_PAGINA)));
        $datosPagina = array_slice($filas, ($pagina - 1) * self::POR_PAGINA, self::POR_PAGINA);
        if ($datosPagina !== []) {
            $plazos = new PlazoCalculator(CalendarioHabil::paraEntidad($entidad));
            $datosPagina = array_map(fn (array $fila) => $fila + ['plazos' => $this->plazos($fila, $anio, $plazos)], $datosPagina);
        }
        $registros = (new LengthAwarePaginator($datosPagina, count($filas), self::POR_PAGINA, $pagina,
            ['path' => route('padron.index', [], false)]))->appends(['anio' => $anio]);

        return view('data.padron', [
            'anio' => $anio,
            'anios' => $anios,
            'padron' => $padron,
            'registros' => $registros,
            'puedeCargar' => Gate::allows('create', Carga::class),
        ]);
    }

    public function store(
        Request $request,
        AniosHabilitadosResolver $periodos,
        PadronDeclarantesParser $parser,
        AuditoriaService $auditoria,
    ): RedirectResponse {
        Gate::authorize('create', Carga::class);
        $entidad = CurrentEntidad::id();
        $contexto = ContextoSesion::contexto() ?? abort(401);
        $datos = $request->validate([
            'anio' => ['required', 'integer'],
            'fecha_corte' => ['required', 'date_format:Y-m-d'],
            'archivo' => ['required', 'file', 'max:5120'],
        ]);
        $anio = (int) $datos['anio'];
        abort_unless(in_array($anio, $periodos->paraEntidadDeSesion($entidad), true), 403);

        $archivo = $request->file('archivo');
        $ruta = $archivo->getPathname();
        $destino = route('padron.index', ['anio' => $anio], false);
        try {
            ValidaArchivo::validar($ruta, $archivo->getClientOriginalName());
            $padron = $parser->parse($ruta, $anio);
        } catch (InvalidReportException $e) {
            return redirect()->to($destino)->withErrors(['archivo' => $e->mensajes()[0]]);
        }

        $sha = hash_file('sha256', $ruta);
        abort_if($sha === false, 500);
        $disco = Storage::disk('local');
        $guardado = $archivo->storeAs("djibr/padrones/{$entidad}/{$anio}", Str::uuid().'.xlsx', 'local');
        abort_if($guardado === false, 500);
        $version = [
            'entidad_id' => $entidad,
            'anio' => $anio,
            'fecha_corte' => $datos['fecha_corte'],
            'archivo_path' => $guardado,
            'archivo_sha256' => $sha,
            'excluidas' => $padron['excluidas'],
            'created_at' => now(),
        ];
        try {
            $insertado = DB::transaction(function () use ($version, $padron, $contexto, $auditoria): int {
                $insertado = DB::table(self::TABLA)->insertOrIgnore($version + [
                    'filas' => json_encode($padron['filas'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ]);
                if ($insertado > 0) {
                    $auditoria->registrar('PADRON_DECLARANTES_CARGADO', $version['entidad_id'], $contexto->usuarioId, [
                        'anio' => $version['anio'],
                        'fecha_corte' => $version['fecha_corte'],
                        'total_registros' => count($padron['filas']),
                        'excluidas' => $padron['excluidas'],
                    ]);
                }

                return $insertado;
            });
        } catch (Throwable $e) {
            $disco->delete($guardado);
            throw $e;
        }
        if ($insertado === 0) {
            $disco->delete($guardado);

            return redirect()->to($destino)->with('mensaje', 'Este archivo ya se registró para ese año y fecha de corte.');
        }
        return redirect()->to($destino)->with('mensaje', 'Padrón guardado: '.count($padron['filas'])
            ." registros de {$anio} y {$padron['excluidas']} filas de otros años excluidas.");
    }

    /** @param array<string, ?string> $fila */
    private function plazos(array $fila, int $anio, PlazoCalculator $calculadora): array
    {
        $registro = new Registro([
            'fecha_inicio' => $fila['fecha_inicio'],
            'fecha_cese' => $fila['fecha_cese'],
        ]);
        $plazos = [];
        foreach (Oportunidad::cases() as $oportunidad) {
            $aplica = match ($oportunidad) {
                Oportunidad::INICIO => $registro->fecha_inicio?->year === $anio,
                Oportunidad::CESE => $registro->fecha_cese?->year === $anio,
                Oportunidad::PERIODICA => $registro->fecha_cese === null,
            };
            $registro->oportunidad = $oportunidad;
            $plazos[$oportunidad->value] = $aplica ? $calculadora->plazo($registro, $anio)?->toDateString() : null;
        }

        return $plazos;
    }
}
