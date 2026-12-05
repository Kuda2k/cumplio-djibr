<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\LogoCache;
use App\Djibr\Import\CargaExistenteException;
use App\Djibr\Import\CargaImporter;
use App\Models\Auditoria;
use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Feriado;
use App\Models\TicketUsado;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\Support\ConDatosDemo;
use Tests\Support\EntraPorCore;
use Tests\TestCase;

/** Correcciones de la revisión final (P11): cada hallazgo alto o medio tiene aquí su prueba. */
class RevisionFinalTest extends TestCase
{
    use ConDatosDemo;
    use EntraPorCore;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function tearDown(): void
    {
        Carga::flushEventListeners();
        Entidad::flushEventListeners();

        parent::tearDown();
    }

    // ---- /logo: no se cachea a ciegas entre entidades ----

    public function test_logo_revalida_siempre_y_lleva_etag(): void
    {
        $r = $this->withSession($this->sesion())->get('/logo')->assertOk();

        $r->assertHeader('Cache-Control', 'no-cache, private');
        $this->assertNotNull($r->headers->get('ETag'));
        $this->assertStringNotContainsString('max-age', (string) $r->headers->get('Cache-Control'));
    }

    // ---- logo: solo destinos públicos ----

    public function test_el_logo_no_se_descarga_de_nombres_o_numeros_que_apuntan_a_la_red_interna(): void
    {
        Http::fake();
        $this->app['env'] = 'production';

        foreach (['https://localhost/logo.png', 'https://127.0.0.1/logo.png', 'https://2130706433/logo.png', 'https://[::1]/logo.png', 'https://169.254.169.254/latest'] as $url) {
            app(LogoCache::class)->asegurar(Entidad::updateOrCreate(['id' => 1], ['nombre' => 'X', 'logo_url' => $url, 'logo_cache_path' => null]));
        }

        Http::assertNothingSent();
    }

    public function test_el_cuerpo_del_logo_se_corta_en_el_tope_sin_bajarlo_entero(): void
    {
        Storage::fake('local');
        Http::fake(['*' => Http::response(str_repeat('x', LogoCache::MAX_BYTES * 3), 200, ['Content-Type' => 'image/png'])]);

        app(LogoCache::class)->asegurar($entidad = Entidad::create(['id' => 1, 'nombre' => 'X', 'logo_url' => 'https://cumplio.pe/l.png']));

        $this->assertNull($entidad->fresh()->logo_cache_path);
        $this->assertSame([], Storage::disk('local')->allFiles('logos'));
    }

    // ---- entrada: el ticket no se gasta si la base falla a mitad ----

    public function test_si_falla_el_guardado_de_la_entidad_el_ticket_no_queda_usado(): void
    {
        Entidad::creating(fn () => throw new \RuntimeException('falla simulada de la base'));
        $ticket = $this->ticketCore();

        $this->get('/?core_context='.$ticket)->assertStatus(500);
        $this->assertSame(0, TicketUsado::count(), 'el jti no se quema');

        Entidad::flushEventListeners();
        $this->get('/?core_context='.$ticket)->assertStatus(302); // el mismo ticket sirve en el reintento
    }

    // ---- PDF: respaldo del nombre de usuario ----

    public function test_el_pie_del_pdf_dice_usuario_si_el_core_no_manda_el_nombre(): void
    {
        $this->prepararDemo();
        Http::fake(['*' => Http::response("%PDF-1.7\nfalso", 200)]);
        $ctx = $this->sesion()['djibr.ctx']->ctx;
        unset($ctx['usuario_nombre']);

        $this->withSession($this->sesion('NIVEL_1', 1, ['usuario_nombre' => null] + $ctx))->get('/reportes/2026/inicio-correctivo.pdf')->assertOk();

        Http::assertSent(function ($r) {
            $pie = collect($r->data())->firstWhere('filename', 'footer.html')['contents'] ?? '';

            return str_contains($pie, 'por Usuario ·') && ! str_contains($pie, 'por — ·');
        });
    }

    // ---- Panel: solo los 5 años que dibuja ----

    public function test_un_anio_fuera_de_los_cinco_mas_recientes_no_se_elige(): void
    {
        $this->prepararDemo();
        Entidad::whereKey(1)->update(['anios_habilitados' => [2020, 2021, 2022, 2023, 2024, 2025, 2026]]);

        $r = $this->withSession($this->sesion())->get('/?anio=2020&mes=10')->assertOk();

        $r->assertSee('<option value="2026" selected>2026</option>', false); // cae al más reciente con carga
        $r->assertDontSee('<option value="2020"', false);
    }

    // ---- Data acumulada: los seis estados ----

    public function test_el_filtro_de_estado_ofrece_los_seis_estados(): void
    {
        $this->prepararDemo();

        $html = $this->withSession($this->sesion())->get('/data?tab=acumulada')->assertOk()->getContent();

        foreach (['Presentado', 'Presentación tardía', 'No presentado', 'Enviado por presentar CGR', 'Pendiente', 'Observado'] as $rotulo) {
            $this->assertStringContainsString('>'.$rotulo.'</option>', $html, $rotulo);
        }
    }

    // ---- Feriados globales: quien los edita ve el formulario ----

