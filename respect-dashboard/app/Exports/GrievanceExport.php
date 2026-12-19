<?php

namespace App\Exports;

use App\Models\Ticket;
use App\Models\TicketResponse;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithDrawings;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\BaseDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\MemoryDrawing;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

/**
 * The grievance register as the list shows it (same filters and search), with each grievance's
 * evidence photo embedded as a thumbnail and a link to the full picture.
 */
class GrievanceExport extends TitledSheetExport implements WithDrawings
{
    /** Height of the thumbnail in the Evidence column, in pixels. */
    private const THUMBNAIL = 90;

    /** Rows hold data from here (row 1 is the title, row 2 the headings). */
    private const FIRST_ROW = 3;

    private ?Collection $tickets = null;

    /** @var array<int, string> ticket ids whose photo is drawn in the sheet (the newest ones, see config/tasks.php) */
    private array $embedded = [];

    /** @param  array<int, int>  $ids  the grievances the list showed, newest first */
    public function __construct(
        private readonly array $ids,
        private readonly string $timezone,
        private readonly bool $withFactory = false,
        private readonly ?string $factoryName = null,
    ) {}

    public static function fromPayload(array $args): static
    {
        return new static(
            array_map('intval', $args['ids']),
            (string) $args['timezone'],
            (bool) ($args['with_factory'] ?? false),
            $args['factory_name'] ?? null,
        );
    }

    public function collection(): Collection
    {
        if ($this->tickets === null) {
            $tickets = $this->loadByIds(Ticket::query()->with(['user:id,companyId', 'factory:id,name']), $this->ids);

            // The conversation of every grievance, a thousand at a time (one query per thousand).
            $this->progress?->stage('Reading the conversations', 11);
            foreach ($tickets->chunk(1000) as $part) {
                $history = TicketResponse::historyByTicket($part->pluck('id'), $this->timezone);
                foreach ($part as $ticket) {
                    $ticket->chatHistory = $history[$ticket->id] ?? null;
                }
            }
            $this->tickets = $tickets->values();
            $this->prepareEvidence($this->tickets);
            $this->beginWriting($this->tickets->count());
        }

        return $this->tickets;
    }

    /**
     * Decides which photos are drawn in the cells and fetches the ones that live on the API server, many at a time.
     * Everything past the limit keeps its Evidence Link, which opens the full picture.
     */
    private function prepareEvidence(Collection $tickets): void
    {
        $limit = (int) config('tasks.export.embedded_photos');
        $withPhoto = $tickets->filter(fn (Ticket $ticket) => $ticket->evidence() !== null)->take($limit);
        $this->embedded = $withPhoto->pluck('id')->flip()->all();

        $this->progress?->stage('Loading the evidence photos', 12);
        Ticket::prefetchEvidence($withPhoto->map(fn (Ticket $ticket) => $ticket->evidence())->all());
    }

    protected function sheetHeading(): string
    {
        return $this->factoryName ? 'Grievance Register - '.$this->factoryName : 'Grievance Register';
    }

    public function title(): string
    {
        return 'Grievances';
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
        return [
            'Ticket No',
            ...($this->withFactory ? ['Factory'] : []),
            'Topic', 'Title', 'Details', 'Chat History', 'Status', 'Anonymous', 'Worker ID',
            'Evidence', 'Evidence Link', 'Grievance Date', 'Closed Date',
        ];
    }

    protected function values(mixed $ticket): array
    {
        $format = fn ($date) => $date?->setTimezone($this->timezone)->format('Y-m-d H:i:s');

        return [
            $ticket->ticket_number,
            ...($this->withFactory ? [$ticket->factory?->name ?? '-'] : []),
            $ticket->topic,
            $ticket->title,
            $ticket->details,
            $ticket->chatHistory ?? '-',
            $ticket->status,
            $ticket->isAnonymous() ? 'Yes' : 'No',
            $ticket->workerId() ?? '-',
            $this->evidenceNote($ticket),
            $ticket->evidenceUrl() ?? '-',
            $format($ticket->created_at),
            $ticket->status === 'open' ? '-' : ($format($ticket->updated_at) ?? '-'),
        ];
    }

