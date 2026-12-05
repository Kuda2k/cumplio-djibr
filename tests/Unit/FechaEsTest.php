<?php

namespace Tests\Unit;

use App\Djibr\Support\FechaEs;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class FechaEsTest extends TestCase
{
    public function test_fecha_larga(): void
    {
        $this->assertSame('vie, 23.Oct.2026', FechaEs::larga(new DateTimeImmutable('2026-10-23')));
        $this->assertSame('mar, 01.Set.2026', FechaEs::larga(new DateTimeImmutable('2026-09-01')));
        $this->assertSame('jue, 15.Oct.2026', FechaEs::larga(new DateTimeImmutable('2026-10-15')));
        $this->assertSame('dom, 01.Feb.2026', FechaEs::larga(new DateTimeImmutable('2026-02-01')));
    }

    public function test_todos_los_dias_y_meses_abreviados(): void
    {
        $dias = ['lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'];
        foreach ($dias as $i => $dia) {
            $fecha = (new DateTimeImmutable('2026-10-12'))->modify("+{$i} days"); // 12/10/2026 es lunes
            $this->assertStringStartsWith($dia.',', FechaEs::larga($fecha));
        }

        $meses = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Set', 'Oct', 'Nov', 'Dic'];
        foreach ($meses as $i => $mes) {
            $this->assertSame($mes, FechaEs::mesCorto($i + 1));
        }
    }

    public function test_fecha_corta_y_vacio(): void
    {
        $this->assertSame('23/10/2026', FechaEs::corta(new DateTimeImmutable('2026-10-23 03:00')));
        $this->assertSame('-', FechaEs::corta(null));
        $this->assertSame('23/10/2026 03:00', FechaEs::cortaConHora(new DateTimeImmutable('2026-10-23 03:00')));
        $this->assertSame('-', FechaEs::cortaConHora(null));
    }

    public function test_nombres_de_mes_en_peru(): void
    {
        $this->assertSame('Setiembre', FechaEs::mes(9));
        $this->assertSame('Enero', FechaEs::mes(1));
        $this->assertSame('', FechaEs::mes(13));
        $this->assertCount(12, FechaEs::MESES);
    }

    public function test_dia_de_la_semana(): void
    {
        $this->assertSame('viernes', FechaEs::dia(new DateTimeImmutable('2026-10-23')));
        $this->assertSame('miércoles', FechaEs::dia(new DateTimeImmutable('2026-10-14')));
        $this->assertSame('sábado', FechaEs::dia(new DateTimeImmutable('2026-10-24')));
    }
}
