<?php

namespace Tests\Unit;

use App\Djibr\Calc\Estado;
use App\Djibr\Calc\IndicadorCalculator;
use PHPUnit\Framework\TestCase;

class IndicadorCalculatorTest extends TestCase
{
    private function calcular(array $conteos)
    {
        $estados = [];
        foreach ($conteos as $estado => $n) {
            $estados = array_merge($estados, array_fill(0, $n, $estado));
        }

        return (new IndicadorCalculator)->calcular($estados);
    }

    public function test_escenario_2026_inicio(): void
    {
        $i = $this->calcular(['PRESENTADO' => 54, 'PRESENTACION_TARDIA' => 36, 'NO_PRESENTADO' => 3]);

        $this->assertSame([54, 39], [$i->dentro, $i->fuera]);
        $this->assertEqualsWithDelta(58.064516, $i->pct, 0.0000005);
        $this->assertSame(58, $i->gauge);
    }

    public function test_escenario_2024_cese_es_15_y_no_75(): void
    {
        // PLAN §6.9: el Excel muestra 75 por un error; la app da 9/60 = 15 %
        $i = $this->calcular(['PRESENTADO' => 9, 'NO_PRESENTADO' => 3, 'PRESENTACION_TARDIA' => 48]);

        $this->assertSame([9, 51], [$i->dentro, $i->fuera]);
        $this->assertSame(15.0, $i->pct);
        $this->assertSame(15, $i->gauge);
    }

    public function test_enviado_por_presentar_cuenta_como_dentro_y_pendiente_como_fuera(): void
    {
        $i = $this->calcular(['PRESENTADO' => 1, 'ENVIADO_POR_PRESENTAR' => 1, 'PENDIENTE' => 1, 'PRESENTACION_TARDIA' => 1]);

        $this->assertSame([2, 2], [$i->dentro, $i->fuera]);
        $this->assertSame(50.0, $i->pct);
    }

    public function test_observado_no_entra_en_el_indicador(): void
    {
        $i = $this->calcular(['PRESENTADO' => 3, 'NO_PRESENTADO' => 1, 'OBSERVADO' => 10]);

        $this->assertSame([3, 1], [$i->dentro, $i->fuera]);
        $this->assertSame(75.0, $i->pct);
        $this->assertSame(75, $i->gauge);
    }

    public function test_denominador_cero_es_sin_dato(): void
    {
        foreach ([[], ['OBSERVADO' => 5]] as $conteos) {
            $i = $this->calcular($conteos);

            $this->assertNull($i->pct);
            $this->assertNull($i->gauge);
            $this->assertSame([0, 0], [$i->dentro, $i->fuera]);
        }
    }

    public function test_el_gauge_redondea_half_up(): void
    {
        // 1/8 = 12,5 % → 13 (half-up, no el redondeo bancario de 12)
        $this->assertSame(13, $this->calcular(['PRESENTADO' => 1, 'NO_PRESENTADO' => 7])->gauge);
        // 3/8 = 37,5 % → 38
        $this->assertSame(38, $this->calcular(['PRESENTADO' => 3, 'NO_PRESENTADO' => 5])->gauge);
        // 2/3 = 66,67 % → 67; 1/3 = 33,33 % → 33
        $this->assertSame(67, $this->calcular(['PRESENTADO' => 2, 'NO_PRESENTADO' => 1])->gauge);
        $this->assertSame(33, $this->calcular(['PRESENTADO' => 1, 'NO_PRESENTADO' => 2])->gauge);
        // 0 % y 100 %
        $this->assertSame(0, $this->calcular(['NO_PRESENTADO' => 4])->gauge);
        $this->assertSame(100, $this->calcular(['PRESENTADO' => 4])->gauge);
    }

    public function test_acepta_enums_y_conteos(): void
    {
        $c = new IndicadorCalculator;

        $this->assertSame(50.0, $c->calcular([Estado::PRESENTADO, Estado::NO_PRESENTADO])->pct);
        $this->assertSame(50.0, $c->desdeConteos(['PRESENTADO' => 5, 'NO_PRESENTADO' => 5])->pct);
        $this->assertSame(100.0, $c->desdeConteos(['PRESENTADO' => 5, 'DESCONOCIDO' => 9])->pct);
    }
}
