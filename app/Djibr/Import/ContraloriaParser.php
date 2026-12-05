<?php

namespace App\Djibr\Import;

use App\Djibr\Calc\Catalogos;
use Carbon\CarbonImmutable;
use DateTimeInterface;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Stringable;
use Throwable;

/**
 * Lee el Excel "Reporte de Cumplimiento" de la Contraloría (PLAN §7.1 y §7.2).
 * Solo datos (sin fórmulas ni estilos) y por lotes, para no llenar la memoria con 10 000 filas.
 * Devuelve TODOS los errores en una sola excepción; los mensajes hablan de filas y columnas,
 * nunca del contenido de una fila (son datos personales).
 */
final class ContraloriaParser
{
    public const MAX_FILAS = 10_000;

    private const MAX_ERRORES = 200;

    /** Filas que se cargan por vez. */
    private const LOTE = 1000;

    private const FILA_CABECERAS = 6;

    private const PRIMERA_FILA_DATOS = 7;

    /** Columnas (0-based) que son fechas: inicio, cese, presentación, observación. */
    private const COLUMNAS_FECHA = [8, 9, 10, 11];

    /** @var list<ErrorCarga> */
    private array $errores = [];

    /**
     * @param  ?int  $anioEsperado  año de la pestaña donde se carga (ANIO_DISTINTO)
     * @param  ?list<int>  $aniosHabilitados  años habilitados de la entidad (ANIO_NO_HABILITADO)
     * @param  ?string  $entidadSesion  nombre de la entidad de la sesión (advertencia ENTIDAD_DISTINTA)
     *
     * @throws InvalidReportException
     */
    public function parse(string $path, ?int $anioEsperado = null, ?array $aniosHabilitados = null, ?string $entidadSesion = null): ParsedReport
    {
        $this->errores = [];
        $libro = $this->cargar($path, 1, self::FILA_CABECERAS + self::LOTE);

        try {
            return $this->analizar($path, $libro, $anioEsperado, $aniosHabilitados, $entidadSesion);
        } finally {
            $libro->disconnectWorksheets(); // sin esto cada lectura deja su libro en memoria hasta el fin del proceso
        }
    }

    /** @param ?list<int> $aniosHabilitados */
    private function analizar(string $path, Spreadsheet $libro, ?int $anioEsperado, ?array $aniosHabilitados, ?string $entidadSesion): ParsedReport
    {
        $hoja = $libro->getSheet(0);

        $meta = [];
        foreach (['A1', 'A2', 'A3', 'A4'] as $celda) {
            $meta[$celda] = $this->texto($hoja->getCell($celda)->getValue());
        }

        [$fechaEmision, $fechaCorte, $entidadReporte, $periodo] = $this->leerMetadatos($meta);

        $filas = [];
        $advertencias = [];
        $pie = null;
        $cabeceraOk = $this->validarCabeceras($hoja);

        if ($cabeceraOk) {
            [$filas, $pie] = $this->leerFilas($path, $libro);
        }

        $anios = array_values(array_unique(array_map(fn (FilaImportada $f) => $f->anio, $filas)));
        sort($anios);

        if ($cabeceraOk) {
            $this->validarGlobales($filas, $anios, $pie, $advertencias);
        }

        $anio = count($anios) === 1 ? $anios[0] : null;

        if ($anio !== null) {
            $this->validarContexto($anio, $anioEsperado, $aniosHabilitados);
        }

        if ($entidadSesion !== null && $entidadReporte !== '') {
            $this->advertirEntidad($entidadReporte, $entidadSesion, $advertencias);
        }

        if ($this->errores !== []) {
            throw new InvalidReportException($this->errores);
        }

        return new ParsedReport(
            fechaEmision: $fechaEmision,
            fechaCorte: $fechaCorte,
            entidadReporte: $entidadReporte,
            periodoReporte: $periodo,
            anio: $anio,
            filas: $filas,
            advertencias: $advertencias,
            resumen: $this->resumir($filas),
        );
    }

    /** Carga solo las filas `$desde`…`$hasta` de la primera hoja. */
    private function cargar(string $path, int $desde, int $hasta): Spreadsheet
    {
        try {
            $lector = new Xlsx;
            $lector->setReadDataOnly(true);
            $lector->setReadEmptyCells(false);
            $lector->setReadFilter(new RangoDeFilas($desde, $hasta));

            return $lector->load($path);
        } catch (Throwable) {
            $this->errores[] = ValidaArchivo::tipo();

            throw new InvalidReportException($this->errores);
        }
    }

