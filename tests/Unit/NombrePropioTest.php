<?php

namespace Tests\Unit;

use App\Djibr\Support\NombrePropio;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NombrePropioTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function casos(): array
    {
        return [
            'con conectores' => ['MARTA ELENA DE LA ROCA SOTO', 'Marta Elena de la Roca Soto'],
            'respeta la Ñ' => ['JHON GUTIERREZ ÑIQUEN', 'Jhon Gutierrez Ñiquen'],
            'tildes' => ['ÁLVARO NÚÑEZ MUÑOZ', 'Álvaro Núñez Muñoz'],
            'del y los' => ['PATRICIA RODRIGUEZ DEL AGUILA', 'Patricia Rodriguez del Aguila'],
            'y y e' => ['MARIA Y JOSE E HIJOS', 'Maria y Jose e Hijos'],
            'un conector al inicio va con mayúscula' => ['DE LA CRUZ PEREZ', 'De la Cruz Perez'],
            'espacios de sobra' => ['  ana   ruiz  ', 'Ana Ruiz'],
            'ya en minúsculas' => ['juan perez', 'Juan Perez'],
            'guion' => ['ANA-MARIA LOPEZ', 'Ana-Maria Lopez'],
            'apóstrofo' => ["O'BRIEN SOTO", "O'Brien Soto"],
            'vacío' => ['', ''],
        ];
    }

    #[DataProvider('casos')]
    public function test_formatea_el_nombre(string $entrada, string $esperado): void
    {
        $this->assertSame($esperado, NombrePropio::formatear($entrada));
    }
}
