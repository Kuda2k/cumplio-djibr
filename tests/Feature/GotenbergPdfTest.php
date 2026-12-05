<?php

namespace Tests\Feature;

use App\Djibr\Reportes\GotenbergPdf;
use App\Djibr\Reportes\ReporteNoDisponibleException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GotenbergPdfTest extends TestCase
{
    public function test_envia_multipart_con_html_y_pie_y_devuelve_el_pdf(): void
    {
        Http::fake(['*' => Http::response('%PDF-1.7 contenido', 200)]);

        $pdf = app(GotenbergPdf::class)->render('<html>cuerpo</html>', '<html>pie</html>');

        $this->assertStringStartsWith('%PDF', $pdf);
        Http::assertSent(function (Request $r) {
            return str_ends_with($r->url(), '/forms/chromium/convert/html')
                && $r->isMultipart()
                && collect($r->data())->pluck('filename')->filter()->sort()->values()->all() === ['footer.html', 'index.html']
                && collect($r->data())->firstWhere('name', 'paperWidth')['contents'] === '8.27'
                && collect($r->data())->firstWhere('name', 'printBackground')['contents'] === 'true';
        });
    }

    public function test_error_http_es_no_disponible_sin_filtrar_el_cuerpo(): void
    {
        Http::fake(['*' => Http::response('detalle interno con DNI 90000444', 500)]);

        try {
            app(GotenbergPdf::class)->render('<html></html>', '<html></html>');
            $this->fail('Debió lanzar ReporteNoDisponibleException');
        } catch (ReporteNoDisponibleException $e) {
            $this->assertSame(ReporteNoDisponibleException::MENSAJE, $e->getMessage());
            $this->assertStringNotContainsString('90000444', $e->getMessage());
        }
    }

    public function test_sin_conexion_es_no_disponible(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $this->expectException(ReporteNoDisponibleException::class);
        app(GotenbergPdf::class)->render('<html></html>', '<html></html>');
    }

    public function test_respuesta_que_no_es_pdf_es_no_disponible(): void
    {
        Http::fake(['*' => Http::response('<html>no soy pdf</html>', 200)]);

        $this->expectException(ReporteNoDisponibleException::class);
        app(GotenbergPdf::class)->render('<html></html>', '<html></html>');
    }
}
