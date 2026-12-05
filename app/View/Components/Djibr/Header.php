<?php

namespace App\View\Components\Djibr;

use App\Djibr\Core\ContextoSesion;
use App\Djibr\Core\SiglasEntidad;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Cabecera del shell (PLAN §9.1). Los textos salen del ctx del CORE con los respaldos de §8.4.
 */
class Header extends Component
{
    public string $titulo;

    public string $version;

    public string $nombre;

    public string $iniciales;

    public string $rol;

    public string $web;

    public function __construct()
    {
        $ctx = ContextoSesion::ctx();

        $this->titulo = config('djibr.titulo');
        $this->version = (string) ($this->texto($ctx, 'version_sistema') ?? config('djibr.version'));
        $this->nombre = $this->texto($ctx, 'usuario_nombre') ?? 'Usuario';
        $this->iniciales = self::calcularIniciales($this->nombre);
        $this->rol = $this->texto($ctx, 'rol_nombre')
            ?? $this->texto($ctx, 'perfil_nombre')
            ?? self::enFormatoTitulo($this->texto($ctx, 'perfil_codigo'))
            ?? 'Usuario';

        $siglas = $this->texto($ctx, 'entidad_siglas')
            ?? SiglasEntidad::calcular($this->texto($ctx, 'entidad_nombre') ?? '');
        $this->web = $siglas === '' ? 'Web' : 'Web | '.$siglas;
    }

    /** Primeras letras de las dos primeras palabras; "U" si no hay nombre. */
    public static function calcularIniciales(string $nombre): string
    {
        $iniciales = '';

        foreach (array_slice(preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 2) as $palabra) {
            $iniciales .= mb_strtoupper(mb_substr($palabra, 0, 1));
        }

        return $iniciales === '' ? 'U' : $iniciales;
    }

    /** "FUNCIONARIO_RESPONSABLE" → "Funcionario Responsable". */
    public static function enFormatoTitulo(?string $codigo): ?string
    {
        if ($codigo === null) {
            return null;
        }

        return mb_convert_case(str_replace('_', ' ', mb_strtolower($codigo)), MB_CASE_TITLE);
    }

    public function render(): View
    {
        return view('components.djibr.header');
    }

    /** @param array<string, mixed> $ctx */
    private function texto(array $ctx, string $clave): ?string
    {
        $valor = $ctx[$clave] ?? null;

        if (! is_string($valor) && ! is_int($valor)) {
            return null;
        }

        $valor = trim((string) $valor);

        return $valor === '' ? null : $valor;
    }
}
