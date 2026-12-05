<?php

namespace Tests\Feature\Db;

use App\Http\Middleware\DevFakeContext;
use App\Http\Middleware\SecurityHeaders;
use App\Logging\AplicaOcultaDatos;
use App\Models\Auditoria;
use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Feriado;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Support\ConDatosDemo;
use Tests\Support\EntraPorCore;
use Tests\TestCase;

/** Endurecimiento (PLAN §12): cabeceras, páginas de error, logs y auditoría sin datos personales, ticket sin rastro, subida. */
class SeguridadTest extends TestCase
{
    use ConDatosDemo;
    use EntraPorCore;
    use RefreshDatabase;

    private const CSP = "default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; font-src 'self'; connect-src 'self'; frame-ancestors 'self'; base-uri 'none'; form-action 'self'";

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /** Un archivo de log temporal con el mismo `tap` que usan los canales reales. */
    private function logTemporal(): string
    {
        $ruta = storage_path('framework/testing/log-'.bin2hex(random_bytes(5)).'.log');
        @mkdir(dirname($ruta), 0775, true);
        $this->beforeApplicationDestroyed(fn () => @unlink($ruta));

        config([
            'logging.default' => 'temporal',
            'logging.channels.temporal' => ['driver' => 'single', 'path' => $ruta, 'level' => 'debug', 'tap' => [AplicaOcultaDatos::class]],
        ]);
        Log::forgetChannel('temporal');

        return $ruta;
    }

    private function leer(string $ruta): string
    {
        return is_file($ruta) ? (string) file_get_contents($ruta) : '';
    }

    // ---- cabeceras ----

    public function test_la_csp_exacta_y_el_resto_de_cabeceras_en_las_paginas_html(): void
    {
        foreach (['/', '/no-existe'] as $ruta) {
            $r = $this->withSession($this->sesion())->get($ruta);

            $r->assertHeader('Content-Security-Policy', self::CSP);
            $r->assertHeader('X-Content-Type-Options', 'nosniff');
            $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
            $r->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');
            $r->assertHeaderMissing('Content-Security-Policy-Report-Only');
            $r->assertHeaderMissing('Strict-Transport-Security'); // solo producción
        }

        $this->flushSession();
        $this->get('/')->assertUnauthorized()->assertHeader('Content-Security-Policy', self::CSP); // la página 401 también
    }

