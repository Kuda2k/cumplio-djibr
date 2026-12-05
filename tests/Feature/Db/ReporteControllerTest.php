<?php

namespace Tests\Feature\Db;

use App\Djibr\Reportes\ReporteNoDisponibleException;
use App\Djibr\Reportes\ReporteTipo;
use App\Models\Auditoria;
use App\Models\Entidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/** GET /reportes/{año}/{tipo}.pdf con Gotenberg simulado: lo que se le envía, lo que se devuelve y lo que se niega. */
class ReporteControllerTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    private const PDF = "%PDF-1.7\nfalso";

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->prepararDemo();
        Http::fake(['*' => Http::response(self::PDF, 200)]);
    }

    /** Cambia lo que responde Gotenberg (un segundo Http::fake no pisa al primero). */
    private function gotenbergResponde(mixed $respuesta): void
    {
        Http::swap(new HttpFactory);
        Http::fake(['*' => $respuesta]);
    }

    private function pdf(string $tipo, string $consulta = '', int $anio = 2026, array $sesion = []): TestResponse
    {
        return $this->withSession($sesion ?: $this->sesion())->get("/reportes/{$anio}/{$tipo}.pdf{$consulta}");
    }

    /** El HTML que recibió Gotenberg (la parte `index.html` del multipart). */
    private function htmlEnviado(): string
    {
        $html = null;
        Http::assertSent(function (Request $r) use (&$html) {
            $html = collect($r->data())->firstWhere('filename', 'index.html')['contents'] ?? null;

            return $html !== null;
        });

        return $html;
    }

    public function test_los_ocho_tipos_devuelven_pdf_inline(): void
    {
        foreach (ReporteTipo::cases() as $tipo) {
            $r = $this->pdf($tipo->value);

            $r->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringContainsString('inline; filename="DJIBR_2026_'.$tipo->value.'_', $r->headers->get('Content-Disposition'));
            $this->assertStringContainsString('no-store', $r->headers->get('Cache-Control'));
            $this->assertStringStartsWith('%PDF', $r->getContent());
        }
    }

    public function test_el_html_enviado_lleva_titulo_conteo_y_dnis_dorados(): void
    {
        $this->pdf('inicio-correctivo')->assertOk();
        $html = $this->htmlEnviado();

        $this->assertStringContainsString('<title>'.e(ReporteTipo::INICIO_CORRECTIVO->titulo(2026)).'</title>', $html);
        $this->assertStringContainsString(': : Sujetos Obligados que no presentaron su DJIBR Inicio: 3', $html);
        foreach (['90000444', '90003404', '90003626'] as $dni) {
            $this->assertStringContainsString($dni, $html);
        }
        $this->assertStringContainsString('Rosa Elena de la Cruz Sanchez', $html);
    }

    public function test_el_html_es_autocontenido_sin_urls_externas_ni_estilos_en_linea(): void
    {
        $this->pdf('inicio-monitoreo')->assertOk();
        $html = $this->htmlEnviado();

        $this->assertStringContainsString('@font-face', $html);
        $this->assertStringContainsString('data:font/woff2;base64,', $html);
        $this->assertStringContainsString('src="data:image/', $html);
        $this->assertDoesNotMatchRegularExpression('#(src|href)=["\']https?://#i', $html);
        $this->assertDoesNotMatchRegularExpression('#url\(["\']?https?://#i', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString(' style="', $html);
        $this->assertStringNotContainsString('<!--estilos-->', $html);
    }

    public function test_la_torta_del_pdf_lleva_leyenda_con_cantidad_y_porcentaje(): void
    {
        $this->pdf('cese-monitoreo')->assertOk();
        $html = $this->htmlEnviado();

        $this->assertStringContainsString('data-testid="pie-leyenda"', $html);
        foreach (['NO PRESENTADO · 2 · 3 %', 'PRESENTACIÓN TARDIA · 9 · 12 %', 'PRESENTADO · 67 · 86 %'] as $item) {
            $this->assertStringContainsString($item, $html);
        }
        $this->assertStringNotContainsString('>3%</text>', $html, 'la porción de 3 % no lleva etiqueta dentro');
        $this->assertStringContainsString('>86%</text>', $html);
    }

    public function test_el_pie_lleva_pagina_x_de_y(): void
    {
        $this->pdf('cese-correctivo')->assertOk();

        Http::assertSent(function (Request $r) {
            $pie = collect($r->data())->firstWhere('filename', 'footer.html')['contents'] ?? '';

            return str_contains($pie, 'class="pageNumber"') && str_contains($pie, 'class="totalPages"')
                && str_contains($pie, 'Página') && str_contains($pie, 'Usuario Demo');
        });
    }

    public function test_preventivo_respeta_mes(): void
    {
        $this->pdf('periodica-preventivo', '?mes=10')->assertOk();
        $this->assertStringContainsString('Mes de referencia: Octubre', $this->htmlEnviado());
        $this->assertStringContainsString('mar, 01.Set.2026', $this->htmlEnviado());
    }

    public function test_preventivo_con_mes_invalido_usa_el_del_panel(): void
    {
        $this->pdf('periodica-preventivo', '?mes=13')->assertOk();

        $this->assertStringContainsString('Mes de referencia: Octubre', $this->htmlEnviado());
    }

    public function test_no_se_guarda_ningun_pdf_en_disco(): void
    {
        foreach (ReporteTipo::cases() as $tipo) {
            $this->pdf($tipo->value)->assertOk();
        }

        $this->assertSame([], Storage::disk('local')->allFiles('reportes'));
        $pdfs = array_filter(File::allFiles(storage_path()), fn ($f) => strtolower($f->getExtension()) === 'pdf' && ! str_contains($f->getPathname(), '/visual/'));
        $this->assertSame([], array_map(fn ($f) => $f->getPathname(), $pdfs));
    }

    public function test_auditoria_con_tipo_anio_y_conteo_sin_datos_personales(): void
    {
        $this->pdf('inicio-correctivo')->assertOk();
        $this->pdf('periodica-preventivo', '?mes=10')->assertOk();

        $registros = Auditoria::where('accion', 'REPORTE_PDF')->orderBy('id')->get();
        $this->assertCount(2, $registros);
        $this->assertEquals(['tipo' => 'inicio-correctivo', 'anio' => 2026, 'registros' => 3], $registros[0]->detalle);
        $this->assertEquals(['tipo' => 'periodica-preventivo', 'anio' => 2026, 'mes' => 10, 'registros' => 6], $registros[1]->detalle);

        $texto = json_encode(Auditoria::all()->toArray(), JSON_UNESCAPED_UNICODE);
        foreach (['90000444', '90003404', 'Rosa Elena', 'Garcia'] as $dato) {
            $this->assertStringNotContainsString($dato, $texto);
        }
    }

    public function test_los_errores_de_gotenberg_son_503_con_mensaje_amable(): void
    {
        $this->gotenbergResponde(Http::response('boom 90000444', 500));
        $this->pdf('inicio-correctivo')->assertStatus(503)->assertSee(ReporteNoDisponibleException::MENSAJE)->assertDontSee('90000444');

        $this->gotenbergResponde(fn () => throw new ConnectionException('cURL error 28: timeout'));
        $this->pdf('inicio-correctivo')->assertStatus(503)->assertSee(ReporteNoDisponibleException::MENSAJE)->assertDontSee('cURL');

        $this->assertSame(0, Auditoria::where('accion', 'REPORTE_PDF')->count(), 'un PDF que falló no se audita');
    }

    public function test_tipo_o_anio_invalidos_son_404(): void
    {
        $this->pdf('inicio-otro')->assertNotFound();
        $this->pdf('inicio-monitoreo', '', 2023)->assertNotFound(); // año no habilitado
        $this->pdf('inicio-monitoreo', '', 2027)->assertNotFound();
        $this->withSession($this->sesion())->get('/reportes/20xx/inicio-monitoreo.pdf')->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_sin_sesion_401_y_sin_permiso_403(): void
    {
        $this->get('/reportes/2026/inicio-monitoreo.pdf')->assertUnauthorized();
        $this->pdf('inicio-monitoreo', '', 2026, $this->sesion('NIVEL_1', 1, ['permisos' => ['operar' => true]]))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_otra_entidad_no_ve_los_datos_de_la_primera(): void
    {
        Entidad::create(['id' => 2, 'nombre' => 'Otra Entidad', 'anios_habilitados' => [2026]]);

        // La entidad 2 no tiene cargas: 404, nunca los 93 registros de la entidad 1
        $this->pdf('inicio-isci', '', 2026, $this->sesion('NIVEL_1', 2))->assertNotFound();
        Http::assertNothingSent();
    }

    public function test_html_solo_en_local(): void
    {
        // En testing se ignora y se pide el PDF
        $this->pdf('inicio-monitoreo', '?html=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->app['env'] = 'local';
        $r = $this->pdf('inicio-monitoreo', '?html=1')->assertOk();
        $this->assertStringContainsString('text/html', $r->headers->get('Content-Type'));
        $this->assertStringContainsString('<title>'.e(ReporteTipo::INICIO_MONITOREO->titulo(2026)).'</title>', $r->getContent());
    }

    public function test_limite_de_30_por_minuto(): void
    {
        RateLimiter::clear('reportes');

        for ($i = 0; $i < 30; $i++) {
            $this->pdf('cese-correctivo')->assertOk();
        }

        $this->pdf('cese-correctivo')->assertStatus(429);
    }
}
