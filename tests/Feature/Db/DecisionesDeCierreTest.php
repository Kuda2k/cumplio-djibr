<?php

namespace Tests\Feature\Db;

use App\Djibr\Import\CargaImporter;
use App\Models\Entidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/** Decisiones de cierre de la v1 (PLAN §9.2.9, §9.4 y §18 pregunta 15). */
class DecisionesDeCierreTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->prepararDemo();
    }

    /** Reemplaza la carga de 2026 por una copia del fixture que `$editar` modifica. */
    private function reemplazarCon(callable $editar): void
    {
        $ruta = $this->copiaModificada('escenario_png/contraloria_demo_2026.xlsx', $editar);

        app(CargaImporter::class)->importar(1, 2026, 10, $this->subido($ruta, 'reporte.xlsx'), $this->sesion()['djibr.ctx'], true);
    }

    private function panel(): string
    {
        return $this->withSession($this->sesion())->get('/?anio=2026&mes=10')->assertOk()->getContent();
    }

    // ---- «DJIBR por estado»: siguen 3 barras; los demás estados van en una línea ----

    public function test_sin_otros_estados_no_hay_linea(): void
    {
        $this->assertStringNotContainsString('estado-otros', $this->panel());
    }

    public function test_con_otros_estados_hay_una_linea_chica_debajo_de_las_barras_y_el_badge_es_el_total(): void
    {
        // 1 OBSERVADO y 2 PENDIENTE (en lugar de tres presentados)
        $this->reemplazarCon(function (Worksheet $hoja) {
            $hoja->setCellValue('M7', 'OBSERVADO');
            $hoja->setCellValue('M8', 'PENDIENTE');
            $hoja->setCellValue('M9', 'PENDIENTE');
        });

        $html = $this->panel();

        $this->assertStringContainsString('data-testid="estado-otros">Otros estados: 3 (Observado 1, Pendiente 2)</div>', $html);
        $this->assertSame(3, substr_count($html, 'data-testid="estado-bar-'), 'siguen 3 barras');
        $this->assertStringContainsString('data-testid="estado-badge">228</div>', $html, 'el badge es el total, con los otros estados');
        $this->assertStringContainsString('>5%</text>', $html);
    }

    public function test_el_desglose_lista_solo_los_estados_que_existen_y_en_orden(): void
    {
        $this->reemplazarCon(function (Worksheet $hoja) {
            $hoja->setCellValue('M7', 'ENVIADO POR PRESENTAR');
            $hoja->setCellValue('M8', 'ENVIADO POR PRESENTAR');
            $hoja->setCellValue('M9', 'OBSERVADO');
        });

        $this->assertStringContainsString('Otros estados: 3 (Observado 1, Enviado por presentar 2)', $this->panel());
    }

    // ---- Observatorio: 2 decimales y nota si falta una oportunidad ----

    public function test_el_observatorio_lleva_dos_decimales(): void
    {
        $html = $this->withSession($this->sesion())->get('/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#data-testid="observatorio-avance">70,67 %</td>#', $html);
        $this->assertStringNotContainsString('observatorio-nota', $html);
    }

    public function test_si_falta_una_oportunidad_el_observatorio_es_raya_y_dice_cual(): void
    {
        // Sin ningún registro de Cese: se pasan a Inicio
        $this->reemplazarCon(function (Worksheet $hoja) {
            for ($fila = 7; $fila <= 240; $fila++) {
                if ((string) $hoja->getCell("G{$fila}")->getValue() === 'AL CESAR') { // el valor puede venir como texto enriquecido
                    $hoja->setCellValue("G{$fila}", 'AL INICIO');
                    $hoja->setCellValue("J{$fila}", null);
                }
            }
        });

        $html = $this->withSession($this->sesion())->get('/dashboard')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#data-testid="observatorio-avance">—</td>#', $html);
        $this->assertStringContainsString('data-testid="observatorio-nota">Falta Cese para calcularlo.</p>', $html);
    }

    public function test_sin_cargas_faltan_las_tres(): void
    {
        Entidad::create(['id' => 2, 'nombre' => 'Entidad Dos', 'anios_habilitados' => [2026]]);

        $this->withSession($this->sesion('NIVEL_1', 2))->get('/dashboard')->assertOk()
            ->assertSee('Faltan Inicio, Periódica y Cese para calcularlo.')
            ->assertSee('data-testid="observatorio-avance">—</td>', false);
    }
}
