<?php

namespace Tests\Golden;

use App\Djibr\Calc\CalendarioHabil;
use App\Djibr\Calc\CargasVigentes;
use App\Djibr\Calc\IndicadorCalculator;
use App\Djibr\Calc\IsciQuery;
use App\Djibr\Calc\Oportunidad;
use App\Djibr\Calc\PlazoCalculator;
use App\Djibr\Calc\PreventivoQuery;
use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Import\CargaImporter;
use App\Djibr\Panel\PanelService;
use App\Models\Entidad;
use App\Models\Registro;
use Database\Seeders\FeriadosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\UsaFixtures;
use Tests\TestCase;

/**
 * PLAN §13.2: los números de la app contra referencia/fixtures/esperados.json (generado por el oráculo Python),
 * con años habilitados 2024-2026 y el importador REAL. Cero tolerancia.
 *
 * Si algo no cuadra: se imprime el detalle por DNI en PHP y en el oráculo y se compara. Nunca se toca esperados.json,
 * el oráculo ni la prueba para que pase (los DNI de los fixtures, 9xxxxxxx, son ficticios).
 */
class GoldenPanelTest extends TestCase
{
    use RefreshDatabase;
    use UsaFixtures;

    private const ENTIDAD = 1;

    /** @return array<string, array{string, array<int, array{int, string}>}> clave de esperados.json y (año → mes, fixture) */
    public static function escenarios(): array
    {
        $comun = [2024 => [12, 'escenario_png/contraloria_demo_2024.xlsx'], 2025 => [12, 'escenario_png/contraloria_demo_2025.xlsx']];

        return [
            'escenario_png' => ['escenario_png', $comun + [2026 => [10, 'escenario_png/contraloria_demo_2026.xlsx']]],
            'corte 23/10/2026' => ['escenario_corte_2026_10_23', $comun + [2026 => [10, 'corte_2026-10-23/contraloria_demo_2026.xlsx']]],
        ];
    }

    /** @return array<string, mixed> el escenario de esperados.json */
    private function preparar(string $clave, array $cargas): array
    {
        Storage::fake('local');
        $this->seed(FeriadosSeeder::class); // los 55 feriados de la hoja Calendario: sin ellos los plazos no cuadran
        $contexto = ContextoDemo::contexto();
        Entidad::create(['id' => self::ENTIDAD, 'nombre' => 'Municipalidad Demo de Prueba', 'anios_habilitados' => [2024, 2025, 2026]]);

        foreach ($cargas as $anio => [$mes, $fixture]) {
            app(CargaImporter::class)->importar(self::ENTIDAD, $anio, $mes, $this->subido($this->fixture($fixture)), $contexto, false);
        }

        return $this->esperados()[$clave];
    }

    // ---- (a) PanelService::build(1, 2026, 10) ----

    #[DataProvider('escenarios')]
    public function test_a_panel_vm_igual_a_esperados(string $clave, array $cargas): void
    {
        $esperado = $this->preparar($clave, $cargas);

        $panel = app(PanelService::class)->build(self::ENTIDAD, $esperado['anio_seleccionado'], $esperado['mes_seleccionado']);

        $this->assertSame($esperado['anios_habilitados'], $panel->anios);
        $this->assertSame($esperado['badge_data_total_registros'], $panel->totalRegistros, 'badge del ícono Data');
        $this->assertEquals($esperado['djibr_por_estado_anio_seleccionado'], $panel->porEstado->conteos, 'DJIBR por estado');

        foreach ($panel->bloques as $bloque) {
            $b = $esperado['bloques'][$bloque->anio];

            $this->assertSame($b['total'], $bloque->total, "{$bloque->anio} total");
            $this->assertSame($b['titulo'], "{$bloque->anio} ({$bloque->total})", "{$bloque->anio} título");

            foreach ($bloque->filas as $fila) {
                $e = $b['filas'][$fila->op->value];
                $valores = [];
                foreach ($fila->botones as $boton) {
                    $valores[$boton->tipo] = $boton->valor;
                }
                $donde = "{$bloque->anio} {$fila->op->value}";

                $this->assertSame((string) $e['monitoreo'], $valores['monitoreo'], "{$donde} Monitoreo");
                $this->assertSame((string) $e['correctivo'], $valores['correctivo'], "{$donde} Correctivo");
                $this->assertSame($e['gauge'], $fila->gauge, "{$donde} gauge");

                if ($fila->op === Oportunidad::PERIODICA) {
                    $this->assertSame((string) $e['preventivo'], $valores['preventivo'], "{$donde} Preventivo");
                }
            }
        }
    }

    // ---- (b) IndicadorCalculator y Observatorio ----

