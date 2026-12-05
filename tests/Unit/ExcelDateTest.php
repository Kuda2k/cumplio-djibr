<?php

namespace Tests\Unit;

use App\Djibr\Calc\ExcelDate;
use PHPUnit\Framework\TestCase;

class ExcelDateTest extends TestCase
{
    public function test_fecha_normal(): void
    {
        $this->assertSame('2026-09-04', ExcelDate::date(2026, 9, 4)->toDateString());
        $this->assertSame('2024-02-29', ExcelDate::date(2024, 2, 29)->toDateString()); // bisiesto
    }

    public function test_29_de_febrero_en_ano_no_bisiesto_pasa_al_1_de_marzo(): void
    {
        $this->assertSame('2026-03-01', ExcelDate::date(2026, 2, 29)->toDateString()); // PLAN §6.3
        $this->assertSame('2025-03-01', ExcelDate::date(2025, 2, 29)->toDateString());
    }

    public function test_desborde_de_otros_dias(): void
    {
        $this->assertSame('2026-03-02', ExcelDate::date(2026, 2, 30)->toDateString());
        $this->assertSame('2026-03-03', ExcelDate::date(2026, 2, 31)->toDateString());
        $this->assertSame('2026-05-01', ExcelDate::date(2026, 4, 31)->toDateString());
        $this->assertSame('2026-07-01', ExcelDate::date(2026, 6, 31)->toDateString());
    }

    public function test_diciembre_31_no_desborda(): void
    {
        $this->assertSame('2026-12-31', ExcelDate::date(2026, 12, 31)->toDateString());
    }
}
