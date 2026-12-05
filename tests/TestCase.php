<?php

namespace Tests;

use App\Djibr\Core\CurrentEntidad;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function tearDown(): void
    {
        // La entidad fijada es estado estático: que no se filtre de una prueba a otra.
        CurrentEntidad::limpiar();

        parent::tearDown();
    }
}
