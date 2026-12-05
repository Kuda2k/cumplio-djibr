<?php

namespace App\Djibr\Core;

/**
 * Entidad activa (PLAN §12, Aislamiento). Alimenta a EntidadScope.
 *
 * - En peticiones web sale de la sesión (`djibr.ctx`), nunca de la URL ni de un formulario.
 * - En comandos, seeders, jobs y pruebas se fija explícitamente con `usar()` o `fijar()`.
 * - Sin entidad activa `id()` lanza excepción: jamás devuelve "todas".
 */
final class CurrentEntidad
{
    private static ?int $fijada = null;

    public static function id(): int
    {
        if (self::$fijada !== null) {
            return self::$fijada;
        }

        $contexto = ContextoSesion::contexto();

        if ($contexto !== null && $contexto->entidadId > 0) {
            return $contexto->entidadId;
        }

        throw new SinEntidadActivaException;
    }

    public static function hayEntidad(): bool
    {
        try {
            self::id();

            return true;
        } catch (SinEntidadActivaException) {
            return false;
        }
    }

    /** Fija la entidad hasta `limpiar()` (pensado para pruebas). */
    public static function fijar(int $id): void
    {
        self::$fijada = $id;
    }

    public static function limpiar(): void
    {
        self::$fijada = null;
    }

    /**
     * Ejecuta `$fn` con esa entidad activa y restaura la anterior al terminar, incluso si lanza.
     *
     * @template T
     *
     * @param  callable(): T  $fn
     * @return T
     */
    public static function usar(int $id, callable $fn): mixed
    {
        $anterior = self::$fijada;
        self::$fijada = $id;

        try {
            return $fn();
        } finally {
            self::$fijada = $anterior;
        }
    }
}
