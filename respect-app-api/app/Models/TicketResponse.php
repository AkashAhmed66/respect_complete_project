<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A chat message on a ticket (`from` is `admin` or `user`). Admins may reply, edit and delete in the dashboard. */
class TicketResponse extends Model
{
    protected $table = 'ticket_responses';

    protected $fillable = ['ticket_id', 'from', 'response', 'reply_to_id'];

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
            'is_deleted' => 'boolean',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class, 'ticket_id');
    }
}
