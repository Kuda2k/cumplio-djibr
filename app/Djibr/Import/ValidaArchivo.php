<?php

namespace App\Djibr\Import;

use ZipArchive;

/** Primera barrera de la subida (PLAN §7.3 y §12): extensión, tipo real, tamaño y tamaño descomprimido. */
final class ValidaArchivo
{
    public const MAX_BYTES = 5 * 1024 * 1024;

    public const MAX_DESCOMPRIMIDO = 50 * 1024 * 1024;

    /** Un .xlsx de la Contraloría trae ~15 archivos internos; más de esto es un zip armado para hacer daño. */
    public const MAX_ENTRADAS = 200;

    /** Razón máxima descomprimido / comprimido por archivo interno (el XML de hojas llega a ~30×; una bomba, a miles). */
    public const MAX_RAZON = 150;

    private const MIMES = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/x-zip-compressed',
    ];

    /** @throws InvalidReportException */
    public static function validar(string $ruta, string $nombreOriginal): void
    {
        $errores = [];

        if (strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION)) !== 'xlsx' || ! is_file($ruta)) {
            $errores[] = self::tipo();
        } elseif (! in_array((new \finfo(FILEINFO_MIME_TYPE))->file($ruta), self::MIMES, true)) {
            $errores[] = self::tipo();
        } elseif (filesize($ruta) > self::MAX_BYTES) {
            $errores[] = self::tamano();
        } else {
            $errores = self::revisarZip($ruta);
        }

        if ($errores !== []) {
            throw new InvalidReportException($errores);
        }
    }

    /** @return list<ErrorCarga> */
    private static function revisarZip(string $ruta): array
    {
        $zip = new ZipArchive;

        if ($zip->open($ruta) !== true) {
            return [self::tipo()];
        }

        if ($zip->numFiles > self::MAX_ENTRADAS) {
            $zip->close();

            return [self::tipo()];
        }

        $total = 0;
        $tieneLibro = false;
        $bomba = false;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entrada = $zip->statIndex($i);
            $total += $entrada['size'] ?? 0;
            $tieneLibro = $tieneLibro || ($entrada['name'] ?? '') === 'xl/workbook.xml';
            $bomba = $bomba || (($entrada['size'] ?? 0) > 1024 * 1024 && ($entrada['size'] ?? 0) > max(1, $entrada['comp_size'] ?? 1) * self::MAX_RAZON);
        }
        $zip->close();

        if ($bomba) {
            return [self::tamano()];
        }

        if ($total > self::MAX_DESCOMPRIMIDO) {
            return [self::tamano()];
        }

        return $tieneLibro ? [] : [self::tipo()];
    }

    public static function tipo(): ErrorCarga
    {
        return new ErrorCarga('ARCHIVO_TIPO', 'El archivo debe ser el Excel (.xlsx) que descargaste de la Contraloría.');
    }

    public static function tamano(): ErrorCarga
    {
        return new ErrorCarga('ARCHIVO_TAMANO', 'El archivo supera el tamaño permitido (5 MB).');
    }
}