    public function test_en_local_la_csp_es_report_only(): void
    {
        $this->app['env'] = 'local';

        $this->withSession($this->sesion())->get('/')
            ->assertHeader('Content-Security-Policy-Report-Only', self::CSP)
            ->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_hsts_solo_en_produccion(): void
    {
        $this->app['env'] = 'production';

        $this->get('/')->assertHeader('Strict-Transport-Security', 'max-age='.(365 * 24 * 3600));
    }

    public function test_los_pdf_no_llevan_csp_pero_si_nosniff(): void
    {
        $this->prepararDemo();
        Http::fake(['*' => Http::response("%PDF-1.7\nfalso", 200)]);

        $this->withSession($this->sesion())->get('/reportes/2026/inicio-correctivo.pdf')
            ->assertOk()->assertHeaderMissing('Content-Security-Policy')->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_logo_conserva_su_csp_propia_y_la_entrada_su_no_referrer(): void
    {
        $this->withSession($this->sesion())->get('/logo')->assertHeader('Content-Security-Policy', "default-src 'none'; style-src 'unsafe-inline'; sandbox");

        $this->get('/?core_context='.$this->ticketCore())->assertStatus(302)->assertHeader('Referrer-Policy', 'no-referrer');
    }

    #[DataProvider('ancestros')]
    public function test_frame_ancestors_se_normaliza_y_no_admite_inyecciones(string $configurado, string $esperado): void
    {
        config(['djibr.frame_ancestors' => $configurado]);

        $this->assertStringContainsString("frame-ancestors {$esperado}; base-uri 'none'", SecurityHeaders::csp());
        $this->assertSame(1, substr_count(SecurityHeaders::csp(), 'frame-ancestors'));
    }

    /** @return array<string, array{string, string}> */
    public static function ancestros(): array
    {
        return [
            'self sin comillas (así lo deja env())' => ['self', "'self'"],
            'self con comillas' => ["'self'", "'self'"],
            'el CORE y self' => ["'self' https://cumplio.pe", "'self' https://cumplio.pe"],
            'comodín de subdominios' => ['https://*.cumplio.pe', 'https://*.cumplio.pe'],
            'vacío' => ['', "'self'"],
            'none' => ['none', "'none'"],
            'intento de agregar una directiva' => ["'self'; script-src *", "'self'"],
            'separador de cabecera' => ["https://a.pe\r\nSet-Cookie: x=1", 'https://a.pe'],
        ];
    }

    // ---- páginas de error propias ----

    public function test_las_paginas_de_error_son_propias_y_sin_trazas(): void
    {
        config(['app.debug' => false]);
        Route::middleware('web')->get('/_prueba/{codigo}', function (int $codigo) {
            abort($codigo);
        });
        Route::middleware('web')->get('/_prueba-500', fn () => throw new RuntimeException('falló la fila del DNI 90000444 en C:\\secreto\\archivo.php'));
        $this->logTemporal();

        $casos = [
            [403, 'error-403', 'No tienes permiso'],
            [404, 'error-404', 'Página no encontrada'],
            [419, 'error-419', 'La página venció'],
            [429, 'error-429', 'Demasiadas solicitudes'],
            [503, 'error-503', 'Servicio no disponible'],
        ];

        foreach ($casos as [$codigo, $testid, $titulo]) {
            $this->withSession($this->sesion())->get("/_prueba/{$codigo}")
                ->assertStatus($codigo)->assertSee('data-testid="'.$testid.'"', false)->assertSee($titulo)->assertSee('djibr-mensaje', false)
                ->assertHeader('Content-Security-Policy', self::CSP);
        }

        $this->flushSession();
        $this->get('/')->assertUnauthorized()->assertSee('Ingresa desde Cumplio');

        $r = $this->withSession($this->sesion())->get('/_prueba-500')->assertStatus(500)->assertSee('data-testid="error-500"', false)->assertSee('Algo salió mal');
        foreach (['90000444', 'RuntimeException', 'secreto', 'vendor/', 'Stack trace'] as $filtrado) {
            $this->assertStringNotContainsString($filtrado, $r->getContent(), "la página 500 no debe mostrar «{$filtrado}»");
        }
    }

    public function test_las_paginas_de_error_responden_json_a_quien_lo_pide(): void
    {
        $this->withSession($this->sesion())->getJson('/no-existe')->assertNotFound()->assertJsonMissing(['trace']);
    }

    // ---- logs sin datos personales ni tickets ----

    public function test_un_error_con_un_dni_o_un_ticket_en_el_mensaje_se_registra_enmascarado(): void
    {
        $ruta = $this->logTemporal();
        $ticket = $this->ticketCore();

        Log::error("Falló la fila del DNI 90000444 (Carmen Garcia) con core_context={$ticket}", ['dni' => '90003404', 'url' => "https://x.pe/?a=1&core_context={$ticket}", 'ticket' => $ticket]);
        Log::error('Excepción', ['exception' => new RuntimeException('Celda inválida: 90003626')]);

        $log = $this->leer($ruta);
        foreach (['90000444', '90003404', '90003626', $ticket, explode('.', $ticket)[1]] as $secreto) {
            $this->assertStringNotContainsString($secreto, $log);
        }
        $this->assertStringContainsString('core_context=[oculto]', $log);
        $this->assertStringContainsString('[DNI]', $log);
        $this->assertStringContainsString('Falló la fila del DNI', $log, 'el resto del mensaje se conserva');
    }

    public function test_una_falla_de_base_de_datos_no_registra_el_sql_con_valores(): void
    {
        $ruta = $this->logTemporal();

        try {
            DB::select("select * from djibr_registros where dni = '90000444' and nombre = 'GARCIA VILLANUEVA' and columna_que_no_existe = 1");
        } catch (\Throwable $e) {
            report($e);
        }

        $log = $this->leer($ruta);
        $this->assertStringContainsString('Error de base de datos', $log);
        foreach (['90000444', 'GARCIA', 'select *'] as $contenido) {
            $this->assertStringNotContainsString($contenido, $log);
        }
    }

    public function test_importar_un_fixture_no_deja_dni_ni_nombres_en_logs_ni_auditoria(): void
    {
        $ruta = $this->logTemporal();
        Storage::fake('local');
        $this->seed(FeriadosSeeder::class);
        $this->artisan('djibr:demo')->assertExitCode(0);

        $log = $this->leer($ruta);
        $auditoria = json_encode(Auditoria::all()->toArray(), JSON_UNESCAPED_UNICODE);
        foreach (['90000444', '90003404', '90003626', '90000888', 'Rosa Elena', 'ROSA ELENA', 'Carmen Julia'] as $dato) {
            $this->assertStringNotContainsString($dato, $log);
            $this->assertStringNotContainsString($dato, $auditoria);
        }
    }

    // ---- el ticket no deja rastro ----

    public function test_el_ticket_no_queda_ni_en_la_sesion_ni_en_la_auditoria_ni_en_el_log(): void
    {
        config(['session.driver' => 'database']);
        $ruta = $this->logTemporal();
        $ticket = $this->ticketCore(['titular' => 'Ana Titular']);
        $cuerpo = explode('.', $ticket)[1];

        $this->get('/data?anio=2025&core_context='.$ticket)->assertStatus(302)->assertHeader('Location', '/data?anio=2025');
        $this->get('/?core_context='.$ticket)->assertForbidden(); // reutilizado

        $sesiones = DB::table('sessions')->pluck('payload')->map(fn ($p) => (string) base64_decode($p, true))->all();
        $this->assertNotEmpty($sesiones);
        foreach ($sesiones as $payload) {
            $this->assertStringNotContainsString($cuerpo, $payload, 'ni el ticket ni su payload en la tabla de sesiones');
            $this->assertStringNotContainsString('core_context', $payload, 'ni en la «URL anterior» de la sesión');
        }

        $auditoria = json_encode(Auditoria::all()->toArray());
        $this->assertStringNotContainsString($cuerpo, $auditoria);
        $this->assertStringNotContainsString('Ana Titular', $auditoria);
        $this->assertStringNotContainsString($cuerpo, $this->leer($ruta));
        $this->assertSame(1, DB::table('djibr_tickets_usados')->count(), 'solo el jti');
    }

    public function test_la_entrada_limita_los_intentos_por_ip(): void
    {
        RateLimiter::clear('ingreso:127.0.0.1');

        for ($i = 0; $i < 30; $i++) {
            $this->get('/?core_context=basura')->assertForbidden();
        }

        $this->get('/?core_context=basura')->assertStatus(429)->assertSee('data-testid="error-429"', false);
    }

    // ---- DevFakeContext ----

    public function test_devfake_solo_se_habilita_en_local_con_demo(): void
    {
        $this->assertTrue(DevFakeContext::habilitado('local', 'demo'));

        foreach ([['production', 'demo'], ['staging', 'demo'], ['testing', 'demo'], ['local', ''], ['local', null], ['local', 'otro']] as [$entorno, $valor]) {
            $this->assertFalse(DevFakeContext::habilitado($entorno, $valor), "{$entorno}/{$valor}");
        }

        // En este entorno (testing) el middleware no está en el grupo web; el caso de producción real lo cubre
        // tests/Feature/DevFakeContextEntornoTest, que arranca la aplicación con APP_ENV=production.
        $this->assertNotContains(DevFakeContext::class, app(Kernel::class)->getMiddlewareGroups()['web']);
    }

    // ---- subida ----

    /** @return array<string, array{string}> */
    public static function archivos_que_no_son_xlsx(): array
    {
        return ['xls' => ['reporte.xls'], 'csv' => ['reporte.csv'], 'xlsm' => ['reporte.xlsm'], 'php' => ['reporte.php'], 'doble extensión' => ['reporte.xlsx.exe'], 'sin extensión' => ['reporte']];
    }

    #[DataProvider('archivos_que_no_son_xlsx')]
    public function test_la_subida_de_xls_csv_y_otros_se_rechaza_y_no_guarda_nada(string $nombre): void
    {
        Storage::fake('local');
        $this->seed(FeriadosSeeder::class);
        Entidad::create(['id' => 1, 'nombre' => 'Entidad Demo', 'anios_habilitados' => [2026]]);

        // El contenido es un xlsx válido: lo que se rechaza es el tipo declarado, no solo el nombre.
        $contenido = new UploadedFile($this->fixture('escenario_png/contraloria_demo_2026.xlsx'), $nombre, 'application/vnd.ms-excel', null, true);
        $this->withSession($this->sesion())->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'archivo' => $contenido])->assertRedirect();

        $this->assertStringContainsString('El archivo debe ser el Excel (.xlsx)', implode(' ', session('carga_resultado.errores') ?? []));
        $this->assertSame([0, []], [Carga::withoutGlobalScopes()->count(), Storage::disk('local')->allFiles()]);
    }

