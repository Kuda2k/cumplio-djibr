<?php

namespace App\View\Components\Djibr;

use App\Djibr\Panel\EstadoResumenVM;
use App\Djibr\Panel\PieEstado;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Torta "DJIBR por estado" en SVG (PLAN §9.2.3). Modo `panel` (por defecto): igual al PNG. Modo `pdf`: etiqueta dentro de la
 * porción solo si es >= 10 % y, debajo, una leyenda con color, estado, cantidad y porcentaje (las porciones chicas no caben).
 */
class Pie extends Component
{
    /** @var list<array<string, mixed>> */
    public array $porciones;

    public function __construct(EstadoResumenVM $resumen, public string $modo = 'panel')
    {
        $this->porciones = PieEstado::porciones($resumen, $modo === 'pdf' ? 10 : 3);
    }

    public function render(): View
    {
        return view('components.djibr.pie');
    }
}
