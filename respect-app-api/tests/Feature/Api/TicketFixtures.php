<?php

namespace Tests\Feature\Api;

use App\Models\Ticket;
use App\Models\User;

/** `tickets.imageUrl` is NOT NULL (default `ticket.jpg`), which the shared `makeTicket` fixture overrides with null. */
trait TicketFixtures
{
    protected function ticketFor(User $user, array $attributes = []): Ticket
    {
        return $this->makeTicket($user, $attributes + ['imageUrl' => 'ticket.jpg']);
    }
}
