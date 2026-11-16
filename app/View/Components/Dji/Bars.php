<?php

namespace App\View\Components\Dji;

use App\Dji\Panel\BarrasEstado;
use App\Dji\Panel\EstadoResumenVM;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/** Barras "DJI por estado" en SVG (PLAN §9.2.3). */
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
        return view('components.dji.bars');
    }
}
