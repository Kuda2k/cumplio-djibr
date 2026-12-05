<?php

namespace Tests\Feature\Db;

use App\Djibr\Core\LogoCache;
use App\Models\Auditoria;
use App\Models\Entidad;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\ConDatosDemo;
use Tests\Support\EntraPorCore;
use Tests\TestCase;

/** LogoCache + GET /logo + POST /salir (PLAN §8.5 y §10). */
class LogoYSesionTest extends TestCase
{
    use ConDatosDemo;
    use EntraPorCore;
    use RefreshDatabase;

    private const URL = 'https://cumplio.pe/storage/logos/entidad-demo.png';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Storage::fake('local');
    }

    /** Un PNG real de 1×1 píxel. */
    private function png(): string
    {
        return (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
    }

    private function entidad(?string $url = self::URL): Entidad
    {
        return Entidad::create(['id' => 1, 'nombre' => 'Entidad Demo', 'logo_url' => $url]);
    }

    public function test_descarga_y_guarda_el_logo_en_el_disco_privado(): void
    {
        Http::fake([self::URL => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);

        app(LogoCache::class)->asegurar($entidad = $this->entidad());

        $this->assertSame('logos/1.png', $entidad->fresh()->logo_cache_path);
        Storage::disk('local')->assertExists('logos/1.png');
        $this->assertSame('image/png', app(LogoCache::class)->archivo(1)['mime']);
        Http::assertSent(fn (Request $r) => $r->url() === self::URL);
    }

    public function test_no_vuelve_a_descargar_antes_de_24_horas_y_si_despues(): void
    {
        Http::fake([self::URL => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);
        $entidad = $this->entidad();

        app(LogoCache::class)->asegurar($entidad);
        app(LogoCache::class)->asegurar($entidad->fresh());
        Http::assertSentCount(1);

        touch(Storage::disk('local')->path('logos/1.png'), time() - 25 * 3600);
        app(LogoCache::class)->asegurar($entidad->fresh());
        Http::assertSentCount(2);
    }

    /** @return array<string, array{callable(): mixed, string}> */
    public static function respuestas_que_se_rechazan(): array
    {
        return [
            'más de 1 MB' => [fn () => Http::response(str_repeat('x', 1048577), 200, ['Content-Type' => 'image/png']), 'tamano'],
            'tipo que no es imagen' => [fn () => Http::response('<html></html>', 200, ['Content-Type' => 'text/html']), 'tipo'],
            'imagen dañada' => [fn () => Http::response('no soy un png', 200, ['Content-Type' => 'image/png']), 'contenido'],
            'svg sin <svg>' => [fn () => Http::response('<html></html>', 200, ['Content-Type' => 'image/svg+xml']), 'contenido'],
            'error del servidor' => [fn () => Http::response('', 500), 'http_500'],
            'redirección (no se sigue)' => [fn () => Http::response('', 302, ['Location' => 'http://127.0.0.1/secreto']), 'http_302'],
        ];
    }

    #[DataProvider('respuestas_que_se_rechazan')]
    public function test_una_respuesta_mala_no_se_guarda(callable $respuesta, string $motivo): void
    {
        Http::fake([self::URL => $respuesta()]);

        app(LogoCache::class)->asegurar($entidad = $this->entidad());

        $this->assertNull($entidad->fresh()->logo_cache_path, $motivo);
        $this->assertSame([], Storage::disk('local')->allFiles('logos'));
    }

    public function test_sin_conexion_no_rompe_y_conserva_la_copia_anterior(): void
    {
        Http::fake([self::URL => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);
        $entidad = $this->entidad();
        app(LogoCache::class)->asegurar($entidad);
        touch(Storage::disk('local')->path('logos/1.png'), time() - 25 * 3600);

        Http::fake(fn () => throw new ConnectionException('timeout'));
        app(LogoCache::class)->asegurar($entidad->fresh());

        Storage::disk('local')->assertExists('logos/1.png');
        $this->assertNotNull(app(LogoCache::class)->archivo(1));
    }

    public function test_solo_https_y_sin_ip_privada_fuera_de_local(): void
    {
        Http::fake();

        foreach (['http://cumplio.pe/logo.png', 'ftp://cumplio.pe/logo.png', 'https://usuario:clave@cumplio.pe/logo.png', 'https://10.0.0.5/logo.png', 'https://127.0.0.1/logo.png', '/demo/logo-demo.svg', 'javascript:alert(1)'] as $url) {
            $this->app['env'] = 'production';
            app(LogoCache::class)->asegurar(Entidad::updateOrCreate(['id' => 1], ['nombre' => 'X', 'logo_url' => $url, 'logo_cache_path' => null]));
        }

        Http::assertNothingSent();
    }

    public function test_el_ingreso_guarda_el_logo_que_trae_el_ticket_y_el_panel_lo_sirve_por_logo(): void
    {
        Http::fake([self::URL => Http::response($this->png(), 200, ['Content-Type' => 'image/png'])]);

        $entrada = $this->entrarPorCore(['entidad_logo_url' => self::URL]);

        $this->conCookieDe($entrada)->get('/')->assertOk()->assertSee('<img src="/logo"', false);
        $this->conCookieDe($entrada)->get('/logo')->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('Content-Security-Policy');
    }

    public function test_si_el_logo_falla_el_ingreso_funciona_y_se_muestra_el_escudo_generico(): void
    {
        Http::fake([self::URL => Http::response('', 500)]);

        $entrada = $this->entrarPorCore(['entidad_logo_url' => self::URL]);

        $this->conCookieDe($entrada)->get('/')->assertOk()->assertSee('/demo/logo-demo.svg', false);
        $this->conCookieDe($entrada)->get('/logo')->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_sin_logo_en_el_ctx_no_hay_descarga(): void
    {
        Http::fake();

        $this->entrarPorCore(['entidad_logo_url' => '']);

        Http::assertNothingSent();
    }

    public function test_el_pdf_lleva_la_copia_local_del_logo_incrustada(): void
    {
        $this->prepararDemo();
        Http::fake([self::URL => Http::response($this->png(), 200, ['Content-Type' => 'image/png']), '*' => Http::response("%PDF-1.7\nfalso", 200)]);

        $entrada = $this->entrarPorCore(['entidad_logo_url' => self::URL]);
        $this->conCookieDe($entrada)->get('/reportes/2026/inicio-correctivo.pdf')->assertOk();

        Http::assertSent(function (Request $r) {
            $html = collect($r->data())->firstWhere('filename', 'index.html')['contents'] ?? null;

            return $html !== null && str_contains($html, 'src="data:image/png;base64,iVBORw0KGgo');
        });
    }

    public function test_salir_cierra_la_sesion_y_muestra_sesion_cerrada_con_enlace_a_cumplio(): void
    {
        $entrada = $this->entrarPorCore();
        $this->conCookieDe($entrada)->get('/')->assertOk();

        $this->conCookieDe($entrada)->post('/salir')->assertOk()
            ->assertSee('Sesión cerrada')
            ->assertSee('href="'.config('djibr.core.portal_url').'"', false)
            ->assertSee('data-testid="ir-a-cumplio"', false);

        $this->assertSame(1, Auditoria::where('accion', 'SALIDA')->count());
        $this->assertNull(session('djibr.ctx'));
        $this->get('/')->assertUnauthorized();
    }

    public function test_salir_sin_sesion_tambien_muestra_sesion_cerrada(): void
    {
        $this->post('/salir')->assertOk()->assertSee('Sesión cerrada');
        $this->assertSame(0, Auditoria::where('accion', 'SALIDA')->count());
    }
}
