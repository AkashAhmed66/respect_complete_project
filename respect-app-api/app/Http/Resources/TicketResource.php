<?php

namespace App\Http\Resources;

use App\Models\Ticket;
use App\Support\ImageStorage;
use App\Support\RichTextOutput;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Ticket */
class TicketResource extends JsonResource
{
    /** The column default; the app shows its own placeholder instead of this file. */
    private const DEFAULT_IMAGE = 'ticket.jpg';

    public function toArray(Request $request): array
    {
        $zone = TicketTime::zoneFor($request);
        $image = $this->imageUrl === self::DEFAULT_IMAGE ? null : $this->imageUrl;

        return [
            'id' => $this->id,
            'number' => $this->ticket_number,
            'topic' => $this->topic,
            'title' => $this->title,
            'details' => $this->details,
            // Formatted details (a grievance written in the dashboard); null for plain text. See NoticeResource.
            'details_html' => RichTextOutput::withImageUrls($this->getAttributes()['details_html'] ?? null),
            'status' => $this->status,
            // A grievance the Super Admin opened for this worker.
            'from_super_admin' => (bool) ($this->getAttributes()['by_platform'] ?? false),
            'anonymous' => $this->isAnonymous(),
            'image_url' => ImageStorage::url($image),
            'created_at' => TicketTime::iso($this->created_at, $zone),
            // Only selected by the list query; read from the raw attributes so other endpoints do not trip on it.
            'last_message_at' => TicketTime::iso($this->getAttributes()['last_message_at'] ?? null, $zone),
        ];
    }
}
