<?php

namespace App\Exports;

use App\Models\Factory;
use App\Models\Ticket;
use App\Models\TicketResponse;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use App\Models\User;

class GrievanceExport implements FromCollection, WithHeadings, WithMapping, WithTitle, WithStyles, WithCustomStartCell
{
    public function __construct(private ?string $search = null)
    {
    }

    public function collection()
    {
        $factory = Factory::where('id', auth()->user()->factory_id)->first();
        $timezone = $factory->time_zone ?? 'Asia/Dhaka';
        $tickets = Ticket::where('factory_id', auth()->user()->factory_id)
            ->when($this->search, fn ($query) => $query->search($this->search))
            ->get();
        $chatHistory = TicketResponse::historyByTicket($tickets->pluck('id'), $timezone);
        foreach($tickets as $ticket){
            $ticket->chatHistory = $chatHistory[$ticket->id] ?? null;
            if($ticket->status == 'open'){
                $ticket->closed = null;
            }else{
                $ticket->closed = $ticket->updated_at->setTimezone($timezone)->format('Y-m-d H:i:s');
            }
            $ticket->startDate = $ticket->created_at->setTimezone($timezone)->format('Y-m-d H:i:s');
        }
        return $tickets;
    }

    public function headings(): array
    {
        return [
            'Ticket No',
            'Topic',          
            'Title',         
            'Details',
            'Chat History',
            'Status',
            'Anonymous',
            'Grievance Date',
            'Closed Date'         
        ];
    }

    public function map($user): array
    {
        return [
            $user->ticket_number,
            $user->topic,
            $user->title,
            $user->details,
            $user->chatHistory ?? '-',
            $user->status,
            $user->anonymus == 0 ? 'Y' : 'N',
            $user->startDate,
            $user->closed ?? '-',
        ];
    }

    public function title(): string
    {
        return 'Grievances List'; // Title for the sheet
    }

    // Specify the starting cell for the column headers
    public function startCell(): string
    {
        return 'A2'; // Start headers in the second row
    }

    public function styles(Worksheet $sheet)
    {
        // Add title in the first row
        $sheet->setCellValue('A1', 'Grievances Information'); // Title in cell A1

        // Merge cells for the title
        $sheet->mergeCells('A1:I1');

        // Set title style
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Set the column headers in the second row as bold
        $sheet->getStyle('A2:I2')->getFont()->setBold(true);

        // Optional: Set row height for title and headings
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(18);

        // Prevent text overflow in all columns (A to I)
        foreach (range('A', 'I') as $column) {
            $sheet->getStyle($column)->getAlignment()->setWrapText(true);
        }

        // Optional: Set default column widths (adjust as needed)
        foreach (range('A', 'I') as $column) {
            $sheet->getColumnDimension($column)->setWidth(15);
        }
    }

}
