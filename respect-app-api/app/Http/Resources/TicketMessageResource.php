<?php

namespace App\Http\Resources;

use App\Models\TicketResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin TicketResponse */
class TicketMessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $zone = TicketTime::zoneFor($request);

        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'sender' => $this->from === 'admin' ? 'admin' : 'user',
            // Never leak text the admin removed, even if the dashboard left it in the row.
            'body' => $this->is_deleted ? null : $this->response,
            'is_deleted' => (bool) $this->is_deleted,
            'edited_at' => TicketTime::iso($this->edited_at, $zone),
            'reply_to_id' => $this->reply_to_id,
            'created_at' => TicketTime::iso($this->created_at ?? $this->time, $zone),
        ];
    }
}
