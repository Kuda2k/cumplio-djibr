<?php

namespace Tests\Unit;

use App\Djibr\Core\SiglasEntidad;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SiglasEntidadTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function casos(): array
    {
        return [
            'ejemplo del PLAN §8.4' => ['Municipalidad de Santa Sofía', 'MSS'],
            'entidad demo' => ['Municipalidad Demo de Prueba', 'MDP'],
            'ignora conectores y, del, la' => ['Ministerio de Economía y Finanzas', 'MEF'],
            'conectores en mayúsculas' => ['Gobierno Regional DE LA Libertad', 'GRL'],
            'espacios de sobra' => ['  Municipalidad   Distrital  de  Lince ', 'MDL'],
            'minúsculas y tilde inicial' => ['superintendencia nacional de Áreas', 'SNÁ'],
            'ignora signos al inicio' => ['(UGEL) Sur', 'US'],
            'vacío' => ['', ''],
            'solo conectores' => ['de la y', ''],
        ];
    }

    #[DataProvider('casos')]
    public function test_calcula_las_siglas(string $nombre, string $esperado): void
    {
        $this->assertSame($esperado, SiglasEntidad::calcular($nombre));
    }
}
