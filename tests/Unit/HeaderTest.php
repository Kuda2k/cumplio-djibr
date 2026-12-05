<?php

namespace Tests\Unit;

use App\View\Components\Djibr\Header;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HeaderTest extends TestCase
{
    /** @return array<string, array{string, string}> */
    public static function iniciales(): array
    {
        return [
            'dos palabras' => ['Usuario Demo', 'UD'],
            'solo las dos primeras' => ['maría elena quispe rojas', 'ME'],
            'una palabra' => ['Lucía', 'L'],
            'espacios de sobra' => ['  ana   ruiz ', 'AR'],
            'vacío' => ['', 'U'],
            'solo espacios' => ['   ', 'U'],
            'tilde' => ['Álvaro Ñuñez', 'ÁÑ'],
        ];
    }

    #[DataProvider('iniciales')]
    public function test_iniciales_del_avatar(string $nombre, string $esperado): void
    {
        $this->assertSame($esperado, Header::calcularIniciales($nombre));
    }

    public function test_perfil_en_formato_titulo(): void
    {
        $this->assertSame('Operador', Header::enFormatoTitulo('OPERADOR'));
        $this->assertSame('Funcionario Responsable', Header::enFormatoTitulo('FUNCIONARIO_RESPONSABLE'));
        $this->assertNull(Header::enFormatoTitulo(null));
    }
}
