<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;
use Throwable;

/**
 * Red de seguridad para TODO lo que se escribe en los logs (PLAN §12): enmascara los tickets del CORE
 * (`v1.<payload>.<firma>` y `core_context=…`) y los números de 8 dígitos (DNI), en el mensaje, el contexto y los
 * datos extra. Ninguna parte del código debería registrar esos datos; esto cubre el descuido y los mensajes de
 * librerías que citan la fila o la URL que estaban procesando. Las excepciones se registran como texto (clase, mensaje
 * enmascarado, lugar y traza). Se conecta con {@see AplicaOcultaDatos} desde config/logging.php.
 */
final class OcultaDatosSensibles implements ProcessorInterface
{
    private const PATRONES = [
        '/core_context=[^&\s"\']+/i' => 'core_context=[oculto]',
        '/\bv1\.[A-Za-z0-9_-]{8,}\.[A-Za-z0-9_-]{8,}\b/' => 'v1.[ticket oculto]',
        '/(?<!\d)\d{8}(?!\d)/' => '[DNI]',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: self::enmascarar($record->message),
            context: $this->recorrer($record->context),
            extra: $this->recorrer($record->extra),
        );
    }

    public static function enmascarar(string $texto): string
    {
        return preg_replace(array_keys(self::PATRONES), array_values(self::PATRONES), $texto) ?? $texto;
    }

    private function recorrer(mixed $valor): mixed
    {
        return match (true) {
            is_string($valor) => self::enmascarar($valor),
            is_array($valor) => array_map(fn ($v) => $this->recorrer($v), $valor),
            $valor instanceof Throwable => self::enmascarar(sprintf(
                "%s: %s en %s:%d\n%s", $valor::class, $valor->getMessage(), basename($valor->getFile()), $valor->getLine(), $valor->getTraceAsString(),
            )),
            $valor instanceof \Stringable => self::enmascarar((string) $valor),
            default => $valor,
        };
    }
}
