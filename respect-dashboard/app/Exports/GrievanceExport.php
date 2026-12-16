<?php

namespace App\Exports;

use App\Models\TicketResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Grievances with their conversation, as the grievance list shows them. */
class GrievanceExport extends TitledSheetExport
{
    public function __construct(
        private readonly Builder $tickets,
        private readonly ?string $search,
        private readonly string $timezone,
    ) {}

    public function collection(): Collection
    {
        $tickets = $this->tickets
            ->when($this->search, fn (Builder $query) => $query->search($this->search))
            ->orderByDesc('created_at')
            ->get();

        $history = TicketResponse::historyByTicket($tickets->pluck('id'), $this->timezone);
        foreach ($tickets as $ticket) {
            $ticket->chatHistory = $history[$ticket->id] ?? null;
        }

        return $tickets;
    }

    protected function sheetHeading(): string
    {
        return 'Grievances Information';
    }

    public function title(): string
    {
        return 'Grievances List';
    }

    protected function numbered(): bool
    {
        return false;
    }

    protected function wrapColumns(): bool
    {
        return true;
    }

    protected function columns(): array
    {
        return ['Ticket No', 'Topic', 'Title', 'Details', 'Chat History', 'Status', 'Anonymous', 'Worker ID', 'Grievance Date', 'Closed Date'];
    }

    protected function values(mixed $ticket): array
    {
        $format = fn ($date) => $date?->setTimezone($this->timezone)->format('Y-m-d H:i:s');

        return [
            $ticket->ticket_number,
            $ticket->topic,
            $ticket->title,
            $ticket->details,
            $ticket->chatHistory ?? '-',
            $ticket->status,
            $ticket->isAnonymous() ? 'Yes' : 'No',
            $ticket->workerId() ?? '-',
            $format($ticket->created_at),
            $ticket->status === 'open' ? '-' : ($format($ticket->updated_at) ?? '-'),
        ];
    }
}
