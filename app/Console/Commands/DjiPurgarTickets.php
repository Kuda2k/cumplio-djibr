<?php

namespace App\Console\Commands;

use App\Models\TicketUsado;
use Illuminate\Console\Command;

class DjiPurgarTickets extends Command
{
    protected $signature = 'dji:purgar-tickets';

    protected $description = 'Borra de dji_tickets_usados los tickets vencidos hace más de un día (PLAN §5.6)';

    public function handle(): int
    {
        $borrados = TicketUsado::where('exp', '<', now()->subDay())->delete();

        $this->components->info("Tickets purgados: {$borrados}");

        return self::SUCCESS;
    }
}
