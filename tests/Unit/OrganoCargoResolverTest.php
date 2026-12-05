<?php

namespace Tests\Unit;

use App\Djibr\Reportes\OrganoCargoResolver;
use PHPUnit\Framework\TestCase;

/** El Excel de Reporte de Cumplimiento no trae el órgano: «—» y el cargo entre paréntesis (PLAN §17). */
class OrganoCargoResolverTest extends TestCase
{
    public function test_organo_vacio_y_cargo_entre_parentesis(): void
    {
        $this->assertSame(['organo' => '—', 'cargo' => '(GERENTE DEMO)'], (new OrganoCargoResolver)->resolver('GERENTE DEMO'));
    }

    public function test_sin_cargo(): void
    {
        $this->assertSame('(—)', (new OrganoCargoResolver)->resolver(null)['cargo']);
        $this->assertSame('(—)', (new OrganoCargoResolver)->resolver('  ')['cargo']);
    }
}
