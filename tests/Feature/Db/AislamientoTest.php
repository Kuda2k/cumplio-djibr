<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CoreContext;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Core\EntidadSync;
use App\Models\Carga;
use App\Models\Entidad;
use App\Models\Feriado;
use App\Models\Registro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\ConDatosDemo;
use Tests\Support\EntraPorCore;
use Tests\TestCase;

/**
 * Aislamiento por entidad (PLAN §12 y §13.3), entrando por el ticket real: la entidad 1 (228 registros en 2026) y la 2
 * (corte del 23/10 con 244) conviven en la misma base y ninguna ve, edita, descarga ni borra lo de la otra.
 */
class AislamientoTest extends TestCase
{
    use ConDatosDemo;
    use EntraPorCore;
    use RefreshDatabase;

    private Carga $cargaUno;

    private Carga $cargaDos;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->prepararDemo();

        $dos = ContextoDemo::contexto();
        EntidadSync::asegurar(new CoreContext(1, 2, 1, time() + 600, 'x', ['entidad_nombre' => 'Entidad Dos Ajena'] + $dos->ctx));
        $this->cargaUno = Carga::withoutGlobalScopes()->where('entidad_id', 1)->where('anio', 2026)->firstOrFail();
        $this->cargaDos = $this->importarDemo(2026, 10, 'corte_2026-10-23/contraloria_demo_2026.xlsx', 2);
    }

    private function entradaUno()
    {
        return $this->entrarPorCore(['entidad_nombre' => 'Municipalidad Demo de Prueba'], entidad: 1);
    }

    public function test_el_usuario_de_la_entidad_1_no_ve_ni_toca_las_cargas_de_la_2(): void
    {
        $entrada = $this->entradaUno();
        $this->assertNotSame($this->cargaUno->id, $this->cargaDos->id);

        $this->conCookieDe($entrada)->put("/data/cargas/{$this->cargaDos->id}", ['mes' => 11])->assertNotFound();
        $this->conCookieDe($entrada)->delete("/data/cargas/{$this->cargaDos->id}")->assertNotFound();
        $this->conCookieDe($entrada)->get("/data/cargas/{$this->cargaDos->id}/archivo")->assertNotFound();

        $this->assertSame(10, $this->cargaDos->fresh()->mes);
        $this->assertNotNull(Carga::withoutGlobalScopes()->find($this->cargaDos->id));
        $this->conCookieDe($entrada)->get('/data')->assertOk()->assertDontSee('23/10/2026 03:00')->assertSee('14/10/2026 03:00');
    }

    public function test_los_feriados_de_la_otra_entidad_son_404_y_no_se_listan(): void
    {
        $ajeno = Feriado::create(['entidad_id' => 2, 'fecha' => '2026-09-10', 'tipo' => 'Local', 'motivo' => 'Aniversario de la entidad dos']);
        $entrada = $this->entrarPorCore(['permisos' => ['consultar' => true, 'operar' => true], 'rol_codigo' => 'SUPER']);

        $this->conCookieDe($entrada)->put("/feriados/{$ajeno->id}", ['fecha' => '2026-09-11', 'tipo' => 'Local', 'motivo' => 'X'])->assertNotFound();
        $this->conCookieDe($entrada)->delete("/feriados/{$ajeno->id}")->assertNotFound();
        $this->conCookieDe($entrada)->get('/data?tab=feriados')->assertOk()->assertDontSee('Aniversario de la entidad dos');
        $this->assertSame('Aniversario de la entidad dos', $ajeno->fresh()->motivo);
    }

    public function test_el_panel_de_la_1_no_suma_los_registros_de_la_2(): void
    {
        $entrada = $this->entradaUno();

        $this->conCookieDe($entrada)->get('/?anio=2026&mes=10')->assertOk()->assertSee('2026 (228)')->assertDontSee('2026 (244)');
        $this->assertSame(724, CurrentEntidad::usar(1, fn () => Registro::count()), '209 + 287 + 228 de la entidad 1');
        $this->assertSame(244, CurrentEntidad::usar(2, fn () => Registro::count()), 'solo el corte de la entidad 2');
    }

    public function test_el_usuario_de_la_entidad_2_ve_solo_lo_suyo(): void
    {
        $entrada = $this->entrarPorCore(['entidad_nombre' => 'Entidad Dos Ajena'], entidad: 2, usuario: 9);

        $this->conCookieDe($entrada)->get('/?anio=2026&mes=10')->assertOk()->assertSee('2026 (244)')->assertDontSee('2026 (228)');
        $this->conCookieDe($entrada)->delete("/data/cargas/{$this->cargaUno->id}")->assertNotFound();
        $this->assertNotNull(Carga::withoutGlobalScopes()->find($this->cargaUno->id));
    }

    public function test_la_entidad_nunca_se_toma_de_la_url_ni_del_formulario(): void
    {
        $entrada = $this->entradaUno();

        $this->conCookieDe($entrada)->get('/?anio=2026&mes=10&entidad_id=2&entidad=2')->assertOk()->assertSee('2026 (228)');
        $this->conCookieDe($entrada)->post('/feriados', ['fecha' => '2026-11-20', 'tipo' => 'Local', 'motivo' => 'Mío', 'entidad_id' => 2]);

        $feriado = Feriado::withoutGlobalScopes()->where('motivo', 'Mío')->sole();
        $this->assertSame(1, $feriado->entidad_id, 'el feriado queda en la entidad de la sesión');
    }

    public function test_los_pdf_de_la_1_no_traen_los_datos_de_la_2(): void
    {
        Http::fake(['*' => Http::response("%PDF-1.7\nfalso", 200)]);
        $entrada = $this->entradaUno();

        $this->conCookieDe($entrada)->get('/reportes/2026/inicio-isci.pdf')->assertOk();

        Http::assertSent(function (Request $r) {
            $html = collect($r->data())->firstWhere('filename', 'index.html')['contents'] ?? '';

            return str_contains($html, 'registrada en 2026: 93') && ! str_contains($html, 'registrada en 2026: 104') && ! str_contains($html, 'Entidad Dos Ajena');
        });
    }

    public function test_cada_entidad_ve_su_propio_logo(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('logos/1.svg', '<svg xmlns="http://www.w3.org/2000/svg"><title>logo uno</title></svg>');
        Storage::disk('local')->put('logos/2.svg', '<svg xmlns="http://www.w3.org/2000/svg"><title>logo dos</title></svg>');
        Entidad::whereKey(1)->update(['logo_cache_path' => 'logos/1.svg']);
        Entidad::whereKey(2)->update(['logo_cache_path' => 'logos/2.svg']);

        $uno = $this->entradaUno();
        $dos = $this->entrarPorCore(['entidad_nombre' => 'Entidad Dos Ajena'], entidad: 2, usuario: 9);

        $this->assertStringContainsString('logo uno', $this->cuerpoDelArchivo($this->conCookieDe($uno)->get('/logo')->assertOk()));
        $this->assertStringContainsString('logo dos', $this->cuerpoDelArchivo($this->conCookieDe($dos)->get('/logo')->assertOk()));
    }

    /** El contenido de una respuesta `response()->file()`. */
    private function cuerpoDelArchivo(TestResponse $respuesta): string
    {
        return (string) file_get_contents($respuesta->baseResponse->getFile()->getPathname());
    }
}
