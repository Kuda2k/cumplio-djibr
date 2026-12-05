<?php

namespace Tests\Unit;

use App\Djibr\Calc\Catalogos;
use App\Djibr\Calc\Estado;
use App\Djibr\Calc\Oportunidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CatalogosTest extends TestCase
{
    public function test_norm(): void
    {
        $this->assertSame('PRESENTACION TARDIA', Catalogos::norm('  Presentación   TARDÍA '));
        $this->assertSame('ANO PRESUPUESTAL', Catalogos::norm('AÑO PRESUPUESTAL'));
        $this->assertSame('DIAS DE PRESENTACION', Catalogos::norm('DÍAS DE PRESENTACIÓN'));
        $this->assertSame('', Catalogos::norm(null));
        $this->assertSame('', Catalogos::norm("  \t "));
    }

    /** @return array<string, array{string, Estado}> */
    public static function estados(): array
    {
        return [
            'PRESENTADO' => ['PRESENTADO', Estado::PRESENTADO],
            'tardía con tilde' => ['Presentación Tardía', Estado::PRESENTACION_TARDIA],
            'NO PRESENTADO' => ['NO PRESENTADO', Estado::NO_PRESENTADO],
            'ENVIADO POR PRESENTAR' => ['ENVIADO POR PRESENTAR', Estado::ENVIADO_POR_PRESENTAR],
            'ENVIADO POR PRESENTAR CGR' => ['ENVIADO POR PRESENTAR CGR', Estado::ENVIADO_POR_PRESENTAR],
            'PENDIENTE' => ['pendiente', Estado::PENDIENTE],
            'OBSERVADO' => ['Observado', Estado::OBSERVADO],
        ];
    }

    #[DataProvider('estados')]
    public function test_estados(string $texto, Estado $esperado): void
    {
        $this->assertSame($esperado, Catalogos::estado($texto));
    }

    public function test_estado_desconocido(): void
    {
        $this->assertNull(Catalogos::estado('ESTADO RARO'));
        $this->assertNull(Catalogos::estado(''));
        $this->assertNull(Catalogos::estado(null));
    }

    /** @return array<string, array{string, Oportunidad}> */
    public static function oportunidades(): array
    {
        return [
            'AL INICIO' => ['AL INICIO', Oportunidad::INICIO],
            'INICIO' => ['inicio', Oportunidad::INICIO],
            'PERIODICA' => ['PERIODICA', Oportunidad::PERIODICA],
            'PERIÓDICO' => ['Periódico', Oportunidad::PERIODICA],
            'AL CESAR' => ['AL CESAR', Oportunidad::CESE],
            'AL CESE' => ['AL CESE', Oportunidad::CESE],
            'CESE' => ['CESE', Oportunidad::CESE],
            'CESAR' => ['cesar', Oportunidad::CESE],
        ];
    }

    #[DataProvider('oportunidades')]
    public function test_oportunidades(string $texto, Oportunidad $esperada): void
    {
        $this->assertSame($esperada, Catalogos::oportunidad($texto));
    }

    public function test_oportunidad_desconocida(): void
    {
        $this->assertNull(Catalogos::oportunidad('OTRA'));
        $this->assertNull(Catalogos::oportunidad(null));
    }
}
