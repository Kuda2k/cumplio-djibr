<?php

namespace Tests\Feature;

use App\Djibr\Core\ContextoDemo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnsureCoreSessionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_sin_ctx_las_rutas_responden_401_con_el_boton_ir_a_cumplio(): void
    {
        foreach (['/', '/data', '/dashboard'] as $ruta) {
            $this->get($ruta)
                ->assertUnauthorized()
                ->assertSee('Ingresa desde Cumplio')
                ->assertSee('data-testid="ir-a-cumplio"', false)
                ->assertSee('href="'.config('djibr.core.portal_url').'"', false)
                ->assertDontSee('data-testid="shell-header"', false);
        }
    }

    public function test_el_boton_apunta_al_portal_configurado(): void
    {
        config(['djibr.core.portal_url' => 'https://cumplio.example/mis-sistemas']);

        $this->get('/')->assertSee('href="https://cumplio.example/mis-sistemas"', false);
    }

    public function test_con_ctx_pasa(): void
    {
        $this->withSession(['djibr.ctx' => ContextoDemo::contexto()])->get('/')->assertOk();
    }

    public function test_la_sesion_se_cierra_a_las_8_horas(): void
    {
        $sesion = ['djibr.ctx' => ContextoDemo::contexto(), 'djibr.login_at' => time() - 8 * 3600 - 5];

        $this->withSession($sesion)->get('/')->assertUnauthorized();
        $this->assertNull(session('djibr.ctx'));

        $this->withSession(['djibr.ctx' => ContextoDemo::contexto(), 'djibr.login_at' => time() - 7 * 3600])->get('/')->assertOk();
    }

    public function test_salud_no_exige_sesion(): void
    {
        $this->getJson('/salud')->assertJsonStructure(['app', 'db', 'gotenberg'])->assertJsonPath('app', 'ok');
    }

    public function test_una_ruta_inexistente_no_es_401(): void
    {
        $this->get('/no-existe')->assertNotFound();
    }
}