    /**
     * @param  array<string, string>  $meta
     * @return array{?CarbonImmutable, CarbonImmutable, string, ?string}
     */
    private function leerMetadatos(array $meta): array
    {
        $emision = null;
        if (preg_match('#(\d{2}/\d{2}/\d{4} \d{2}:\d{2}:\d{2})#', $meta['A1'], $m)) {
            $emision = CarbonImmutable::createFromFormat('d/m/Y H:i:s', $m[1]) ?: null;
        }

        $corte = null;
        if (preg_match('#(\d{2})/(\d{2})/(\d{4})(?: (\d{2}):(\d{2}))?#', $meta['A4'], $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            $corte = CarbonImmutable::create((int) $m[3], (int) $m[2], (int) $m[1], (int) ($m[4] ?? 0), (int) ($m[5] ?? 0));
        }

        if ($corte === null) {
            $this->errores[] = new ErrorCarga('SIN_FECHA_CORTE', 'No se encontró la «Fecha de corte» en la fila 4 del archivo.', 4);
            $corte = CarbonImmutable::create(2000, 1, 1);
        }

        $entidad = trim(preg_replace('/^REPORTE DE CUMPLIMIENTO\s*-\s*/iu', '', $meta['A2']) ?? '');
        $periodo = $meta['A3'] === '' ? null : $meta['A3'];

        return [$emision, $corte, $entidad, $periodo];
    }

    /** Las 16 cabeceras, en orden, comparadas con `norm()` (PLAN §7.2, paso 3). */
    private function validarCabeceras(Worksheet $hoja): bool
    {
        foreach (ColumnasReporte::TITULOS as $i => $esperada) {
            $recibida = $this->texto($hoja->getCell([$i + 1, self::FILA_CABECERAS])->getValue());

            $aceptadas = array_map(Catalogos::norm(...), ColumnasReporte::aceptados($i));
            if (!in_array(Catalogos::norm($recibida), $aceptadas, true)) {
                $this->errores[] = new ErrorCarga(
                    'CABECERA',
                    'El archivo no tiene las columnas del reporte de la Contraloría. '
                    .'Columna '.($i + 1).": se esperaba «{$esperada}» y llegó «{$recibida}».",
                    self::FILA_CABECERAS,
                    (string) ($i + 1),
                );

                return false; // sin cabeceras fiables no se puede mapear ninguna fila
            }
        }

        return true;
    }

    /**
     * Lee los datos por lotes hasta el pie "Total registros procesados" o el fin de las filas.
     *
     * @return array{list<FilaImportada>, ?array{int, int}}
     */
    private function leerFilas(string $path, Spreadsheet $libro): array
    {
        $filas = [];
        $leidas = 0;
        $desde = self::PRIMERA_FILA_DATOS;

        while (true) {
            $hoja = $libro->getSheet(0);
            $hasta = $desde + self::LOTE - 1;
            $conDatos = 0;
            $esElPrimero = $desde === self::PRIMERA_FILA_DATOS;

            for ($numero = $desde; $numero <= min($hoja->getHighestRow(), $hasta); $numero++) {
                $celdas = [];
                for ($c = 1; $c <= 16; $c++) {
                    $celdas[] = $hoja->getCell([$c, $numero])->getValue();
                }

                $primera = $this->texto($celdas[0]);
                if (stripos($primera, 'Total registros procesados') === 0) {
                    $this->liberar($libro, $esElPrimero);

                    return [$filas, preg_match('/(\d+)\s+de\s+(\d+)/u', $primera, $m) ? [(int) $m[1], (int) $m[2]] : null];
                }

                if ($this->filaVacia($celdas)) {
                    continue;
                }

                $conDatos++;

                if (++$leidas > self::MAX_FILAS) {
                    $this->errores[] = new ErrorCarga('DEMASIADAS_FILAS', 'El archivo supera 10 000 registros.');
                    $this->liberar($libro, $esElPrimero);

                    return [[], null];
                }

                $fila = $this->leerFila($numero, $celdas);

                if ($fila !== null) {
                    $filas[] = $fila;
                }
            }

            $this->liberar($libro, $esElPrimero);

            if ($conDatos === 0 || $desde > self::PRIMERA_FILA_DATOS + self::MAX_FILAS + self::LOTE) {
                return [$filas, null];
            }

            $desde += self::LOTE;
            $libro = $this->cargar($path, $desde, $desde + self::LOTE - 1);
        }
    }

    /** El libro del primer lote lo libera `parse()`; los siguientes, quien los cargó. */
    private function liberar(Spreadsheet $libro, bool $esElPrimero): void
    {
        if (! $esElPrimero) {
            $libro->disconnectWorksheets();
        }
    }

    /** @param list<mixed> $celdas */
    private function leerFila(int $numero, array $celdas): ?FilaImportada
    {
        $erroresAntes = count($this->errores);

        $estadoRaw = $this->texto($celdas[12]);
        $estado = Catalogos::estado($estadoRaw);
        if ($estado === null) {
            $this->error('VALOR_DESCONOCIDO', "Fila {$numero}: el estado «{$estadoRaw}» no es reconocido.", $numero, 'ESTADOS DJIBR');
        }

        $oportunidadRaw = $this->texto($celdas[6]);
        $oportunidad = Catalogos::oportunidad($oportunidadRaw);
        if ($oportunidad === null) {
            $this->error('VALOR_DESCONOCIDO', "Fila {$numero}: la oportunidad «{$oportunidadRaw}» no es reconocida.", $numero, 'OPORTUNIDAD');
        }

        $anioTexto = $this->texto($celdas[7]);
        $anio = ctype_digit($anioTexto) ? (int) $anioTexto : null;
        if ($anio === null) {
            $this->error('VALOR_DESCONOCIDO', "Fila {$numero}: el año presupuestal «{$anioTexto}» no es válido.", $numero, 'AÑO PRESUPUESTAL');
        }

        $fechas = [];
        foreach (self::COLUMNAS_FECHA as $i) {
            $fechas[$i] = $this->fecha($celdas[$i], $numero, ColumnasReporte::TITULOS[$i]);
        }

        if (count($this->errores) > $erroresAntes || $estado === null || $oportunidad === null || $anio === null) {
            return null;
        }

        $tipoDoc = $this->texto($celdas[1]);
        $dni = $this->texto($celdas[2]);
        if (ctype_digit($dni) && strtoupper(str_replace('.', '', $tipoDoc)) === 'DNI') {
            $dni = str_pad($dni, 8, '0', STR_PAD_LEFT);
        }

        $original = [];
        foreach (ColumnasReporte::TITULOS as $i => $titulo) {
            $original[$titulo] = in_array($i, self::COLUMNAS_FECHA, true)
                ? ($fechas[$i]?->format('d/m/Y') ?? $this->texto($celdas[$i]))
                : $this->texto($celdas[$i]);
        }

        return new FilaImportada(
            numeral: (int) $this->texto($celdas[0]),
            tipoDoc: $tipoDoc,
            dni: $dni,
            nombre: $this->texto($celdas[3]),
            cargo: $this->opcional($celdas[4]),
            tipoFirma: $this->opcional($celdas[5]),
            oportunidad: $oportunidad,
            oportunidadRaw: $oportunidadRaw,
            anio: $anio,
            fechaInicio: $fechas[8],
            fechaCese: $fechas[9],
            fechaPresentacion: $fechas[10],
            fechaObservacion: $fechas[11],
            estado: $estado,
            estadoRaw: $estadoRaw,
            rol: $this->opcional($celdas[13]),
            diasPresentacion: $this->opcional($celdas[14]),
            tipoCese: $this->opcional($celdas[15]),
            original: $original,
        );
    }

    /**
     * @param  list<FilaImportada>  $filas
     * @param  list<int>  $anios
     * @param  ?array{int, int}  $pie
     * @param  list<string>  $advertencias
     */
    private function validarGlobales(array $filas, array $anios, ?array $pie, array &$advertencias): void
    {
        $hayErrorDeFila = array_filter($this->errores, fn (ErrorCarga $e) => $e->fila !== null && $e->codigo !== 'SIN_FECHA_CORTE') !== [];

        if ($filas === [] && ! $hayErrorDeFila && ! $this->tiene('DEMASIADAS_FILAS')) {
            $this->errores[] = new ErrorCarga('VACIO', 'El archivo no tiene registros.');

            return;
        }

        if (count($anios) > 1) {
            $this->errores[] = new ErrorCarga('VARIOS_ANIOS', 'El archivo trae varios años ('.implode(', ', $anios).'). Descarga un reporte por año.');
        }

        if ($pie === null) {
            return;
        }

        [$procesados, $total] = $pie;

        if ($procesados < $total) {
            $this->errores[] = new ErrorCarga('INCOMPLETO', "El archivo está incompleto ({$procesados} de {$total} registros).");
        } elseif ($procesados !== count($filas) && ! $hayErrorDeFila) {
            $advertencias[] = 'El pie del archivo dice '.$procesados.' registros y se leyeron '.count($filas).'.';
        }
    }

    /** @param ?list<int> $habilitados */
    private function validarContexto(int $anio, ?int $esperado, ?array $habilitados): void
    {
        if ($esperado !== null && $anio !== $esperado) {
            $this->errores[] = new ErrorCarga('ANIO_DISTINTO', "El archivo corresponde al año {$anio} y estás cargando en {$esperado}.");
        }

        if ($habilitados !== null && ! in_array($esperado ?? $anio, $habilitados, true)) {
            $this->errores[] = new ErrorCarga('ANIO_NO_HABILITADO', 'El año '.($esperado ?? $anio).' no está habilitado para tu entidad.');
        }
    }

    /** @param list<string> $advertencias */
    private function advertirEntidad(string $delReporte, string $deLaSesion, array &$advertencias): void
    {
        $limpiar = function (string $nombre): string {
            $palabras = array_diff(explode(' ', Catalogos::norm($nombre)), ['DISTRITAL', 'PROVINCIAL', 'MUNICIPALIDAD', 'DE', 'DEL', 'LA']);

            return implode(' ', $palabras);
        };

        $a = $limpiar($delReporte);
        $b = $limpiar($deLaSesion);

        if ($a === '' || $b === '' || $a === $b || str_contains($a, $b) || str_contains($b, $a)) {
            return;
        }

        $advertencias[] = "El reporte dice «{$delReporte}» y tu entidad es «{$deLaSesion}». Verifica que sea el archivo correcto.";
    }

    /**
     * @param  list<FilaImportada>  $filas
     * @return array{total: int, oportunidades: array<string, int>, estados: array<string, int>, oportunidad_estado: array<string, array<string, int>>}
     */
    private function resumir(array $filas): array
    {
        $oportunidades = $estados = $cruce = [];

        foreach ($filas as $f) {
            $op = $f->oportunidad->value;
            $es = $f->estado->value;
            $oportunidades[$op] = ($oportunidades[$op] ?? 0) + 1;
            $estados[$es] = ($estados[$es] ?? 0) + 1;
            $cruce[$op][$es] = ($cruce[$op][$es] ?? 0) + 1;
        }

        return ['total' => count($filas), 'oportunidades' => $oportunidades, 'estados' => $estados, 'oportunidad_estado' => $cruce];
    }

    private function error(string $codigo, string $mensaje, int $fila, string $columna): void
    {
        if (count($this->errores) < self::MAX_ERRORES) {
            $this->errores[] = new ErrorCarga($codigo, $mensaje, $fila, $columna);
        }
    }

    private function tiene(string $codigo): bool
    {
        return array_filter($this->errores, fn (ErrorCarga $e) => $e->codigo === $codigo) !== [];
    }

    /** Fecha de Excel (serie), DateTime, `dd/mm/aaaa` o `aaaa-mm-dd`; "-" o vacío = sin fecha. */
    private function fecha(mixed $valor, int $fila, string $columna): ?CarbonImmutable
    {
        if ($valor === null || (is_string($valor) && in_array(trim($valor), ['', '-'], true))) {
            return null;
        }

        $fecha = null;

        if (is_int($valor) || is_float($valor)) {
            if ($valor >= 1 && $valor < 2_958_466) {
                $fecha = CarbonImmutable::instance(Date::excelToDateTimeObject($valor))->startOfDay();
            }
        } elseif ($valor instanceof DateTimeInterface) {
            $fecha = CarbonImmutable::instance($valor)->startOfDay();
        } elseif (is_string($valor)) {
            $texto = trim($valor);

            if (preg_match('#^(\d{2})/(\d{2})/(\d{4})(?:\s+\d{2}:\d{2}(?::\d{2})?)?$#', $texto, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
                $fecha = CarbonImmutable::create((int) $m[3], (int) $m[2], (int) $m[1]);
            } elseif (preg_match('#^(\d{4})-(\d{2})-(\d{2})(?:[ T]\d{2}:\d{2}(?::\d{2})?)?$#', $texto, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                $fecha = CarbonImmutable::create((int) $m[1], (int) $m[2], (int) $m[3]);
            }
        }

        if ($fecha === null) {
            $this->error('FECHA_INVALIDA', "Fila {$fila}: la fecha «".$this->texto($valor)."» de la columna {$columna} no es válida.", $fila, $columna);
        }

        return $fecha;
    }

    /** @param list<mixed> $celdas */
    private function filaVacia(array $celdas): bool
    {
        foreach ($celdas as $celda) {
            if ($this->texto($celda) !== '') {
                return false;
            }
        }

        return true;
    }

    private function opcional(mixed $valor): ?string
    {
        $texto = $this->texto($valor);

        return $texto === '' || $texto === '-' ? null : $texto;
    }

    private function texto(mixed $valor): string
    {
        if ($valor === null) {
            return '';
        }

        if (is_float($valor) && floor($valor) === $valor) {
            return (string) (int) $valor;
        }

        if ($valor instanceof Stringable || is_scalar($valor)) {
            return trim((string) $valor);
        }

        return '';
    }
}

/** Deja pasar solo las filas del lote. */
final class RangoDeFilas implements IReadFilter
{
    public function __construct(private readonly int $desde, private readonly int $hasta) {}

    public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
    {
        return $row >= $this->desde && $row <= $this->hasta;
    }
}
