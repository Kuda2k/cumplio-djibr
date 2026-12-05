<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\AuditoriaService;
use App\Djibr\Core\ContextoDemo;
use App\Djibr\Import\ContraloriaParser;
use App\Djibr\Import\InvalidReportException;
use App\Djibr\Support\NombrePropio;
use App\Models\Auditoria;
use App\Models\Carga;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\Support\UsaFixtures;
use Tests\TestCase;

/**
 * PLAN §12: los datos personales (DNI y nombres) nunca van a los logs, a las excepciones ni a la auditoría.
 * Se importan los fixtures por todos los caminos y luego se revisan storage/logs y djibr_auditoria.
 */
class PrivacidadTest extends TestCase
{
    use RefreshDatabase;
    use UsaFixtures;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->withoutVite();
        foreach (glob(storage_path('logs/*.log')) ?: [] as $log) {
            File::delete($log); // que lo que se lea sea solo lo que esta prueba escribió
        }
    }

    /** @return array{list<string>, list<string>} DNI y nombres (tal cual y en NombrePropio) de un fixture */
    private function datosPersonales(string $fixture): array
    {
        $dnis = $nombres = [];

        foreach ((new ContraloriaParser)->parse($this->fixture($fixture))->filas as $f) {
            $dnis[$f->dni] = true;
            $nombres[$f->nombre] = true;
            $nombres[NombrePropio::formatear($f->nombre)] = true;
        }

        return [array_map('strval', array_keys($dnis)), array_keys($nombres)];
    }

    private function textoDeLosLogs(): string
    {
        $texto = '';
        foreach (glob(storage_path('logs/*')) ?: [] as $archivo) {
            $texto .= is_file($archivo) ? (string) file_get_contents($archivo) : '';
        }

        return $texto;
    }

    private function textoDeLaAuditoria(): string
    {
        return json_encode(Auditoria::all()->toArray(), JSON_UNESCAPED_UNICODE);
    }

    private function afirmarSinDatosPersonales(array $dnis, array $nombres): void
    {
        $logs = $this->textoDeLosLogs();
        $auditoria = $this->textoDeLaAuditoria();

        $this->assertGreaterThan(90, count($dnis)); // la prueba revisa de verdad (un DNI puede repetirse en varias filas)
        $this->assertGreaterThan(90, count($nombres));
        foreach ($dnis as $dni) {
            $this->assertStringNotContainsString($dni, $logs, "DNI {$dni} en storage/logs");
            $this->assertStringNotContainsString($dni, $auditoria, "DNI {$dni} en djibr_auditoria");
        }
        foreach ($nombres as $nombre) {
            $this->assertStringNotContainsStringIgnoringCase($nombre, $logs, "nombre «{$nombre}» en storage/logs");
            $this->assertStringNotContainsStringIgnoringCase($nombre, $auditoria, "nombre «{$nombre}» en djibr_auditoria");
        }
    }

    public function test_tras_importar_ni_los_logs_ni_la_auditoria_tienen_dni_ni_nombres(): void
    {
        [$dnis, $nombres] = $this->datosPersonales('escenario_png/contraloria_demo_2026.xlsx');
        $sesion = ['djibr.ctx' => ContextoDemo::contexto()];

        // creación, reemplazo, mover, errores del reporte, 409 y eliminación
        $this->withSession($sesion)->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture('escenario_png/contraloria_demo_2026.xlsx'))]);
        $this->withSession($sesion)->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'archivo' => $this->subido($this->fixture('corte_2026-10-23/contraloria_demo_2026.xlsx'))]);
        $this->withSession($sesion)->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'reemplazar' => '1', 'archivo' => $this->subido($this->fixture('corte_2026-10-23/contraloria_demo_2026.xlsx'))]);
        foreach (['cabecera_cambiada', 'dos_anios', 'estado_desconocido', 'sin_fecha_corte'] as $invalido) {
            $this->withSession($sesion)->post('/data/cargas', ['anio' => 2024, 'mes' => 1, 'archivo' => $this->subido($this->fixture("invalidos/{$invalido}.xlsx"))]);
        }
        $id = Carga::withoutGlobalScopes()->value('id');
        $this->withSession($sesion)->put("/data/cargas/{$id}", ['mes' => 11]);
        $this->withSession($sesion)->delete("/data/cargas/{$id}");
        $this->artisan('djibr:demo')->assertExitCode(0);

        $this->assertGreaterThan(5, Auditoria::count());
        $this->afirmarSinDatosPersonales($dnis, $nombres);
    }

    public function test_un_error_de_base_de_datos_al_insertar_un_registro_no_filtra_sus_valores_al_log(): void
    {
        [$dnis, $nombres] = $this->datosPersonales('escenario_png/contraloria_demo_2026.xlsx');
        $dni = $dnis[0];
        $nombre = $nombres[0];

        // Insert con un valor que viola el CHECK de oportunidad: el QueryException trae el SQL con el DNI y el nombre.
        try {
            DB::table('djibr_registros')->insert([
                'carga_id' => 1, 'entidad_id' => 1, 'numeral' => 1, 'tipo_doc' => 'D.N.I.', 'dni' => $dni, 'nombre' => $nombre,
                'oportunidad' => 'NO_EXISTE', 'oportunidad_raw' => 'X', 'anio_presupuestal' => 2026, 'estado' => 'PRESENTADO',
                'estado_raw' => 'PRESENTADO', 'fila_original' => '{}',
            ]);
            $this->fail('Debió fallar');
        } catch (QueryException $e) {
            // la excepción en sí SÍ trae los datos: justamente por eso el handler no debe registrarla tal cual
            $this->assertStringContainsString($dni, $e->getMessage());
            app(ExceptionHandler::class)->report($e);
        }

        $logs = $this->textoDeLosLogs();

        $this->assertStringContainsString('Error de base de datos', $logs);
        $this->assertStringContainsString('"sqlstate":"23', $logs);
        $this->assertStringNotContainsString($dni, $logs);
        $this->assertStringNotContainsString($nombre, $logs);
        $this->assertStringNotContainsString('insert into', strtolower($logs));
    }

    public function test_los_errores_del_reporte_no_incluyen_el_contenido_de_la_fila(): void
    {
        [$dnis, $nombres] = $this->datosPersonales('escenario_png/contraloria_demo_2024.xlsx'); // las mismas filas del inválido

        try {
            (new ContraloriaParser)->parse($this->fixture('invalidos/estado_desconocido.xlsx'));
            $this->fail('Debió fallar');
        } catch (InvalidReportException $e) {
            $textos = $e->getMessage().' '.implode(' ', $e->mensajes()).' '.json_encode(array_map(fn ($x) => $x->toArray(), $e->errores), JSON_UNESCAPED_UNICODE);
        }

        foreach ($dnis as $dni) {
            $this->assertStringNotContainsString($dni, $textos);
        }
        foreach ($nombres as $nombre) {
            $this->assertStringNotContainsStringIgnoringCase($nombre, $textos);
        }
    }

    public function test_la_auditoria_descarta_las_claves_con_datos_personales(): void
    {
        app(AuditoriaService::class)->registrar('CARGA_CREADA', 1, 1, ['dni' => '90000037', 'nombre' => 'ALGUIEN', 'filas' => [1], 'carga_id' => 5]);

        $this->assertSame(['carga_id' => 5], Auditoria::latest('id')->first()->detalle);
    }
}