    #[DataProvider('escenarios')]
    public function test_b_indicador_y_observatorio(string $clave, array $cargas): void
    {
        $esperado = $this->preparar($clave, $cargas);
        $vigentes = CargasVigentes::deEntidad(self::ENTIDAD, [2024, 2025, 2026]);
        $calculadora = new IndicadorCalculator;

        foreach ($esperado['bloques'] as $anio => $bloque) {
            $porcentajes = [];

            foreach ($bloque['filas'] as $op => $e) {
                $estados = CurrentEntidad::usar(self::ENTIDAD, fn () => Registro::where('carga_id', $vigentes[$anio]->id)->where('oportunidad', $op)->get()->map->estado->all());
                $i = $calculadora->calcular($estados);
                $donde = "{$anio} {$op}";

                $this->assertSame($e['indicador_dentro'], $i->dentro, "{$donde} dentro");
                $this->assertSame($e['indicador_fuera'], $i->fuera, "{$donde} fuera");
                $this->assertSame($e['indicador_pct'], round($i->pct, 6), "{$donde} indicador_pct");
                $this->assertSame($e['gauge'], $i->gauge, "{$donde} gauge");
                $this->assertEquals($e['estados'], array_count_values(array_map(fn ($s) => $s->value, $estados)), "{$donde} estados");

                $porcentajes[$op] = $i->pct;
            }

            $observatorio = 0.34 * $porcentajes['INICIO'] + 0.33 * $porcentajes['PERIODICA'] + 0.33 * $porcentajes['CESE'];
            $this->assertSame($bloque['observatorio_pct'], round($observatorio, 6), "{$anio} Observatorio");
        }
    }

    // ---- (c) IsciQuery ----

    #[DataProvider('escenarios')]
    public function test_c_isci_p13(string $clave, array $cargas): void
    {
        $esperado = $this->preparar($clave, $cargas);
        $isci = app(IsciQuery::class);

        foreach ($esperado['bloques'] as $anio => $bloque) {
            $this->assertSame($bloque['filas']['INICIO']['isci_p13_registros'], $isci->cantidad(self::ENTIDAD, $anio), "{$anio} ISCI P.13");
        }
    }

    // ---- (d) detalle de Correctivo y de Preventivo, como multiconjuntos (sin depender del orden) ----

    /** Multiconjunto comparable: tuplas serializadas y ordenadas. */
    private function multiconjunto(array $tuplas): array
    {
        $texto = array_map(fn ($t) => json_encode($t, JSON_UNESCAPED_UNICODE), $tuplas);
        sort($texto);

        return $texto;
    }

    #[DataProvider('escenarios')]
    public function test_d_detalle_de_correctivo_por_dni(string $clave, array $cargas): void
    {
        $esperado = $this->preparar($clave, $cargas);
        $vigentes = CargasVigentes::deEntidad(self::ENTIDAD, [2024, 2025, 2026]);
        $plazos = new PlazoCalculator(CalendarioHabil::paraEntidad(self::ENTIDAD));

        foreach ($esperado['bloques'] as $anio => $bloque) {
            $carga = $vigentes[$anio];
            $ref = $carga->fecha_corte->startOfDay();
            $this->assertSame($bloque['fecha_referencia'], $ref->toDateString(), "{$anio} fecha de referencia = fecha de corte");

            foreach ($bloque['filas'] as $op => $e) {
                $registros = CurrentEntidad::usar(self::ENTIDAD, fn () => Registro::where('carga_id', $carga->id)->where('oportunidad', $op)->get()->filter(fn ($r) => $r->estado->esCorrectivo()));

                $obtenido = $registros->map(function (Registro $r) use ($plazos, $ref, $anio) {
                    $d = $plazos->dias($r, $ref, $anio);

                    return [$r->dni, $d->plazo?->toDateString(), $d->restantes, $d->retraso];
                })->all();
                $dorado = array_map(fn ($t) => [$t['dni'], $t['plazo'], $t['restantes'], $t['retraso']], $e['correctivo_detalle']);

                $this->assertSame($e['correctivo'], count($obtenido), "{$anio} {$op} cantidad de correctivos");
                $this->assertSame($this->multiconjunto($dorado), $this->multiconjunto($obtenido), "{$anio} {$op} detalle de Correctivo (dni, plazo, restantes, retraso)");
            }
        }
    }

    #[DataProvider('escenarios')]
    public function test_d_detalle_de_preventivo_por_dni(string $clave, array $cargas): void
    {
        $esperado = $this->preparar($clave, $cargas);
        $preventivo = app(PreventivoQuery::class);

        foreach ($esperado['bloques'] as $anio => $bloque) {
            $e = $bloque['filas']['PERIODICA'];

            $obtenido = $preventivo->personas(self::ENTIDAD, $anio, $esperado['mes_seleccionado'])
                ->map(fn ($p) => [$p->dni, $p->fechaInicio->toDateString(), $p->cumple->toDateString(), $p->plazoMaximo->toDateString()])->all();
            $dorado = array_map(fn ($t) => [$t['dni'], $t['fecha_inicio'], $t['cumple'], $t['plazo_maximo']], $e['preventivo_detalle']);

            $this->assertSame($e['preventivo'], count($obtenido), "{$anio} cantidad de Preventivo");
            $this->assertSame($this->multiconjunto($dorado), $this->multiconjunto($obtenido), "{$anio} detalle de Preventivo (dni, fecha_inicio, cumple, plazo_maximo)");
        }
    }
}
