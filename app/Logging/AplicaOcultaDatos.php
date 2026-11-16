<?php

namespace App\Logging;

use Illuminate\Log\Logger;

/** `'tap'` de config/logging.php: agrega {@see OcultaDatosSensibles} a cada canal. */
final class AplicaOcultaDatos
{
    public function __invoke(Logger $logger): void
    {
        $logger->getLogger()->pushProcessor(new OcultaDatosSensibles);
    }
}
