<?php

namespace App\Djibr\Core;

/** Base64url del CORE (CoreContextIssuer.php:160-163): `+/` → `-_` y sin relleno `=`. */
final class Base64Url
{
    public static function codificar(string $valor): string
    {
        return rtrim(strtr(base64_encode($valor), '+/', '-_'), '=');
    }

    /** @return ?string null si el texto no es base64url válido (solo se aceptan `A-Za-z0-9_-`, sin relleno) */
    public static function decodificar(string $texto): ?string
    {
        if ($texto === '' || preg_match('/^[A-Za-z0-9_-]+$/', $texto) !== 1 || strlen($texto) % 4 === 1) {
            return null;
        }

        $relleno = (4 - strlen($texto) % 4) % 4;
        $bytes = base64_decode(strtr($texto, '-_', '+/').str_repeat('=', $relleno), true);

        return $bytes === false ? null : $bytes;
    }
}
