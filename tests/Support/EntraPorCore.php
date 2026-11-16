<?php

namespace Tests\Support;

use App\Dji\Core\CoreTicketFirmador;
use Illuminate\Testing\TestResponse;

/** Entrar a DJI como lo hace el navegador: ticket firmado → 302 → cookie `dji_session` en las peticiones siguientes. */
trait EntraPorCore
{
    /** @param array<string, mixed> $ctx */
    protected function ticketCore(array $ctx = [], int $entidad = 1, int $usuario = 7, int $ttl = 120): string
    {
        // Lo que no se pase explícitamente se completa como un operador de nivel 1; `permisos => null` lo quita del ctx.
        $ctx += ['entidad_nombre' => 'Municipalidad Demo de Prueba', 'perfil_codigo' => 'ESTANDAR_NIVEL_1', 'rol_codigo' => 'OPERADOR',
            'permisos' => ['consultar' => true, 'reportar' => true, 'operar' => true]];
        $ctx = array_filter($ctx, fn ($valor) => $valor !== null);

        return app(CoreTicketFirmador::class)->emitir((string) config('dji.core.key'), $entidad, $usuario, 3, $ctx, $ttl);
    }

    /** La respuesta 302 de la entrada; las peticiones siguientes se hacen con {@see conCookieDe()}. */
    protected function entrarPorCore(array $ctx = [], int $entidad = 1, int $usuario = 7): TestResponse
    {
        $respuesta = $this->get('/?core_context='.$this->ticketCore($ctx, $entidad, $usuario));
        $respuesta->assertStatus(302);

        return $respuesta;
    }

    /** Hace la petición siguiente con la cookie `dji_session` que dejó la respuesta (la que usaría el navegador). */
    protected function conCookieDe(TestResponse $respuesta): static
    {
        $cookie = $respuesta->getCookie('dji_session', false);
        $this->assertNotNull($cookie, 'la respuesta debe dejar la cookie dji_session');

        return $this->withUnencryptedCookie('dji_session', $cookie->getValue());
    }
}
