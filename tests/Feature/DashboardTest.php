<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/** /dashboard (PLAN §9.4) sobre la base de datos; los números de 2026 salen de esperados.json. */
class DashboardTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->prepararDemo();
    }

    private function dashboard(string $url = '/dashboard', string $nivel = 'NIVEL_1', int $entidad = 1): TestResponse
    {
        return $this->withSession($this->sesion($nivel, $entidad))->get($url);
    }

    public function test_titulo_y_fecha_de_actualizacion(): void
    {
        $this->dashboard()
            ->assertOk()
            ->assertSee('Dashboard: Monitoreo Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR) Periodo 2026')
            ->assertSee('Actualizado al mié, 14.Oct.2026')
            ->assertSee('data-testid="volver-panel"', false)
            ->assertSee('<option value="2026" selected>2026</option>', false);
    }

    public function test_los_seis_bloques(): void
    {
        $html = $this->dashboard()->getContent();

        foreach (['dashboard-kpis', 'dashboard-consolidado', 'dashboard-programacion-anual', 'dashboard-observatorio'] as $testid) {
            $this->assertStringContainsString('data-testid="'.$testid.'"', $html, $testid);
        }
        foreach (['Universo', 'Presentado', 'Presentación tardía', 'No presentado', 'DJIBR Inicio | Periódica | Cese', 'Consolidado (#)', 'Consolidado (%)',
            'Gráfico N.° 4: Tendencia de presentación de DJIBR', 'Indicador para el Observatorio', 'Observatorio Anticorrupción CGR', 'Evaluación ISCI – Pregunta 13'] as $texto) {
            $this->assertStringContainsString($texto, $html, $texto);
        }
    }

    public function test_numeros_2026_con_coma_decimal(): void
    {
        $this->dashboard()
            ->assertSeeInOrder(['Universo', '228', '100,0 %'])
            ->assertSee('70,2 %')->assertSee('24,6 %')->assertSee('5,3 %')
            ->assertSee('58,1 %')
            ->assertSee('58,06 %')->assertSee('68,42 %')->assertSee('85,90 %') // filas del Observatorio, con 2 decimales
            ->assertSee('70,67 %') // Observatorio, con 2 decimales (esperados.json: 70,667037)
            ->assertSee('Cumple parcialmente: criterio específico 2')
            ->assertSee('Sujetos obligados con DJIBR de Inicio registrada en 2026: <strong>93</strong>', false)
            ->assertSee('34 %')->assertSee('33 %');
    }

    public function test_otros_anios(): void
    {
        $this->dashboard('/dashboard?anio=2024')->assertSee('Periodo 2024')->assertSee('24,22 %')->assertSee('No alcanza los criterios específicos'); // Observatorio 24,22 %; Inicio 14,75 %
        $this->dashboard('/dashboard?anio=2025')->assertSee('Periodo 2025')->assertSee('62,65 %');
    }

    public function test_tendencia_anual_aparece_aun_con_una_sola_carga(): void
    {
        $this->dashboard()->assertSee('data-testid="grafico-programacion-anual"', false)
            ->assertSee('mes de vencimiento legal');
    }

    public function test_los_datos_de_los_graficos_van_en_un_script_json_sin_js_en_linea(): void
    {
        $html = $this->dashboard()->getContent();

        $this->assertMatchesRegularExpression('#<script type="application/json" id="djibr-dashboard-data">(.*?)</script>#s', $html);
        preg_match('#<script type="application/json" id="djibr-dashboard-data">(.*?)</script>#s', $html, $m);
        $datos = json_decode($m[1], true, 32, JSON_THROW_ON_ERROR);

        $this->assertSame([160, 56, 12], $datos['dona']['data']);
        $this->assertSame(['INICIO', 'PERIODICA', 'CESE'], array_keys($datos['mensual']));
        $this->assertSame(['INICIO', 'PERIODICA'], array_keys($datos['tendencia']));
        $this->assertCount(12, $datos['mensual']['INICIO']['programado']);
        $this->assertCount(12, $datos['programacionAnual']['programado']);

        $sinJson = preg_replace('#<script type="application/json".*?</script>#s', '', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/i', $sinJson);
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
    }

    public function test_los_canvas_de_chart_js(): void
    {
        $html = $this->dashboard()->getContent();

        foreach (['apiladas', 'dona', 'programacion-anual'] as $id) {
            $this->assertStringContainsString('data-testid="grafico-'.$id.'"', $html, $id);
        }
        $this->assertSame(3, substr_count($html, '<canvas '));
    }

    public function test_otra_entidad_ve_su_propio_dashboard_vacio(): void
    {
        $respuesta = $this->dashboard('/dashboard', 'NIVEL_1', 2)
            ->assertOk()
            ->assertDontSee('Actualizado al')
            ->assertSeeInOrder(['Universo', '0']);

        // La serie anual se muestra con una sola carga o sin cargas: no se reutilizan
        // las declaraciones ni los vencimientos de otra entidad.
        $html = $respuesta->getContent();
        $this->assertMatchesRegularExpression('#<script type="application/json" id="djibr-dashboard-data">(.*?)</script>#s', $html);
        preg_match('#<script type="application/json" id="djibr-dashboard-data">(.*?)</script>#s', $html, $coincidencias);
        $datos = json_decode($coincidencias[1], true, 32, JSON_THROW_ON_ERROR);
        $this->assertSame([0, 0, 0], $datos['dona']['data']);
        $this->assertCount(12, $datos['programacionAnual']['labels']);
        foreach (['programado', 'presentado', 'tardia'] as $serie) {
            $this->assertSame(array_fill(0, 12, 0), $datos['programacionAnual'][$serie], $serie);
        }
    }

    public function test_hay_que_poder_consultar(): void
    {
        $this->flushSession();
        $this->get('/dashboard')->assertUnauthorized();
        $this->dashboard('/dashboard', 'NIVEL_3')->assertOk();
        $this->withSession($this->sesion('NIVEL_1', 1, ['permisos' => ['operar' => true]]))->get('/dashboard')->assertForbidden();
    }

    public function test_anio_basura_vuelve_al_mas_reciente_con_carga(): void
    {
        $this->dashboard('/dashboard?anio=abc')->assertOk()->assertSee('Periodo 2026');
        $this->dashboard('/dashboard?anio=1990')->assertOk()->assertSee('Periodo 2026');
    }
}
