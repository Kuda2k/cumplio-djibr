<?php

namespace App\Djibr\Panel;

/**
 * Datos de la entidad que muestra el bloque de información (PLAN §8.4). Lo que falta sale como "—".
 */
final readonly class EntidadVM
{
    public const VACIO = '—';

    public function __construct(
        public string $nombre,
        public string $titular,
        public string $funcionarioResponsable,
        public string $operador,
        public ?string $logoUrl,
        public bool $logoPropio = false,
    ) {}

    /**
     * @param  array<string, mixed>  $ctx
     * @param  bool  $logoPropio  hay copia local del logo de la entidad (LogoCache): se sirve por GET /logo
     */
    public static function desdeCtx(array $ctx, bool $logoPropio = false): self
    {
        return new self(
            nombre: self::texto($ctx, 'entidad_nombre') ?? self::VACIO,
            titular: self::conCargo(self::texto($ctx, 'titular'), self::texto($ctx, 'titular_cargo')),
            funcionarioResponsable: self::conCargo(
                self::texto($ctx, 'funcionario_responsable'),
                self::texto($ctx, 'funcionario_responsable_cargo'),
            ),
            operador: self::texto($ctx, 'operador') ?? self::VACIO,
            logoUrl: self::texto($ctx, 'entidad_logo_url'),
            logoPropio: $logoPropio,
        );
    }

    /** Copia local por /logo; si no, una ruta local del ctx (la CSP solo permite imágenes del propio sitio); si no, el escudo genérico. */
    public function logoSrc(): string
    {
        if ($this->logoPropio) {
            return '/logo';
        }

        $url = $this->logoUrl;

        if ($url !== null && str_starts_with($url, '/') && ! str_starts_with($url, '//')) {
            return $url;
        }

        return '/demo/logo-demo.svg';
    }

    private static function conCargo(?string $nombre, ?string $cargo): string
    {
        if ($nombre === null) {
            return self::VACIO;
        }

        return $cargo === null ? $nombre : "{$nombre} ({$cargo})";
    }

    /** @param array<string, mixed> $ctx */
    private static function texto(array $ctx, string $clave): ?string
    {
        $valor = $ctx[$clave] ?? null;

        if (! is_string($valor)) {
            return null;
        }

        $valor = trim($valor);

        return $valor === '' ? null : $valor;
    }
}
