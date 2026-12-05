<?php

namespace App\Console\Commands;

use App\Models\TicketUsado;
use Illuminate\Console\Command;

class DjibrPurgarTickets extends Command
{
    protected $signature = 'djibr:purgar-tickets';

    protected $description = 'Borra de djibr_tickets_usados los tickets vencidos hace más de un día (PLAN §5.6)';

    public function handle(): int
    {
        $borrados = TicketUsado::where('exp', '<', now()->subDay())->delete();

        $this->components->info("Tickets purgados: {$borrados}");

        return self::SUCCESS;
    }
}
