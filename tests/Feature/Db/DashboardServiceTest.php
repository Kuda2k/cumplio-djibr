<?php

namespace Tests\Feature\Db;

use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Dashboard\DashboardService;
use App\Models\Registro;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/** PLAN §9.4 y §6.11: el Dashboard desde la base, contra esperados.json. */
class DashboardServiceTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepararDemo();
    }

    private function dashboard(int $anio = 2026, int $entidad = 1)
    {
        return app(DashboardService::class)->build($entidad, $anio);
    }

    public function test_observatorio_de_cada_ano_igual_a_esperados(): void
    {
        $bloques = $this->esperados()['escenario_png']['bloques'];

        foreach ([2024, 2025, 2026] as $anio) {
            $d = $this->dashboard($anio);

            $this->assertSame($bloques[$anio]['observatorio_pct'], round($d->observatorio['total'], 6), "Observatorio {$anio}");
            foreach ($d->observatorio['filas'] as $fila) {
                $op = ['Inicio' => 'INICIO', 'Periódica' => 'PERIODICA', 'Cese' => 'CESE'][$fila['etiqueta']];
                $this->assertSame($bloques[$anio]['filas'][$op]['indicador_pct'], round($fila['avance'], 6), "{$anio} {$op}");
                $this->assertEqualsWithDelta(100 - $fila['avance'], $fila['porAvanzar'], 1e-9);
            }
        }
    }

    public function test_kpis_consolidado_e_isci_de_2026(): void
    {
        $d = $this->dashboard();

        $this->assertSame([228, 160, 56, 12], array_column($d->kpis, 'n'));
        $this->assertSame([[54, 39, 67, 160], [36, 11, 9, 56], [3, 7, 2, 12], [93, 57, 78, 228]], array_map(fn ($f) => [$f['inicio'], $f['periodica'], $f['cese'], $f['total']], $d->consolidado['filas']));
        $this->assertSame(93, $d->isci['registros']);
        $this->assertSame('Cumple parcialmente: criterio específico 2', $d->isci['texto']);
        $this->assertSame('2026-10-14 03:00', $d->corte->format('Y-m-d H:i'));
        $this->assertTrue($d->unSoloCorte);
    }

    public function test_la_serie_mensual_cuadra_con_los_registros(): void
    {
        $d = $this->dashboard();
        $carga = CargasVigentes::deEntidad(1, [2026])[2026];

        foreach (['INICIO', 'PERIODICA', 'CESE'] as $op) {
            $esperado = CurrentEntidad::usar(1, fn () => Registro::where('carga_id', $carga->id)->where('oportunidad', $op)->whereNotNull('fecha_presentacion')->whereYear('fecha_presentacion', 2026)->count());
            $serie = $d->graficos['mensual'][$op];

            $this->assertSame($esperado, array_sum($serie['programado']), $op);
            $this->assertCount(12, $serie['labels']);
            foreach (range(0, 11) as $m) {
                $this->assertSame($serie['programado'][$m], $serie['presentado'][$m] + $serie['tardia'][$m]);
            }
        }
    }

    public function test_la_tendencia_tiene_un_punto_por_carga_del_ano(): void
    {
        $this->assertSame(['14/10'], $this->dashboard()->graficos['tendencia']['INICIO']['labels']);

        $this->importarDemo(2026, 11, 'corte_2026-10-23/contraloria_demo_2026.xlsx');
        $d = $this->dashboard();

        $this->assertSame(['14/10', '23/10'], $d->graficos['tendencia']['INICIO']['labels']);
        $this->assertSame(['14/10', '23/10'], $d->graficos['tendencia']['PERIODICA']['labels']);
        $this->assertFalse($d->unSoloCorte);
        $this->assertSame(244, $d->kpis[0]['n']); // el Dashboard usa la carga vigente (la de mayor mes)
    }

    public function test_programacion_anual_usa_doce_meses_y_no_duplica_estados_presentados(): void
    {
        $d = $this->dashboard();
        $serie = $d->graficos['programacionAnual'];
        $this->assertCount(12, $serie['labels']);
        foreach (['programado', 'presentado', 'tardia'] as $clave) {
            $this->assertCount(12, $serie[$clave]);
            foreach ($serie[$clave] as $n) $this->assertGreaterThanOrEqual(0, $n);
        }
        $this->assertLessThanOrEqual($d->kpis[1]['n'], array_sum($serie['presentado']));
        $this->assertLessThanOrEqual($d->kpis[2]['n'], array_sum($serie['tardia']));
    }

    public function test_ano_sin_carga_todo_en_cero_y_otra_entidad_no_se_mezcla(): void
    {
        $this->assertSame([0, 0, 0, 0], array_column($this->dashboard(2026, 2)->kpis, 'n'));
        $this->assertNull($this->dashboard(2026, 2)->observatorio['total']);
        $this->assertNull($this->dashboard(2026, 2)->corte);
        $this->assertSame('Sin datos', $this->dashboard(2026, 2)->isci['texto']);
        $this->assertSame(0, $this->dashboard(2026, 2)->isci['registros']);
    }

    public function test_anio_no_habilitado_o_nulo_usa_el_mas_reciente_con_carga(): void
    {
        $this->assertSame(2026, $this->dashboard(1999)->anio);
        $this->assertSame(2026, app(DashboardService::class)->build(1, null)->anio);
        $this->assertSame([2024, 2025, 2026], $this->dashboard()->anios);
    }
}
