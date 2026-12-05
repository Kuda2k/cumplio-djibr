<?php

namespace Tests\Unit;

use App\Djibr\Support\Numero;
use PHPUnit\Framework\TestCase;

class NumeroTest extends TestCase
{
    public function test_miles_con_coma(): void
    {
        $this->assertSame('1,300', Numero::miles(1300));
        $this->assertSame('724', Numero::miles(724));
        $this->assertSame('0', Numero::miles(0));
        $this->assertSame('1,234,567', Numero::miles(1234567));
    }

    public function test_decimal_con_coma(): void
    {
        $this->assertSame('58,1', Numero::decimal(58.064516));
        $this->assertSame('70,67', Numero::decimal(70.667037, 2));
        $this->assertSame('100,0', Numero::decimal(100.0));
    }

    public function test_porcentaje(): void
    {
        $this->assertSame('58,1 %', Numero::porcentaje(58.064516));
        $this->assertSame('—', Numero::porcentaje(null));
    }
}
