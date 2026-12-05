<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\AniosHabilitadosResolver;
use App\Models\Entidad;
use Tests\TestCase;

class AniosHabilitadosResolverTest extends TestCase
{
    private function resolver(array $entidad = [], array $ctx = []): array
    {
        return (new AniosHabilitadosResolver)->resolver(new Entidad($entidad + ['nombre' => 'X']), $ctx);
    }

    public function test_por_defecto_usa_djibr_anios_defecto(): void
    {
        $this->assertSame([2024, 2025, 2026], $this->resolver());

        config(['djibr.anios_defecto' => '2022-2023']);
        $this->assertSame([2022, 2023], $this->resolver());
    }

    public function test_el_ctx_manda_sobre_todo(): void
    {
        $anios = $this->resolver(
            ['anios_habilitados' => [2020], 'modelo_operativo_nombre' => 'DJIBR 21-22 - X'],
            ['anios_habilitados' => [2026, 2024, '2025'], 'modelo_operativo_nombre' => 'DJIBR 23-24 - X'],
        );

        $this->assertSame([2024, 2025, 2026], $anios);
    }

    public function test_luego_el_override_de_la_entidad(): void
    {
        $this->assertSame([2020, 2021], $this->resolver(['anios_habilitados' => [2021, 2020], 'modelo_operativo_nombre' => 'DJIBR 23-26 - X']));
    }

    public function test_luego_el_rango_del_modelo_operativo(): void
    {
        $this->assertSame([2023, 2024, 2025, 2026], $this->resolver([], ['modelo_operativo_nombre' => 'DJIBR 23-26 - M.Valle']));
        $this->assertSame([2023, 2024], $this->resolver([], ['modelo_operativo' => 'DJIBR 2023 - 2024']));
        $this->assertSame([2022, 2023, 2024], $this->resolver(['modelo_operativo_nombre' => 'DJIBR 22-24 - X']));
    }

    public function test_maximo_7_anios_los_mas_recientes(): void
    {
        $anios = $this->resolver([], ['anios_habilitados' => range(2019, 2028)]);

        $this->assertSame(range(2022, 2028), $anios);
        $this->assertCount(AniosHabilitadosResolver::MAXIMO, $anios);
    }

    public function test_valores_invalidos_se_ignoran_y_se_sigue_la_cadena(): void
    {
        $this->assertSame([2024, 2025, 2026], $this->resolver([], ['anios_habilitados' => ['x', 1800, null]]));
        $this->assertSame([2024, 2025, 2026], $this->resolver([], ['anios_habilitados' => 'todos', 'modelo_operativo_nombre' => 'sin rango']));
        $this->assertSame([2024, 2025, 2026], $this->resolver([], ['modelo_operativo_nombre' => 'DJIBR 26-23 - al revés']));
    }
}
