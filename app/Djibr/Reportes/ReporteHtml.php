<?php

namespace App\Djibr\Reportes;

/**
 * Arma el HTML del reporte y el de su pie de página. Todo va incrustado (CSS, fuentes y logo en base64): Gotenberg
 * recibe un solo documento. Las vistas Blade solo usan `{{ }}`; el CSS y las fuentes los inserta esta clase,
 * que los toma de archivos del propio repositorio (nunca de datos del usuario).
 */
final class ReporteHtml
{
    private const MARCA_ESTILOS = '<!--estilos-->';

    /** @var array<string, string> */
    private static array $fuentes = [];

    /**
     * @param  array<string, mixed>  $datos  lo que devuelve {@see ReporteService::datos()}
     * @return array{html: string, footer: string}
     */
    public function armar(array $datos): array
    {
        /** @var ReporteTipo $tipo */
        $tipo = $datos['tipo'];

        return [
            'html' => str_replace(self::MARCA_ESTILOS, $this->estilos(), view($tipo->vista(), $datos)->render()),
            'footer' => str_replace(self::MARCA_ESTILOS, $this->estilosDelPie(), view('reportes.footer', $datos)->render()),
        ];
    }

    private function estilos(): string
    {
        return '<style>'.$this->fuente('arimo', 400).$this->fuente('arimo', 700).$this->fuente('roboto-condensed', 400).$this->fuente('roboto-condensed', 700)
            .file_get_contents(resource_path('css/pdf.css')).'</style>';
    }

    private function estilosDelPie(): string
    {
        return '<style>'.$this->fuente('arimo', 400)
            .'html,body{margin:0;padding:0;font-family:Arimo,Arial,sans-serif}'
            .'.pie-gia{border-collapse:collapse;table-layout:fixed;width:100%;font-size:8px;color:#55606b}'
            .'.pie-gia td{width:33.333%;padding:0 4px;white-space:nowrap;vertical-align:middle}'
            .'.pie-gia td:first-child{text-align:left;padding-left:0}'
            .'.pie-gia td:nth-child(2){text-align:center}'
            .'.pie-gia td:last-child{text-align:right;padding-right:0}'
            .'</style>';
    }

    /** `@font-face` con el .woff2 de resources/fonts/ en base64 (el zip de entrega no lleva node_modules). */
    private function fuente(string $familia, int $peso): string
    {
        $clave = "{$familia}-{$peso}";

        if (! isset(self::$fuentes[$clave])) {
            $archivo = resource_path("fonts/{$familia}-latin-{$peso}-normal.woff2");
            $nombre = $familia === 'arimo' ? 'Arimo' : 'Roboto Condensed';

            self::$fuentes[$clave] = "@font-face{font-family:'{$nombre}';font-weight:{$peso};font-style:normal;"
                .'src:url(data:font/woff2;base64,'.base64_encode((string) file_get_contents($archivo)).") format('woff2');}";
        }

        return self::$fuentes[$clave];
    }
}
