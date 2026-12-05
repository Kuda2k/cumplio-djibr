<?php

namespace App\Djibr\Reportes;

use App\Djibr\Core\LogoCache;
use App\Djibr\Panel\EntidadVM;

/**
 * Logo de la entidad como `data:` URI para incrustarlo en el HTML del PDF (el Chromium de Gotenberg no tiene
 * sesión ni sale a internet). La copia local del logo (LogoCache) o rutas de `public/` con extensión de imagen; si no, el escudo genérico.
 */
final class LogoReporte
{
    public function __construct(private readonly LogoCache $cache) {}

    private const TIPOS = ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'svg' => 'image/svg+xml', 'webp' => 'image/webp'];

    public function dataUri(EntidadVM $entidad, int $entidadId): string
    {
        if ($entidad->logoPropio && ($copia = $this->cache->archivo($entidadId)) !== null) {
            return "data:{$copia['mime']};base64,".base64_encode((string) file_get_contents($copia['ruta']));
        }

        return $this->desde($entidad->logoSrc()) ?? $this->desde('/demo/logo-demo.svg') ?? '';
    }

    private function desde(string $ruta): ?string
    {
        $base = realpath(public_path());
        $archivo = realpath(public_path(ltrim($ruta, '/')));
        $tipo = self::TIPOS[strtolower(pathinfo((string) $archivo, PATHINFO_EXTENSION))] ?? null;

        if ($base === false || $archivo === false || $tipo === null || ! str_starts_with($archivo, $base.DIRECTORY_SEPARATOR) || ! is_file($archivo)) {
            return null;
        }

        return "data:{$tipo};base64,".base64_encode((string) file_get_contents($archivo));
    }
}
