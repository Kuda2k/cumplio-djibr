<?php

namespace App\View\Components\Djibr;

use App\Djibr\Panel\BarrasEstado;
use App\Djibr\Panel\EstadoResumenVM;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** Barras "DJIBR por estado" en SVG (PLAN §9.2.3). */
class Bars extends Component
{
    /** @var list<array<string, mixed>> */
    public array $filas;

    public function __construct(EstadoResumenVM $resumen)
    {
        $this->filas = BarrasEstado::filas($resumen);
    }

    public function render(): View
    {
        return view('components.djibr.bars');
    }
}
