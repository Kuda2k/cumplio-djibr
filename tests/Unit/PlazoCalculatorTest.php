<?php

namespace Tests\Unit;

use App\Djibr\Calc\CalendarioHabil;
use App\Djibr\Calc\PlazoCalculator;
use App\Models\Registro;
use Carbon\CarbonImmutable;
use Tests\TestCase;

/** PLAN §6.4 y §6.5, con la fecha de referencia del escenario demo (14/10/2026). */
class PlazoCalculatorTest extends TestCase
{
    private function calculadora(): PlazoCalculator
    {
        $lineas = file(base_path('referencia/feriados_seed.csv'), FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);

        return new PlazoCalculator(new CalendarioHabil(array_map(fn ($l) => explode(',', $l)[0], array_slice($lineas, 1))));
    }

    private function registro(string $oportunidad, string $estado, ?string $inicio, ?string $cese = null): Registro
    {
        return new Registro(['oportunidad' => $oportunidad, 'estado' => $estado, 'fecha_inicio' => $inicio, 'fecha_cese' => $cese]);
    }

    private function ref(string $ymd = '2026-10-14'): CarbonImmutable
    {
        return CarbonImmutable::parse($ymd);
    }

    public function test_inicio_04_09_2026_vence_el_25_09_y_tiene_12_dias_de_retraso(): void
    {
        $d = $this->calculadora()->dias($this->registro('INICIO', 'NO_PRESENTADO', '2026-09-04'), $this->ref(), 2026);

        $this->assertSame('2026-09-25', $d->plazo->toDateString());
        $this->assertNull($d->restantes);
        $this->assertSame(-12, $d->retraso);
    }

    public function test_periodica_con_inicio_01_09_1997_vence_el_22_09_y_tiene_15_dias_de_retraso(): void
    {
        $d = $this->calculadora()->dias($this->registro('PERIODICA', 'NO_PRESENTADO', '1997-09-01'), $this->ref(), 2026);

        $this->assertSame('2026-09-22', $d->plazo->toDateString()); // aniversario en el año del bloque
        $this->assertNull($d->restantes);
        $this->assertSame(-15, $d->retraso);
    }

    public function test_cese_usa_la_fecha_de_cese(): void
    {
        $d = $this->calculadora()->dias($this->registro('CESE', 'NO_PRESENTADO', '2020-01-01', '2026-01-16'), $this->ref(), 2026);

        $this->assertSame('2026-02-06', $d->plazo->toDateString());
        $this->assertSame(-169, $d->retraso); // oráculo: networkdays(14/10, 06/02) = −170, +1
        $this->assertNull($d->restantes);
    }

    public function test_dias_restantes_positivos_cuando_el_plazo_aun_no_vence(): void
    {
        // Valores del oráculo: inicio 07/10/2026 → plazo 29/10/2026; al 14/10 quedan 12 días hábiles
        $d = $this->calculadora()->dias($this->registro('INICIO', 'NO_PRESENTADO', '2026-10-07'), $this->ref(), 2026);

        $this->assertSame('2026-10-29', $d->plazo->toDateString());
        $this->assertSame(12, $d->restantes);
        $this->assertNull($d->retraso);
    }

    public function test_si_el_plazo_vence_el_mismo_dia_de_la_referencia_queda_1_dia(): void
    {
        // inicio 22/09/2026 → plazo 14/10/2026 (= la referencia): networkdays = 1 → restantes 1
        $d = $this->calculadora()->dias($this->registro('INICIO', 'NO_PRESENTADO', '2026-09-22'), $this->ref(), 2026);

        $this->assertSame('2026-10-14', $d->plazo->toDateString());
        $this->assertSame(1, $d->restantes);
        $this->assertNull($d->retraso);
    }

    public function test_si_el_plazo_vencio_el_dia_habil_anterior_el_retraso_es_menos_1(): void
    {
        // inicio 21/09/2026 → plazo 13/10/2026: networkdays(14/10, 13/10) = −2 → retraso = −2 + 1 = −1
        $d = $this->calculadora()->dias($this->registro('INICIO', 'NO_PRESENTADO', '2026-09-21'), $this->ref(), 2026);

        $this->assertSame('2026-10-13', $d->plazo->toDateString());
        $this->assertNull($d->restantes);
        $this->assertSame(-1, $d->retraso);
    }

    public function test_los_presentados_no_tienen_dias(): void
    {
        foreach (['PRESENTADO', 'PRESENTACION_TARDIA'] as $estado) {
            $d = $this->calculadora()->dias($this->registro('INICIO', $estado, '2026-09-04'), $this->ref(), 2026);

            $this->assertSame('2026-09-25', $d->plazo->toDateString()); // el plazo sí se calcula
            $this->assertNull($d->restantes);
            $this->assertNull($d->retraso);
        }
    }

    public function test_una_fecha_base_posterior_a_la_referencia_no_tiene_dias(): void
    {
        $d = $this->calculadora()->dias($this->registro('INICIO', 'NO_PRESENTADO', '2026-10-20'), $this->ref(), 2026);

        $this->assertNull($d->restantes);
        $this->assertNull($d->retraso);
        $this->assertNotNull($d->plazo);
    }

    public function test_la_fecha_base_igual_a_la_referencia_tampoco(): void
    {
        $d = $this->calculadora()->dias($this->registro('INICIO', 'NO_PRESENTADO', '2026-10-14'), $this->ref(), 2026);

        $this->assertNull($d->restantes);
        $this->assertNull($d->retraso);
    }

    public function test_sin_fecha_base_no_hay_plazo(): void
    {
        $c = $this->calculadora();

        foreach ([['INICIO', null, null], ['CESE', '2020-01-01', null], ['PERIODICA', null, null]] as [$op, $inicio, $cese]) {
            $r = $this->registro($op, 'NO_PRESENTADO', $inicio, $cese);

            $this->assertNull($c->plazo($r, 2026));
            $d = $c->dias($r, $this->ref(), 2026);
            $this->assertSame([null, null, null], [$d->plazo, $d->restantes, $d->retraso]);
        }
    }

    public function test_periodica_con_inicio_un_29_de_febrero_usa_el_desborde_de_excel(): void
    {
        $c = $this->calculadora();
        $r = $this->registro('PERIODICA', 'NO_PRESENTADO', '2024-02-29');

        // 2026 no es bisiesto: el aniversario 29/02 pasa al 01/03/2026 y el plazo es 15 días hábiles después
        $this->assertSame('2026-03-20', $c->plazo($r, 2026)->toDateString());
        // 2028 sí: el 29/02/2028 existe
        $this->assertSame('2028-03-21', $c->plazo($r, 2028)->toDateString());
    }

    public function test_el_aniversario_depende_del_anio_del_bloque(): void
    {
        $c = $this->calculadora();
        $r = $this->registro('PERIODICA', 'NO_PRESENTADO', '1997-09-01');

        $this->assertSame('2026-09-22', $c->plazo($r, 2026)->toDateString());
        $this->assertSame('2025-09-22', $c->plazo($r, 2025)->toDateString());
    }

    public function test_pendiente_tambien_cuenta_como_no_presentado(): void
    {
        $d = $this->calculadora()->dias($this->registro('INICIO', 'PENDIENTE', '2026-09-04'), $this->ref(), 2026);

        $this->assertSame(-12, $d->retraso);
    }
}
