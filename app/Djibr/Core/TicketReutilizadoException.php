<?php

namespace App\Djibr\Core;

/** El `jti` del ticket ya se usó (anti-replay, PLAN §5.6). */
final class TicketReutilizadoException extends TicketInvalidoException
{
    public function __construct()
    {
        parent::__construct(self::REUTILIZADO);
    }
}
