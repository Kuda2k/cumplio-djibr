<?php

namespace App\Djibr\Reportes;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/** HTML → PDF con Gotenberg 8 (el mismo servicio del CORE). Nada se guarda en disco. */
final class GotenbergPdf
{
    private const TIMEOUT = 30;

    /** A4 vertical con márgenes de 15 mm (0,59 pulgadas), PLAN §9.5. */
    private const OPCIONES = [
        'paperWidth' => '8.27',
        'paperHeight' => '11.7',
        'marginTop' => '0.59',
        'marginBottom' => '0.59',
        'marginLeft' => '0.59',
        'marginRight' => '0.59',
        'printBackground' => 'true',
    ];

    /** @throws ReporteNoDisponibleException */
    public function render(string $html, string $footerHtml): string
    {
        try {
            $respuesta = Http::timeout(self::TIMEOUT)
                ->attach('files', $html, 'index.html')
                ->attach('files', $footerHtml, 'footer.html')
                ->post(rtrim((string) config('djibr.gotenberg_url'), '/').'/forms/chromium/convert/html', self::OPCIONES);

            $respuesta->throw();
        } catch (ConnectionException|RequestException $e) {
            // Sin el cuerpo de la respuesta ni del HTML: el reporte lleva datos personales.
            throw new ReporteNoDisponibleException($e);
        }

        $pdf = $respuesta->body();

        if (! str_starts_with($pdf, '%PDF')) {
            throw new ReporteNoDisponibleException;
        }

        return $pdf;
    }
}
