<?php

namespace Tests\Feature\Db;

use App\Djibr\Reportes\ReporteTipo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\Support\ConDatosDemo;
use Tests\TestCase;

/**
 * Prueba REAL contra el Gotenberg de Docker (sin Http::fake): cada PDF de 2026 es válido y, leído con pdftotext,
 * contiene su título literal (PLAN §9.5) y los conteos dorados de esperados.json. Se omite si no hay Gotenberg o pdftotext.
 * Correr solo esta: `docker compose exec app php artisan test --group=gotenberg`.
 */
#[Group('gotenberg')]
class ReporteGotenbergRealTest extends TestCase
{
    use ConDatosDemo;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if ((new ExecutableFinder)->find('pdftotext') === null) {
            $this->markTestSkipped('Falta pdftotext (poppler-utils).');
        }

        try {
            $salud = Http::timeout(3)->get(rtrim((string) config('djibr.gotenberg_url'), '/').'/health');
        } catch (\Throwable) {
            $this->markTestSkipped('Gotenberg no responde en '.config('djibr.gotenberg_url'));
        }
        if (! $salud->ok()) {
            $this->markTestSkipped('Gotenberg no está sano.');
        }

        $this->withoutVite();
        $this->prepararDemo();
    }

    /** @return array<string, array{string, string, list<string>, list<string>}> tipo, consulta, textos literales, regex sobre el texto con -layout */
    public static function reportes(): array
    {
        return [
            'inicio-monitoreo' => ['inicio-monitoreo', '', ['Universo – Obligados Registrados para DJIBR 2026', 'Evaluación Implementación del Sistema de Control Interno', 'Cumple parcialmente: criterio específico 2', '58,06'],
                ['/PRESENTADO\s+54\b/', '/PRESENTACIÓN TARDIA\s+36\b/', '/NO PRESENTADO\s+3\b/', '/Total\s+54\s+Presentación|Total\s+54\b/', '/Dentro del plazo\s+54\s+58,06/', '/Fuera del plazo\s+39\s+41,94/', '/Total\s+93\s+100/', '/registrada en 2026: 93/']],
            'inicio-correctivo' => ['inicio-correctivo', '', [': : Sujetos Obligados que no presentaron su DJIBR Inicio: 3', '90000444', '90003404', '90003626', '25/09/2026'], ['/\s-12\b/']],
            'inicio-isci' => ['inicio-isci', '', [': : Sujetos obligados con DJIBR de Inicio registrada en 2026: 93', 'Sistema de Declaraciones Juradas para la Gestión de Conflicto de Intereses', '90001221'], ['/\n\s*93\s+\S/']],
            'periodica-monitoreo' => ['periodica-monitoreo', '', ['Presentación DJIBR Periódica – Dentro del Plazo', '68,42'],
                ['/Dentro del plazo\s+39\s+68,42/', '/Fuera del plazo\s+18\s+31,58/', '/Total\s+57\s+100/']],
            'periodica-preventivo' => ['periodica-preventivo', '?mes=10', ['Mes de referencia: Octubre', ': : Sujetos Obligados que deben presentar su DJIBR Periódica: 6', 'mar, 01.Set.2026', '90000888', '90004033', '90002886'], []],
            'periodica-correctivo' => ['periodica-correctivo', '', [': : Sujetos Obligados que no presentaron su DJIBR Periódica: 7', '90000888', '90001887', '90002035', 'Debió Presentar DJIBR'], []],
            'cese-monitoreo' => ['cese-monitoreo', '', ['Universo DJIBR Cese – Sujetos Obligados Registrados', '85,90'],
                ['/Dentro del plazo\s+67\s+85,90/', '/Fuera del plazo\s+11\s+14,10/', '/Total\s+78\s+100/']],
            'cese-correctivo' => ['cese-correctivo', '', [': : Sujetos Obligados que no presentaron su DJIBR Cese: 2', '90002072', '90003663', 'Cese en el Cargo'], []],
        ];
    }

    #[DataProvider('reportes')]
    public function test_el_pdf_real_tiene_titulo_y_conteos_dorados(string $tipo, string $consulta, array $literales, array $patrones): void
    {
        $respuesta = $this->withSession($this->sesion())->get("/reportes/2026/{$tipo}.pdf{$consulta}");

        $respuesta->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $pdf = $respuesta->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);

        $plano = $this->textoDelPdf($pdf, false);
        $layout = $this->textoDelPdf($pdf, true);

        $titulo = ReporteTipo::from($tipo)->titulo(2026);
        $this->assertStringContainsString($titulo, $plano, "título de {$tipo}");
        $this->assertMatchesRegularExpression('/Cumplio · DJIBR · Generado el \d{2}\/\d{2}\/\d{4} \d{2}:\d{2} por Usuario Demo · Página 1 de \d+/', $plano, 'pie con Página X de Y');

        foreach ($literales as $literal) {
            $this->assertStringContainsString($literal, $plano, "«{$literal}» en {$tipo}");
        }
        foreach ($patrones as $patron) {
            $this->assertMatchesRegularExpression($patron, $layout, "{$patron} en {$tipo}");
        }
    }

    public function test_el_isci_con_93_filas_pagina_y_repite_la_cabecera(): void
    {
        $pdf = $this->withSession($this->sesion())->get('/reportes/2026/inicio-isci.pdf')->assertOk()->getContent();

        $paginas = explode("\f", trim($this->textoDelPdf($pdf, true), "\f"));
        $this->assertGreaterThan(1, count($paginas), '93 filas no caben en una página');

        foreach ($paginas as $i => $pagina) {
            $this->assertStringContainsString('Nombres y Apellidos', $pagina, 'cabecera repetida en la página '.($i + 1));
            $this->assertMatchesRegularExpression('/Página '.($i + 1).' de '.count($paginas).'/', $pagina);
        }
    }

    /** pdftotext lee de un archivo temporal que se borra al terminar. */
    private function textoDelPdf(string $pdf, bool $layout): string
    {
        $ruta = storage_path('framework/testing/reporte-'.bin2hex(random_bytes(6)).'.pdf');
        @mkdir(dirname($ruta), 0775, true);
        file_put_contents($ruta, $pdf);

        try {
            $proceso = new Process(array_filter(['pdftotext', $layout ? '-layout' : null, '-enc', 'UTF-8', $ruta, '-']));
            $proceso->mustRun();
            $texto = $proceso->getOutput();
        } finally {
            @unlink($ruta);
        }

        // Los títulos largos se parten en varias líneas: se normalizan los espacios (el layout conserva columnas)
        return $layout ? $texto : preg_replace('/\s+/u', ' ', $texto);
    }
}
