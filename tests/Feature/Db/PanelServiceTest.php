<?php

namespace Tests\Feature\Db;

use App\Djibr\Calc\Oportunidad;
use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CoreContext;
use App\Djibr\Import\CargaImporter;
use App\Djibr\Panel\PanelService;
use App\Djibr\Panel\PanelVM;
use Carbon\CarbonImmutable;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Support\CreaDatos;
use Tests\Support\UsaFixtures;
use Tests\TestCase;

/** PanelService con cargas reales importadas de los fixtures (las doradas están en tests/Golden). */
class PanelServiceTest extends TestCase
{
    use CreaDatos;
    use RefreshDatabase;
    use UsaFixtures;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seed(FeriadosSeeder::class);
    }

    protected function tearDown(): void
    {
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    private function importar(int $anio, int $mes, string $fixture, int $entidad = 1, bool $reemplazar = false): void
    {
        $ctx = new CoreContext($entidad, $entidad, 1, time() + 60, 'x', ContextoDemo::ctx());
        app(CargaImporter::class)->importar($entidad, $anio, $mes, $this->subido($this->fixture($fixture)), $ctx, $reemplazar);
    }

    private function demo(): void
    {
        $this->artisan('djibr:demo')->assertExitCode(0);
    }

    private function panel(int $anio = 2026, int $mes = 10, int $entidad = 1): PanelVM
    {
        return app(PanelService::class)->build($entidad, $anio, $mes);
    }

    /** @return array<string, string> */
    private function botones(PanelVM $p, int $anio, Oportunidad $op): array
    {
        $bloque = collect($p->bloques)->firstWhere('anio', $anio);
        $fila = collect($bloque->filas)->firstWhere('op', $op);

        return collect($fila->botones)->mapWithKeys(fn ($b) => [$b->tipo => $b->valor])->all();
    }

    public function test_los_valores_del_plan_6_10(): void
    {
        $this->demo();
        $p = $this->panel();

        $this->assertSame([2024, 2025, 2026], $p->anios);
        $this->assertSame(['2024 (209)', '2025 (287)', '2026 (228)'], array_map(fn ($b) => "{$b->anio} ({$b->total})", $p->bloques));
        $this->assertSame(['monitoreo' => '61', 'correctivo' => '0'], $this->botones($p, 2024, Oportunidad::INICIO));
        $this->assertSame(['monitoreo' => '74', 'preventivo' => '2', 'correctivo' => '1'], $this->botones($p, 2025, Oportunidad::PERIODICA));
        $this->assertSame(['monitoreo' => '78', 'correctivo' => '2'], $this->botones($p, 2026, Oportunidad::CESE));
        $this->assertSame(724, $p->totalRegistros);
        $this->assertSame([15, 54, 58], array_map(fn ($b) => $b->filas[0]->gauge, $p->bloques)); // Inicio
        $this->assertSame(15, $p->bloques[0]->filas[2]->gauge); // 2024 Cese: 15 y no 75 (PLAN §6.9)
        $this->assertSame('2026-10-14 03:00', $p->bloques[2]->fechaCorte);
    }

    public function test_el_gauge_y_el_pct_salen_del_calculador(): void
    {
        $this->demo();

        $fila = $this->panel()->bloques[2]->filas[0];

        $this->assertSame(58, $fila->gauge);
        $this->assertEqualsWithDelta(58.064516, $fila->pct, 0.0000005);
    }

    public function test_sin_cargas_todo_vacio_con_botones_deshabilitados(): void
    {
        $p = $this->panel();

        $this->assertSame([2024, 2025, 2026], $p->anios); // años por defecto (DJIBR_ANIOS_DEFECTO)
        $this->assertSame(0, $p->totalRegistros);
        $this->assertSame(0, $p->porEstado->total());

        foreach ($p->bloques as $bloque) {
            $this->assertTrue($bloque->sinCarga);
            $this->assertSame([0, null], [$bloque->total, $bloque->fechaCorte]);

            foreach ($bloque->filas as $fila) {
                $this->assertNull($fila->gauge);
                $this->assertNull($fila->pct);
                foreach ($fila->botones as $boton) {
                    $this->assertNull($boton->href, 'sin carga el botón no tiene enlace');
                    $this->assertSame($boton->tipo === 'isci' ? 'P.13' : '0', $boton->valor);
                }
            }
        }
    }

    public function test_un_ano_sin_carga_solo_vacia_ese_bloque(): void
    {
        $this->importar(2024, 12, 'escenario_png/contraloria_demo_2024.xlsx');
        $this->importar(2026, 10, 'escenario_png/contraloria_demo_2026.xlsx');

        $p = $this->panel();

        $this->assertSame([false, true, false], array_map(fn ($b) => $b->sinCarga, $p->bloques));
        $this->assertSame(209 + 228, $p->totalRegistros);
        $this->assertSame('/reportes/2026/inicio-monitoreo.pdf', $p->bloques[2]->filas[0]->botones[0]->href);
    }

    public function test_se_usa_la_carga_de_mayor_mes_y_su_fecha_de_corte(): void
    {
        $this->importar(2026, 9, 'escenario_png/contraloria_demo_2026.xlsx');       // 228 registros, corte 14/10
        $this->importar(2026, 11, 'corte_2026-10-23/contraloria_demo_2026.xlsx');   // 244 registros, corte 23/10
        $this->importar(2026, 10, 'escenario_png/contraloria_demo_2026.xlsx');      // octubre: no es la mayor

        $p = $this->panel();

        $this->assertSame(244, $p->bloques[2]->total);
        $this->assertSame('2026-10-23 03:00', $p->bloques[2]->fechaCorte);
        $this->assertSame(244, $p->totalRegistros); // el badge tampoco suma las otras cargas
        $this->assertSame(244, $p->porEstado->total());
    }

    public function test_las_cargas_de_anios_no_habilitados_se_ignoran(): void
    {
        $this->demo();
        $this->carga(1, 2027, 3, ['total_registros' => 999]); // 2027 no está habilitado

        $p = $this->panel();

        $this->assertSame([2024, 2025, 2026], $p->anios);
        $this->assertSame(724, $p->totalRegistros);
    }

    public function test_otra_entidad_no_suma(): void
    {
        $this->demo();
        $this->importar(2026, 10, 'escenario_png/contraloria_demo_2026.xlsx', entidad: 2);

        $this->assertSame(724, $this->panel(2026, 10, 1)->totalRegistros);
        $dos = $this->panel(2026, 10, 2);
        $this->assertSame(228, $dos->totalRegistros);
        $this->assertSame([true, true, false], array_map(fn ($b) => $b->sinCarga, $dos->bloques));
    }

    public function test_con_mas_de_5_anios_habilitados_muestra_los_5_mas_recientes_y_el_badge_suma_todos(): void
    {
        $this->entidad(1)->update(['anios_habilitados' => range(2020, 2026)]);
        foreach ([2020, 2021, 2022, 2023, 2024, 2025, 2026] as $anio) {
            $this->importar($anio, 12, "escenario_png/contraloria_demo_{$anio}.xlsx");
        }

        $p = $this->panel();

        $this->assertSame([2022, 2023, 2024, 2025, 2026], $p->anios);
        $this->assertCount(5, $p->bloques);
        $this->assertSame(17 + 204 + 166 + 189 + 209 + 287 + 228, $p->totalRegistros);
        $this->assertSame(0.654, $p->zoomBloques()); // 1151 / (354 × 4 + 344)
    }

    public function test_isci_solo_desde_2025_y_los_enlaces(): void
    {
        $this->demo();
        $p = $this->panel(2026, 3);

        $tipos = fn (int $anio, Oportunidad $op) => array_map(fn ($b) => $b->tipo, collect($p->bloques)->firstWhere('anio', $anio)->filas[array_search($op, Oportunidad::cases(), true)]->botones);

        $this->assertSame(['monitoreo', 'correctivo'], $tipos(2024, Oportunidad::INICIO));
        $this->assertSame(['monitoreo', 'isci', 'correctivo'], $tipos(2025, Oportunidad::INICIO));
        $this->assertSame(['monitoreo', 'preventivo', 'correctivo'], $tipos(2026, Oportunidad::PERIODICA));
        $this->assertSame('/reportes/2026/periodica-preventivo.pdf?mes=3', $p->bloques[2]->filas[1]->botones[1]->href);
        $this->assertSame('/reportes/2025/inicio-isci.pdf', $p->bloques[1]->filas[0]->botones[1]->href);
    }

    public function test_el_preventivo_cambia_con_el_mes_del_selector(): void
    {
        $this->demo();

        $octubre = $this->botones($this->panel(2026, 10), 2026, Oportunidad::PERIODICA)['preventivo'];
        $marzo = $this->botones($this->panel(2026, 3), 2026, Oportunidad::PERIODICA)['preventivo'];

        $this->assertSame('6', $octubre); // PLAN §6.10
        $this->assertNotSame($octubre, $marzo);
    }

    public function test_djibr_por_estado_del_ano_elegido(): void
    {
        $this->demo();

        $this->assertEquals(['PRESENTADO' => 160, 'PRESENTACION_TARDIA' => 56, 'NO_PRESENTADO' => 12], $this->panel(2026)->porEstado->conteos);
        $this->assertSame(287, $this->panel(2025)->porEstado->total());
        $this->assertSame(0, $this->panel(2023)->porEstado->total()); // un año sin carga
    }

    // ---- selección por defecto (§9.2) ----

    public function test_seleccion_por_defecto_es_el_ano_mas_reciente_con_carga_y_el_mes_actual(): void
    {
        $this->demo();
        CarbonImmutable::setTestNow('2026-10-29 10:00:00');

        $this->assertSame([2026, 10], app(PanelService::class)->seleccion(1));
    }

    public function test_si_no_es_el_ano_en_curso_el_mes_es_el_de_la_ultima_carga(): void
    {
        $this->demo();
        CarbonImmutable::setTestNow('2027-03-15 10:00:00');

        $this->assertSame([2026, 10], app(PanelService::class)->seleccion(1)); // 2026 con carga en octubre
        $this->assertSame([2025, 12], app(PanelService::class)->seleccion(1, 2025)); // 2025 con carga en diciembre
    }

    public function test_el_ano_mas_reciente_con_carga_no_el_mas_reciente_habilitado(): void
    {
        $this->importar(2025, 12, 'escenario_png/contraloria_demo_2025.xlsx');
        CarbonImmutable::setTestNow('2026-10-29 10:00:00');

        // 2026 está habilitado pero sin carga: gana 2025; como no es el año en curso, el mes es el de su carga
        $this->assertSame([2025, 12], app(PanelService::class)->seleccion(1));
    }

    public function test_sin_cargas_el_ano_mas_reciente_habilitado(): void
    {
        CarbonImmutable::setTestNow('2026-10-29 10:00:00');

        $this->assertSame([2026, 10], app(PanelService::class)->seleccion(1));
    }

    public function test_valores_pedidos_invalidos_vuelven_al_defecto(): void
    {
        $this->demo();
        CarbonImmutable::setTestNow('2026-10-29 10:00:00');
        $servicio = app(PanelService::class);

        $this->assertSame([2026, 10], $servicio->seleccion(1, 1999, 13));
        $this->assertSame([2025, 7], $servicio->seleccion(1, 2025, 7)); // los válidos se respetan
        $this->assertSame([2026, 1], $servicio->seleccion(1, null, 1));
    }

    // ---- entidad y permisos ----

    public function test_los_datos_de_la_entidad_salen_de_la_base_cuando_no_hay_sesion(): void
    {
        $this->demo();

        $e = $this->panel()->entidad;

        $this->assertSame('Municipalidad Demo de Prueba', $e->nombre);
        $this->assertSame('Titular Demo (Alcalde)', $e->titular);
        $this->assertSame('Operador Demo', $e->operador);
    }

    public function test_lo_que_trae_la_sesion_manda_sobre_lo_guardado(): void
    {
        $this->demo();
        $this->withSession(['djibr.ctx' => new CoreContext(1, 1, 1, time() + 60, 'x', ['entidad_nombre' => 'Nombre Nuevo', 'titular' => 'Otra Persona', 'titular_cargo' => 'Regidor', 'nivel_acceso_nombre' => 'NIVEL_3'])]);

        $p = $this->panel();

        $this->assertSame('Nombre Nuevo', $p->entidad->nombre);
        $this->assertSame('Otra Persona (Regidor)', $p->entidad->titular);
        $this->assertSame('Funcionario Demo (Gerente Municipal)', $p->entidad->funcionarioResponsable); // lo que no vino sale de la base
        $this->assertFalse($p->puede->operar);
        $this->assertTrue($p->puede->consultar);
    }

    public function test_una_entidad_sin_datos_muestra_rayas(): void
    {
        $e = $this->panel(2026, 10, 99)->entidad;

        $this->assertSame(['—', '—', '—', '—'], [$e->nombre, $e->titular, $e->funcionarioResponsable, $e->operador]);
    }
}
