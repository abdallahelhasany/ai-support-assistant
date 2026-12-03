<?php

namespace App\Actions;

use App\Models\Ticket;
use App\Models\User;

class ResolveTicket
{
    public function handle(Ticket $ticket, User $by, ?string $note): Ticket
    {
        $ticket->update([
            'status' => Ticket::RESOLVED,
            'resolution_note' => $note,
            'resolved_by' => $by->id,
            'resolved_at' => now(),
        ]);

        return $ticket;
    }

    public function reopen(Ticket $ticket): Ticket
    {
        $ticket->update([
            'status' => Ticket::OPEN,
            'resolved_by' => null,
            'resolved_at' => null,
        ]);

        return $ticket;
    }
}
