<?php

namespace App\Exports;

use App\Support\Tasks\LoadsByIds;
use App\Support\Tasks\QueuedExport;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomStartCell;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * The dashboard's spreadsheet layout: a bold title in row 1 (merged across
 * the columns), bold headings in row 2, data from row 3.
 */
abstract class TitledSheetExport implements FromCollection, QueuedExport, WithCustomStartCell, WithHeadings, WithMapping, WithStyles, WithTitle
{
    use LoadsByIds;

    private int $serial = 0;

    abstract protected function sheetHeading(): string;

    /** @return array<int, string> */
    abstract protected function columns(): array;

    /** @return array<int, mixed> one row, without the serial number column */
    abstract protected function values(mixed $row): array;

    abstract public function collection(): Collection;

    /** Columns that get wrapped text and a fixed width (long free text). */
    protected function wrapColumns(): bool
    {
        return false;
    }

    /** Whether the first column is a running serial number ("Sl"). */
    protected function numbered(): bool
    {
        return true;
    }

    public function headings(): array
    {
        return $this->numbered() ? ['Sl', ...$this->columns()] : $this->columns();
    }

    public function map($row): array
    {
        $this->progress?->tick();

        return $this->numbered() ? [++$this->serial, ...$this->values($row)] : $this->values($row);
    }

    /** Sheet names: at most 31 characters, none of : \ / ? * [ ] */
    public function title(): string
    {
        return mb_substr(trim(preg_replace('/[:\\\\\\/?*\[\]]+/', ' ', $this->sheetHeading())) ?: 'Sheet', 0, 31);
    }

    public function startCell(): string
    {
        return 'A2';
    }

    public function styles(Worksheet $sheet): void
    {
        $last = Coordinate::stringFromColumnIndex(count($this->headings()));

        $sheet->setCellValue('A1', $this->sheetHeading());
        $sheet->mergeCells("A1:{$last}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("A2:{$last}2")->getFont()->setBold(true);
        $sheet->getRowDimension(1)->setRowHeight(20);
        $sheet->getRowDimension(2)->setRowHeight(18);

        if ($this->wrapColumns()) {
            foreach (range(1, count($this->headings())) as $index) {
                $column = Coordinate::stringFromColumnIndex($index);
                $sheet->getStyle($column)->getAlignment()->setWrapText(true);
                $sheet->getColumnDimension($column)->setWidth(15);
            }
        }
    }
}