    public function test_un_rol_core_sin_operar_ve_el_formulario_y_crea_feriados_globales(): void
    {
        $this->prepararDemo();
        $sesion = $this->sesion('NIVEL_1', 1, ['rol_codigo' => 'ADMIN_CORE', 'permisos' => ['consultar' => true, 'operar' => false]]);

        $this->withSession($sesion)->get('/data?tab=feriados')->assertOk()
            ->assertSee('data-testid="form-feriado"', false)
            ->assertSee('<input type="hidden" name="global" value="1">', false)
            ->assertDontSee('data-testid="feriado-global"', false);

        $this->withSession($sesion)->post('/feriados', ['fecha' => '2026-12-31', 'tipo' => 'Nacional', 'motivo' => 'Global de prueba', 'global' => 1])->assertSessionHas('mensaje');
        $this->assertNull(Feriado::withoutGlobalScopes()->where('motivo', 'Global de prueba')->sole()->entidad_id);

        // Sin `global` necesita operar: 403
        $this->withSession($sesion)->post('/feriados', ['fecha' => '2026-12-30', 'tipo' => 'Local', 'motivo' => 'Propio'])->assertForbidden();
    }

    public function test_quien_opera_y_edita_globales_elige_con_una_casilla_y_quien_solo_opera_no_la_ve(): void
    {
        $this->prepararDemo();

        $this->withSession($this->sesion('NIVEL_1', 1, ['rol_codigo' => 'SUPER']))->get('/data?tab=feriados')
            ->assertSee('data-testid="feriado-global"', false);
        $this->withSession($this->sesion())->get('/data?tab=feriados')
            ->assertSee('data-testid="form-feriado"', false)->assertDontSee('feriado-global', false);
        $this->withSession($this->sesion('NIVEL_3'))->get('/data?tab=feriados')
            ->assertDontSee('data-testid="form-feriado"', false);
    }

    // ---- Cargas: carrera, archivo roto en la edición y descarga auditada ----

    private function archivo(string $nombre = 'reporte.xlsx'): UploadedFile
    {
        return new UploadedFile($this->fixture('escenario_png/contraloria_demo_2026.xlsx'), $nombre, null, null, true);
    }

    public function test_dos_primeras_cargas_del_mismo_mes_a_la_vez_dan_409_y_no_dejan_archivos(): void
    {
        Storage::fake('local');
        $this->seed(FeriadosSeeder::class);
        $ctx = $this->sesion()['djibr.ctx'];
        Entidad::create(['id' => 1, 'nombre' => 'Entidad Demo', 'anios_habilitados' => [2026]]);

        // «Otra petición» crea el mes justo antes de que esta inserte (después de su chequeo de confirmación)
        Carga::creating(function () {
            Carga::flushEventListeners();
            DB::table('djibr_cargas')->insert([
                'entidad_id' => 1, 'anio' => 2026, 'mes' => 10, 'fecha_corte' => now(), 'entidad_reporte' => 'X', 'archivo_path' => 'djibr/1/2026/otra.xlsx',
                'archivo_nombre' => 'otra.xlsx', 'archivo_sha256' => str_repeat('a', 64), 'archivo_bytes' => 1, 'total_registros' => 0,
                'resumen' => '{}', 'usuario_core_id' => 9, 'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        try {
            app(CargaImporter::class)->importar(1, 2026, 10, $this->archivo(), $ctx, false);
            $this->fail('Debió lanzar CargaExistenteException');
        } catch (CargaExistenteException $e) {
            $this->assertStringContainsString('Octubre', $e->getMessage());
        }

        $this->assertSame([], Storage::disk('local')->allFiles(), 'el archivo copiado se borra');
        // (La «otra petición» de esta simulación va dentro de la misma transacción, así que también se revierte.)
        $this->assertSame(0, Carga::withoutGlobalScopes()->count());
    }

    public function test_el_reemplazo_se_confirma_otra_vez_con_el_mes_bloqueado(): void
    {
        $this->prepararDemo();
        $ctx = $this->sesion()['djibr.ctx'];
        $antes = Carga::withoutGlobalScopes()->where('anio', 2026)->sole();

        $this->expectException(CargaExistenteException::class);
        try {
            app(CargaImporter::class)->importar(1, 2026, 10, $this->archivo(), $ctx, false);
        } finally {
            $this->assertSame($antes->archivo_sha256, Carga::withoutGlobalScopes()->where('anio', 2026)->sole()->archivo_sha256, 'no se tocó');
        }
    }

    public function test_editar_con_un_archivo_que_php_rechazo_da_su_error_en_vez_de_un_falso_exito(): void
    {
        $this->prepararDemo();
        $carga = Carga::withoutGlobalScopes()->where('anio', 2026)->sole();
        $roto = new UploadedFile($this->fixture('escenario_png/contraloria_demo_2026.xlsx'), 'reporte.xlsx', null, UPLOAD_ERR_INI_SIZE, true);

        $this->withSession($this->sesion())->put("/data/cargas/{$carga->id}", ['mes' => 11, 'archivo' => $roto])->assertRedirect();

        $this->assertStringContainsString('supera el tamaño permitido', implode(' ', session('carga_resultado.errores') ?? []));
        $this->assertSame(10, $carga->fresh()->mes, 'no se movió ni se reemplazó nada');
    }

    public function test_descargar_el_excel_original_queda_auditado_sin_datos_personales(): void
    {
        $this->prepararDemo();
        $carga = Carga::withoutGlobalScopes()->where('anio', 2026)->sole();

        $this->withSession($this->sesion())->get("/data/cargas/{$carga->id}/archivo")->assertOk();

        $fila = Auditoria::where('accion', 'CARGA_DESCARGADA')->sole();
        $this->assertEquals(['carga_id' => $carga->id, 'anio' => 2026, 'mes' => 10], $fila->detalle);
        $this->assertSame(1, $fila->usuario_core_id);
    }
}
