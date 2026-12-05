<?php

namespace App\Djibr\Core;

use RuntimeException;

/**
 * El ticket del CORE no pasó la verificación. `motivo` es un código técnico para la auditoría (ACCESO_DENEGADO);
 * al usuario se le muestra siempre el mismo mensaje, sin detalles (PLAN §8.2).
 */
class TicketInvalidoException extends RuntimeException
{
    public const SIN_CLAVE = 'sin_clave';

    public const TAMANO = 'tamano';

    public const MALFORMADO = 'malformado';

    public const FIRMA = 'firma';

    public const VERSION = 'version';

    public const EMISOR = 'emisor';

    public const AUDIENCIA = 'audiencia';

    public const VENCIDO = 'vencido';

    public const TTL = 'ttl';

    public const CLAIMS = 'claims';

    public const REUTILIZADO = 'reutilizado';

    public function __construct(public readonly string $motivo)
    {
        parent::__construct("Ticket del CORE inválido: {$motivo}");
    }
}
