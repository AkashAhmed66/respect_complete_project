<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TicketResponse extends Model
{
    use HasFactory;
    protected $table = 'ticket_responses';

    /** Stored in place of the text, so apps reading `response` never show it. */
    public const DELETED_TEXT = 'This message was deleted';

    protected $casts = [
        'edited_at' => 'datetime',
        'is_deleted' => 'boolean',
    ];

    public function replyTo()
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    /**
     * Chat history text per ticket, oldest message first, one line per message.
     *
     * @return array<int, string> keyed by ticket id
     */
    public static function historyByTicket($ticketIds, string $timezone): array
    {
        return static::whereIn('ticket_id', $ticketIds)
            ->orderBy('created_at')
            ->get()
            ->groupBy('ticket_id')
            ->map(fn ($messages) => $messages->map(
                fn ($m) => '[' . $m->created_at->setTimezone($timezone)->format('Y-m-d H:i:s') . '] '
                    . ucfirst($m->from) . ': ' . $m->response
            )->implode("\n"))
            ->all();
    }
}