    /** Text of the Evidence cell: empty when the photo is drawn over it (drawings()). */
    private function evidenceNote(Ticket $ticket): string
    {
        if ($ticket->evidence() === null) {
            return 'No photo';
        }
        if (! isset($this->embedded[$ticket->id])) {
            return 'See the link';
        }

        return $ticket->evidencePath() === null ? 'Photo not found on server' : '';
    }

    /** @return array<int, BaseDrawing> one thumbnail per grievance whose photo is on this server */
    public function drawings(): array
    {
        $column = $this->columnLetter('Evidence');
        $drawings = [];

        foreach ($this->collection() as $index => $ticket) {
            $path = isset($this->embedded[$ticket->id]) ? $ticket->evidencePath() : null;
            if ($path === null || ! ($drawing = $this->thumbnail($path))) {
                continue;
            }
            $drawing->setName('Evidence '.$ticket->ticket_number);
            $drawing->setDescription('Evidence photo of grievance '.$ticket->ticket_number);
            $drawing->setCoordinates($column.(self::FIRST_ROW + $index));
            $drawing->setOffsetX(4);
            $drawing->setOffsetY(4);
            $drawings[] = $drawing;
        }

        return $drawings;
    }

    public function styles(Worksheet $sheet): void
    {
        parent::styles($sheet);

        $evidence = $this->columnLetter('Evidence');
        $link = $this->columnLetter('Evidence Link');
        $sheet->getColumnDimension($evidence)->setWidth(18);
        $sheet->getColumnDimension($link)->setWidth(30);

        foreach ($this->collection() as $index => $ticket) {
            $row = self::FIRST_ROW + $index;
            $sheet->getStyle("A{$row}:".$this->columnLetter('Closed Date').$row)
                ->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

            if (isset($this->embedded[$ticket->id]) && $ticket->evidencePath() !== null) {
                // Tall enough for the thumbnail (points = pixels * 0.75), plus a little padding.
                $sheet->getRowDimension($row)->setRowHeight((self::THUMBNAIL + 8) * 0.75);
            }
            if ($url = $ticket->evidenceUrl()) {
                $cell = $sheet->getCell($link.$row);
                $cell->getHyperlink()->setUrl($url)->setTooltip('Open the evidence photo');
                $sheet->getStyle($link.$row)->getFont()->setUnderline(true)->getColor()->setARGB('FF0563C1');
            }
        }
    }

    /**
     * A small copy of the photo (so the workbook stays light), or the file itself when it cannot be
     * scaled down here. Null when the file is not a picture this server can read.
     */
    private function thumbnail(string $path): ?BaseDrawing
    {
        try {
            if (function_exists('imagecreatefromstring') && ($image = @imagecreatefromstring((string) file_get_contents($path)))) {
                $height = imagesy($image);
                $scaled = $height > self::THUMBNAIL * 2 ? imagescale($image, (int) max(1, round(imagesx($image) * self::THUMBNAIL * 2 / $height))) : $image;

                $drawing = new MemoryDrawing;
                $drawing->setImageResource($scaled ?: $image);
                $drawing->setRenderingFunction(MemoryDrawing::RENDERING_JPEG);
                $drawing->setMimeType(MemoryDrawing::MIMETYPE_JPEG);
                $drawing->setHeight(self::THUMBNAIL);

                return $drawing;
            }

            $drawing = new Drawing;
            $drawing->setPath($path);
            $drawing->setHeight(self::THUMBNAIL);

            return $drawing;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }

    private function columnLetter(string $heading): string
    {
        return Coordinate::stringFromColumnIndex(array_search($heading, $this->headings(), true) + 1);
    }
}
