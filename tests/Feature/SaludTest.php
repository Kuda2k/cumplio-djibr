<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class SaludTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['djibr.gotenberg_url' => 'http://gotenberg:3000']);
    }

    public function test_todo_en_orden(): void
    {
        DB::shouldReceive('select')->with('select 1')->andReturn([]);
        Http::fake(['gotenberg:3000/health' => Http::response(['status' => 'up'])]);

        $this->getJson('/salud')
            ->assertOk()
            ->assertExactJson(['app' => 'ok', 'db' => 'ok', 'gotenberg' => 'ok']);
    }

    public function test_base_de_datos_caida(): void
    {
        DB::shouldReceive('select')->andThrow(new RuntimeException('conexión rechazada'));
        Http::fake(['gotenberg:3000/health' => Http::response(['status' => 'up'])]);

        $this->getJson('/salud')
            ->assertStatus(503)
            ->assertExactJson(['app' => 'ok', 'db' => 'error', 'gotenberg' => 'ok']);
    }

    public function test_gotenberg_caido_sin_filtrar_detalles(): void
    {
        DB::shouldReceive('select')->andReturn([]);
        Http::fake(['gotenberg:3000/health' => Http::response('', 500)]);

        $this->getJson('/salud')
            ->assertStatus(503)
            ->assertExactJson(['app' => 'ok', 'db' => 'ok', 'gotenberg' => 'error']);
    }

    public function test_responde_sin_sesion_ni_cookies(): void
    {
        DB::shouldReceive('select')->andReturn([]);
        Http::fake(['gotenberg:3000/health' => Http::response('')]);

        $this->get('/salud')->assertOk()->assertCookieMissing('djibr_session');
    }
}
