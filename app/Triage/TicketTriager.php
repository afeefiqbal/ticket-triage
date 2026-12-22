<?php

namespace App\Triage;

use App\Models\Ticket;

interface TicketTriager
{
    /**
     * @throws TriageException when no valid result could be obtained
     */
    public function triage(Ticket $ticket): TriageResult;
}