    public function test_un_csv_de_verdad_con_extension_xlsx_tambien_se_rechaza(): void
    {
        Storage::fake('local');
        Entidad::create(['id' => 1, 'nombre' => 'Entidad Demo', 'anios_habilitados' => [2026]]);
        $ruta = storage_path('framework/testing/falso-'.bin2hex(random_bytes(4)).'.xlsx');
        @mkdir(dirname($ruta), 0775, true);
        file_put_contents($ruta, "a,b,c\n1,2,3\n");
        $this->beforeApplicationDestroyed(fn () => @unlink($ruta));

        $this->withSession($this->sesion())->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'archivo' => new UploadedFile($ruta, 'reporte.xlsx', 'text/csv', null, true)])->assertRedirect();

        $this->assertStringContainsString('El archivo debe ser el Excel (.xlsx)', implode(' ', session('carga_resultado.errores') ?? []));
        $this->assertSame(0, Carga::withoutGlobalScopes()->count());
    }

    // ---- auditoría de las 10 acciones ----

    public function test_las_diez_acciones_del_plan_se_auditan_sin_datos_personales(): void
    {
        Storage::fake('local');
        Http::fake(['*' => Http::response("%PDF-1.7\nfalso", 200)]);
        $this->seed(FeriadosSeeder::class);
        Entidad::create(['id' => 1, 'nombre' => 'Municipalidad Demo de Prueba', 'anios_habilitados' => [2024, 2025, 2026]]);

        $sesion = $this->sesion();
        $archivo = fn () => new UploadedFile($this->fixture('escenario_png/contraloria_demo_2026.xlsx'), 'contraloria.xlsx', null, null, true);

        // INGRESO y ACCESO_DENEGADO
        $this->get('/?core_context='.$this->ticketCore());
        $this->get('/?core_context=basura');

        // CARGA_CREADA → CARGA_REEMPLAZADA → CARGA_MOVIDA → CARGA_ELIMINADA
        $this->withSession($sesion)->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'archivo' => $archivo()]);
        $this->withSession($sesion)->post('/data/cargas', ['anio' => 2026, 'mes' => 10, 'archivo' => $archivo(), 'reemplazar' => 1]);
        $carga = Carga::withoutGlobalScopes()->firstOrFail();
        $this->withSession($sesion)->put("/data/cargas/{$carga->id}", ['mes' => 11]);
        $this->withSession($sesion)->get('/reportes/2026/inicio-correctivo.pdf')->assertOk();
        $this->withSession($sesion)->delete("/data/cargas/{$carga->id}");

        // FERIADO_CREADO → FERIADO_EDITADO → FERIADO_ELIMINADO
        $this->withSession($sesion)->post('/feriados', ['fecha' => '2026-11-20', 'tipo' => 'Local', 'motivo' => 'Aniversario propio']);
        $feriado = Feriado::withoutGlobalScopes()->where('entidad_id', 1)->firstOrFail();
        $this->withSession($sesion)->put("/feriados/{$feriado->id}", ['fecha' => '2026-11-21', 'tipo' => 'Local', 'motivo' => 'Aniversario editado']);
        $this->withSession($sesion)->delete("/feriados/{$feriado->id}");

        $acciones = Auditoria::pluck('accion')->unique()->sort()->values()->all();
        $this->assertSame(
            ['ACCESO_DENEGADO', 'CARGA_CREADA', 'CARGA_ELIMINADA', 'CARGA_MOVIDA', 'CARGA_REEMPLAZADA', 'FERIADO_CREADO', 'FERIADO_EDITADO', 'FERIADO_ELIMINADO', 'INGRESO', 'REPORTE_PDF'],
            $acciones,
        );

        foreach (Auditoria::all() as $fila) {
            $texto = json_encode($fila->detalle, JSON_UNESCAPED_UNICODE);
            foreach (['90000444', '90003404', 'Rosa Elena', 'ROSA ELENA', 'dni', 'nombre', 'contraloria.xlsx', 'Aniversario'] as $dato) {
                $this->assertStringNotContainsString($dato, (string) $texto, "{$fila->accion}: «{$dato}» en el detalle");
            }
            $this->assertNotNull($fila->ip, "{$fila->accion} guarda la IP");
        }
    }
}
