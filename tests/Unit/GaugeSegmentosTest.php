<?php

namespace Tests\Unit;

use App\Djibr\Calc\Oportunidad;
use App\Djibr\Panel\GaugeSegmentos;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class GaugeSegmentosTest extends TestCase
{
    /** @return array<string, array{float, int}> */
    public static function llenos(): array
    {
        return [
            '58 → 9 llenos' => [58.0, 9],
            '58,06 (2026 Inicio) → 9' => [58.064516, 9],
            '15 → 2 llenos' => [15.0, 2],
            '86 → 14 llenos' => [86.0, 14],
            '0 → ninguno' => [0.0, 0],
            '100 → los 16' => [100.0, 16],
        ];
    }

    #[DataProvider('llenos')]
    public function test_cantidad_de_segmentos_llenos(float $pct, int $esperados): void
    {
        $segmentos = GaugeSegmentos::calcular($pct, Oportunidad::INICIO);

        $this->assertCount(16, $segmentos);
        $this->assertSame($esperados, count(array_filter($segmentos, fn ($s) => $s['lleno'])));
    }

    public function test_los_llenos_son_los_primeros_desde_las_12_en_sentido_horario(): void
    {
        $segmentos = GaugeSegmentos::calcular(58.0, Oportunidad::INICIO);

        foreach ($segmentos as $i => $s) {
            $this->assertSame($i < 9, $s['lleno'], "segmento {$i}");
        }
    }

    public function test_sin_dato_todos_vacios(): void
    {
        $segmentos = GaugeSegmentos::calcular(null, Oportunidad::CESE);

        $this->assertSame([], array_filter($segmentos, fn ($s) => $s['lleno']));
    }

    public function test_color_de_un_segmento_vacio_segun_el_angulo(): void
    {
        $this->assertSame('#ed420a', GaugeSegmentos::colorVacio(45));
        $this->assertSame('#00c719', GaugeSegmentos::colorVacio(300));
        $this->assertSame('#ff7200', GaugeSegmentos::colorVacio(60));
        $this->assertSame('#00a65d', GaugeSegmentos::colorVacio(350));
    }

    public function test_color_de_los_vacios_en_el_anillo(): void
    {
        // 15 % → vacíos desde el segmento 2 (ángulo medio 56,25° → #ed420a) hasta el 15 (349,5° → #00a65d)
        $segmentos = GaugeSegmentos::calcular(15.0, Oportunidad::CESE);

        $this->assertSame('#ed420a', $segmentos[2]['color']);
        $this->assertSame('#00c719', $segmentos[13]['color']);
        $this->assertSame('#00a65d', $segmentos[15]['color']);
    }

    public function test_los_llenos_interpolan_el_color_del_tema(): void
    {
        $inicio = GaugeSegmentos::calcular(58.0, Oportunidad::INICIO);
        $this->assertSame('#196996', $inicio[0]['color']);
        $this->assertSame('#397c7f', $inicio[8]['color']);

        $periodica = GaugeSegmentos::calcular(68.0, Oportunidad::PERIODICA);
        $this->assertSame('#ae5d1b', $periodica[0]['color']);
        $this->assertSame('#ca7304', $periodica[10]['color']);

        $cese = GaugeSegmentos::calcular(86.0, Oportunidad::CESE);
        $this->assertSame('#af1017', $cese[0]['color']);
        $this->assertSame('#c12400', $cese[13]['color']);
    }

    public function test_un_solo_segmento_lleno_usa_el_primer_color(): void
    {
        $segmentos = GaugeSegmentos::calcular(7.0, Oportunidad::INICIO);

        $this->assertTrue($segmentos[0]['lleno']);
        $this->assertSame('#196996', $segmentos[0]['color']);
    }

    public function test_los_arcos_son_validos_y_distintos(): void
    {
        $segmentos = GaugeSegmentos::calcular(50.0, Oportunidad::INICIO);

        foreach ($segmentos as $s) {
            $this->assertMatchesRegularExpression('/^M[\d.]+ [\d.]+ A27 27 0 0 1 [\d.]+ [\d.]+$/', $s['d']);
        }
        $this->assertCount(16, array_unique(array_column($segmentos, 'd')));
    }
}
