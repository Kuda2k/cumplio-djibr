<?php

namespace Tests\Unit;

use App\Djibr\Panel\EstadoResumenVM;
use App\Djibr\Panel\PieEstado;
use PHPUnit\Framework\TestCase;

class PieEstadoTest extends TestCase
{
    private function resumen2026(): EstadoResumenVM
    {
        return new EstadoResumenVM(['PRESENTADO' => 160, 'PRESENTACION_TARDIA' => 56, 'NO_PRESENTADO' => 12]);
    }

    public function test_porcentajes_70_25_5(): void
    {
        $porPct = array_column(PieEstado::porciones($this->resumen2026()), 'pct', 'estado');

        $this->assertEquals(['PRESENTADO' => 70, 'PRESENTACION_TARDIA' => 25, 'NO_PRESENTADO' => 5], $porPct);
    }

    public function test_orden_horario_desde_las_12_no_presentado_tardia_presentado(): void
    {
        $porciones = PieEstado::porciones($this->resumen2026());

        $this->assertSame(['NO_PRESENTADO', 'PRESENTACION_TARDIA', 'PRESENTADO'], array_column($porciones, 'estado'));
        $this->assertSame(['#ff0606', '#f2750f', '#05bc57'], array_column($porciones, 'color'));
    }

    public function test_otros_estados_van_al_final_en_gris(): void
    {
        $porciones = PieEstado::porciones(new EstadoResumenVM([
            'PRESENTADO' => 50, 'NO_PRESENTADO' => 25, 'PENDIENTE' => 25,
        ]));

        $this->assertSame(['NO_PRESENTADO', 'PRESENTADO', 'OTROS'], array_column($porciones, 'estado'));
        $this->assertSame('#9aa3ab', $porciones[2]['color']);
        $this->assertSame([25, 50, 25], array_column($porciones, 'pct'));
    }

    public function test_las_porciones_de_cero_no_se_dibujan(): void
    {
        $porciones = PieEstado::porciones(new EstadoResumenVM(['PRESENTADO' => 10, 'NO_PRESENTADO' => 0]));

        $this->assertSame(['PRESENTADO'], array_column($porciones, 'estado'));
        $this->assertTrue($porciones[0]['completa']);
        $this->assertSame('100%', $porciones[0]['etiqueta']['texto']);
    }

    public function test_sin_registros_no_hay_porciones(): void
    {
        $this->assertSame([], PieEstado::porciones(new EstadoResumenVM([])));
    }

    public function test_las_etiquetas_llevan_el_porcentaje_dentro_de_la_torta(): void
    {
        foreach (PieEstado::porciones($this->resumen2026()) as $p) {
            $this->assertSame($p['pct'].'%', $p['etiqueta']['texto']);
            $distancia = hypot($p['etiqueta']['x'] - 80.5, $p['etiqueta']['y'] - 80.5);
            $this->assertEqualsWithDelta(40.0, $distancia, 0.1);
        }
    }

    public function test_el_anillo_exterior_es_el_color_al_70_por_ciento(): void
    {
        $verde = PieEstado::porciones($this->resumen2026())[2];

        $this->assertSame('#05bc57', $verde['color']);
        $this->assertSame('#04843d', $verde['borde']);
    }

    public function test_modo_pdf_solo_etiqueta_porciones_de_10_o_mas(): void
    {
        $resumen = new EstadoResumenVM(['PRESENTADO' => 67, 'PRESENTACION_TARDIA' => 9, 'NO_PRESENTADO' => 2]); // 86 %, 12 %, 3 %

        $panel = array_column(PieEstado::porciones($resumen), 'etiqueta', 'estado');
        $pdf = array_column(PieEstado::porciones($resumen, 10), 'etiqueta', 'estado');

        $this->assertNotNull($panel['NO_PRESENTADO'], 'en el Panel el 3 % sí lleva etiqueta');
        $this->assertNull($pdf['NO_PRESENTADO']);
        $this->assertSame('12%', $pdf['PRESENTACION_TARDIA']['texto']);
        $this->assertSame('86%', $pdf['PRESENTADO']['texto']);
    }
}
