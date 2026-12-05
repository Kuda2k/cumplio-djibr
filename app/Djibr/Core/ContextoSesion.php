<?php

namespace App\Djibr\Core;

/** Acceso al ctx que el CORE dejó en la sesión (`djibr.ctx`, un arreglo; ver {@see CoreContext::aArreglo()}). */
final class ContextoSesion
{
    /** @return array<string, mixed> vacío si no hay sesión de DJIBR */
    public static function ctx(): array
    {
        return self::contexto()?->ctx ?? [];
    }

    public static function contexto(): ?CoreContext
    {
        $guardado = session('djibr.ctx');

        // En la sesión real es un arreglo (serialización json); las pruebas pueden inyectar el objeto directamente.
        return $guardado instanceof CoreContext ? $guardado : CoreContext::desdeArreglo($guardado);
    }
}
