<?php

namespace Tests\Feature;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CoreContext;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Import\CargaImporter;
use App\Djibr\Support\Numero;
use App\Models\Carga;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
        $this->seed(FeriadosSeeder::class);
        $this->artisan('djibr:demo')->assertExitCode(0); // las cargas reales de 2024, 2025 y 2026
    }

    private function panel(string $url = '/'): TestResponse
    {
        return $this->withSession(['djibr.ctx' => ContextoDemo::contexto()])->get($url);
    }

    public function test_cada_caja_de_panel_geometria_json_existe_como_data_testid(): void
    {
        $archivo = base_path('referencia/panel_geometria.json');

        if (! is_file($archivo)) {
            $this->markTestSkipped('panel_geometria.json (medidas del PNG de diseño) solo está en el repositorio de desarrollo, no en el zip de entrega.');
        }

        $geometria = json_decode(file_get_contents($archivo), true);
        $html = $this->panel()->assertOk()->getContent();

        foreach (array_keys($geometria['elementos']) as $testid) {
            $this->assertStringContainsString('data-testid="'.$testid.'"', $html, "falta {$testid}");
        }
    }

    public function test_muestra_los_datos_de_la_entidad_demo(): void
    {
        $this->panel()
            ->assertSee('Municipalidad Demo de Prueba')
            ->assertSee('Titular Demo (Alcalde)')
            ->assertSee('Funcionario Demo (Gerente Municipal)')
            ->assertSee('Operador Demo')
            ->assertSee('01/01/2026')
            ->assertSee('31/12/2026')
            ->assertSee('DJIBR por estado 2026')
            ->assertSee('2024 (209)')
            ->assertSee('2025 (287)')
            ->assertSee('2026 (228)')
            ->assertSee('Reportes')
            ->assertSee('Cuantitativo');
    }

    public function test_los_selects_de_anio_y_mes(): void
    {
        $this->panel()
            ->assertSee('<option value="2026" selected>2026</option>', false)
            ->assertSee('<option value="2024" >2024</option>', false)
            ->assertSee('<option value="10" selected>Octubre</option>', false)
            ->assertSee('<option value="1" >Enero</option>', false)
            ->assertSee('<option value="12" >Diciembre</option>', false)
            ->assertSee('x-data="selectorPeriodo"', false)
            ->assertSee('method="GET"', false);
    }

    public function test_enlaces_a_los_pdf_y_a_las_otras_pantallas(): void
    {
        $this->panel()
            ->assertSee('href="/reportes/2026/inicio-monitoreo.pdf"', false)
            ->assertSee('href="/reportes/2025/inicio-isci.pdf"', false)
            ->assertSee('href="/reportes/2026/periodica-preventivo.pdf?mes=10"', false)
            ->assertSee('href="/reportes/2024/cese-correctivo.pdf"', false)
            ->assertSee('target="_blank"', false)
            ->assertSee('href="'.url('/data').'"', false)
            ->assertSee('href="'.url('/dashboard').'"', false);
    }

    public function test_la_torta_del_panel_no_lleva_leyenda_y_conserva_la_etiqueta_del_5_por_ciento(): void
    {
        $this->panel()
            ->assertDontSee('pie-leyenda', false)
            ->assertSee('>70%</text>', false)
            ->assertSee('>5%</text>', false);
    }

    public function test_isci_no_aparece_en_2024(): void
    {
        $html = $this->panel()->getContent();

        $this->assertStringNotContainsString('bloque-2024-btn-INICIO-isci', $html);
        $this->assertStringContainsString('bloque-2025-btn-INICIO-isci', $html);
        $this->assertStringContainsString('bloque-2026-btn-INICIO-isci', $html);
    }

    public function test_numeros_del_panel(): void
    {
        $this->panel()
            ->assertSee('>724<', false)                      // badge Data (PNG: 1,300)
            ->assertSee('aria-label="Indicador 15"', false)  // 2024 Cese (PNG: 75)
            ->assertSee('aria-label="Indicador 58"', false)
            ->assertSee('aria-label="Indicador 86"', false);
    }

    public function test_el_badge_usa_coma_de_miles(): void
    {
        $this->assertStringContainsString('1,300', Numero::miles(1300));
    }

    public function test_cambiar_de_anio(): void
    {
        $this->panel('/?anio=2025&mes=3')
            ->assertSee('DJIBR por estado 2025')
            ->assertSee('01/01/2025')
            ->assertSee('<option value="2025" selected>2025</option>', false)
            ->assertSee('<option value="3" selected>Marzo</option>', false)
            ->assertSee('periodica-preventivo.pdf?mes=3', false);
    }

    public function test_parametros_basura_no_rompen_la_pagina(): void
    {
        $this->panel('/?anio=abc&mes=99')
            ->assertOk()
            ->assertSee('DJIBR por estado 2026');
    }

    public function test_con_un_ctx_vacio_las_etiquetas_salen_con_raya(): void
    {
        // Entidad 7: no tiene datos en la base, así que lo que no trae el ctx sale como raya (solo trae el permiso de consultar)
        $this->withSession(['djibr.ctx' => new CoreContext(1, 7, 1, time() + 60, 'x', ['permisos' => ['consultar' => true]])])
            ->get('/')
            ->assertOk()
            ->assertSee('>—<', false);
    }

    public function test_sin_permiso_de_consulta_el_panel_es_403(): void
    {
        $this->withSession(['djibr.ctx' => new CoreContext(1, 1, 1, time() + 60, 'x', ['permisos' => ['operar' => true]])])->get('/')->assertForbidden();
        $this->withSession(['djibr.ctx' => new CoreContext(1, 1, 1, time() + 60, 'x', [])])->get('/')->assertForbidden();
    }

    public function test_sin_estilos_ni_scripts_en_linea_y_sin_html_sin_escapar(): void
    {
        $html = $this->panel()->getContent();

        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/i', $html);
        $this->assertStringNotContainsString('<style', $html);
    }

    public function test_un_nombre_de_entidad_con_html_sale_escapado(): void
    {
        $ctx = ContextoDemo::ctx();
        $ctx['entidad_nombre'] = '<script>alert(1)</script>';
        $contexto = new CoreContext(1, 1, 1, time() + 60, 'x', $ctx);

        $html = $this->withSession(['djibr.ctx' => $contexto])->get('/')->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)', $html);
    }

    public function test_sin_ningun_ano_cargado_el_panel_se_dibuja_vacio_y_ofrece_ir_a_data(): void
    {
        $ctx = fn (string $nivel) => ['djibr.ctx' => new CoreContext(1, 7, 1, time() + 60, 'x', ContextoDemo::ctx($nivel))]; // entidad 7: sin cargas

        $html = $this->withSession($ctx('NIVEL_1'))->get('/')->assertOk()
            ->assertSee('data-testid="panel-sin-reportes"', false)
            ->assertSee('Aún no hay reportes cargados')
            ->assertSee('data-testid="panel-ir-a-data"', false)
            ->assertSee('2024 (0)')
            ->assertSee('2025 (0)')
            ->assertSee('2026 (0)')
            ->assertSee('Sin carga — súbela en Data')
            ->assertSee('aria-label="Indicador —"', false)
            ->assertSee('djibr-btn--deshabilitado', false)
            ->assertSee('>0<', false)
            ->getContent();

        $this->assertStringNotContainsString('/reportes/', $html); // los botones sin carga no tienen enlace
        $this->assertSame(0, substr_count($html, 'aria-label="Indicador ') - substr_count($html, 'aria-label="Indicador —"'));

        $this->withSession($ctx('NIVEL_3'))->get('/')->assertSee('Aún no hay reportes cargados')->assertDontSee('panel-ir-a-data', false);
    }

    public function test_un_ano_sin_carga_entre_otros_se_dibuja_vacio_solo_ese(): void
    {
        $carga = Carga::withoutGlobalScopes()->where('anio', 2025)->first();
        CurrentEntidad::usar(1, fn () => $this->app->make(CargaImporter::class)->eliminar($carga, ContextoDemo::contexto()));

        $this->panel()
            ->assertSee('2025 (0)')
            ->assertSee('2024 (209)')
            ->assertSee('2026 (228)')
            ->assertDontSee('data-testid="panel-sin-reportes"', false)
            ->assertSee('Sin carga — súbela en Data');
    }
}
