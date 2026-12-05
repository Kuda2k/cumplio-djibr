<?php

namespace Tests\Unit;

use App\Djibr\Panel\BarrasEstado;
use App\Djibr\Panel\EstadoResumenVM;
use PHPUnit\Framework\TestCase;

class BarrasEstadoTest extends TestCase
{
    public function test_largos_91_32_7_del_escenario_2026(): void
    {
        $filas = BarrasEstado::filas(new EstadoResumenVM([
            'PRESENTADO' => 160, 'PRESENTACION_TARDIA' => 56, 'NO_PRESENTADO' => 12,
        ]));

        $this->assertSame(['PRESENTADO', 'PRESENTACION_TARDIA', 'NO_PRESENTADO'], array_column($filas, 'estado'));
        $this->assertSame([91, 32, 7], array_column($filas, 'largo'));
        $this->assertSame([160, 56, 12], array_column($filas, 'n'));
        $this->assertSame([183, 221, 259], array_column($filas, 'centro'));
    }

    public function test_minimo_4_px_si_hay_registros(): void
    {
        $this->assertSame(4, BarrasEstado::largo(1, 1000));
        $this->assertSame(0, BarrasEstado::largo(0, 1000));
        $this->assertSame(91, BarrasEstado::largo(1000, 1000));
    }

    public function test_sin_maximo_no_hay_barras(): void
    {
        $filas = BarrasEstado::filas(new EstadoResumenVM([]));

        $this->assertSame([0, 0, 0], array_column($filas, 'largo'));
    }
}
