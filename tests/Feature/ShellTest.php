<?php

namespace Tests\Feature;

use App\Djibr\Core\ContextoDemo;
use App\Djibr\Core\CoreContext;
use App\Http\Middleware\DevFakeContext;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShellTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_muestra_cabecera_y_riel_con_el_ctx_demo(): void
    {
        $this->withSession(['djibr.ctx' => ContextoDemo::contexto()])
            ->get('/')
            ->assertOk()
            ->assertSeeInOrder(['data-testid="shell-header"', 'Declaración Jurada de Ingresos, Bienes y Rentas (DJIBR)'], false)
            ->assertSee('Usuario Demo')
            ->assertSee('>UD<', false)
            ->assertSee('>Operador<', false)
            ->assertSee('Web | MDP')
            ->assertSee('Versión 1.0.0')
            ->assertSee('data-testid="shell-rail"', false)
            ->assertSee('data-testid="shell-salir"', false)
            ->assertSee('data-testid="shell-notificaciones"', false);
    }

    public function test_con_un_ctx_vacio_usa_los_respaldos(): void
    {
        $this->withSession(['djibr.ctx' => new CoreContext(1, 1, 1, time() + 60, 'x', ['permisos' => ['consultar' => true]])])
            ->get('/')
            ->assertOk()
            ->assertSee('>U<', false)
            ->assertSee('>Usuario<', false)
            ->assertSee('>Web<', false)
            ->assertDontSee('Web |');
    }

    public function test_embebido_oculta_cabecera_y_riel(): void
    {
        config(['djibr.embebido' => true]);

        $this->withSession(['djibr.ctx' => ContextoDemo::contexto()])->get('/')
            ->assertOk()
            ->assertDontSee('shell-header')
            ->assertDontSee('shell-rail')
            ->assertSee('id="djibr-stage"', false);
    }

    public function test_la_pagina_no_lleva_estilos_ni_scripts_en_linea(): void
    {
        $html = $this->withSession(['djibr.ctx' => ContextoDemo::contexto()])->get('/')->getContent();

        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/i', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/i', $html);
        $this->assertStringNotContainsString('<style', $html);
    }

    public function test_el_ctx_de_desarrollo_no_esta_registrado_fuera_de_local(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertNotContains(DevFakeContext::class, app(Kernel::class)->getMiddlewareGroups()['web']);
    }
}
