<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\CoreContext;
use App\Djibr\Core\CurrentEntidad;
use App\Djibr\Core\SinEntidadActivaException;
use RuntimeException;
use Tests\TestCase;

class CurrentEntidadTest extends TestCase
{
    public function test_sin_entidad_lanza_excepcion_y_nunca_devuelve_todas(): void
    {
        $this->expectException(SinEntidadActivaException::class);

        CurrentEntidad::id();
    }

    public function test_hay_entidad(): void
    {
        $this->assertFalse(CurrentEntidad::hayEntidad());

        CurrentEntidad::fijar(5);
        $this->assertTrue(CurrentEntidad::hayEntidad());
    }

    public function test_fijar_y_limpiar(): void
    {
        CurrentEntidad::fijar(5);
        $this->assertSame(5, CurrentEntidad::id());

        CurrentEntidad::limpiar();
        $this->expectException(SinEntidadActivaException::class);
        CurrentEntidad::id();
    }

    public function test_usar_devuelve_el_resultado_y_restaura_la_anterior(): void
    {
        CurrentEntidad::fijar(1);

        $resultado = CurrentEntidad::usar(2, fn () => CurrentEntidad::id() * 10);

        $this->assertSame(20, $resultado);
        $this->assertSame(1, CurrentEntidad::id());
    }

    public function test_usar_restaura_aunque_lance(): void
    {
        CurrentEntidad::fijar(1);

        try {
            CurrentEntidad::usar(2, fn () => throw new RuntimeException('falló'));
        } catch (RuntimeException) {
        }

        $this->assertSame(1, CurrentEntidad::id());
    }

    public function test_usar_anidado(): void
    {
        $visto = [];
        CurrentEntidad::usar(1, function () use (&$visto) {
            $visto[] = CurrentEntidad::id();
            CurrentEntidad::usar(2, function () use (&$visto) {
                $visto[] = CurrentEntidad::id();
            });
            $visto[] = CurrentEntidad::id();
        });

        $this->assertSame([1, 2, 1], $visto);
        $this->assertFalse(CurrentEntidad::hayEntidad());
    }

    public function test_sale_de_la_sesion_djibr_ctx(): void
    {
        $this->withSession(['djibr.ctx' => new CoreContext(10, 7, 1, time() + 60, 'x', [])]);

        $this->assertSame(7, CurrentEntidad::id());
    }

    public function test_un_ctx_invalido_en_sesion_no_cuenta(): void
    {
        $this->withSession(['djibr.ctx' => ['entidad_id' => 7]]); // no es un CoreContext

        $this->assertFalse(CurrentEntidad::hayEntidad());
    }

    public function test_el_estado_no_se_filtra_entre_pruebas(): void
    {
        $this->assertFalse(CurrentEntidad::hayEntidad());
    }
}
