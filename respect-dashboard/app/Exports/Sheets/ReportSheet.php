<?php

namespace App\Exports\Sheets;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * One sheet of a report workbook: a large title in row 1, a grey subtitle in row 2, then rows. Header rows get a filled
 * background, section rows are bold, and percentage columns are shown as "42.5%".
 */
final class ReportSheet implements FromArray, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  list<list<mixed>>  $rows  from row 3 on
     * @param  list<int>  $headerRows  sheet row numbers (1-based) styled as column headers
     * @param  list<int>  $sectionRows  sheet row numbers in bold
     * @param  list<string>  $percentColumns  columns ("D") or single cells ("B16") holding a fraction (0.425) to show as a percentage
     */
    public function __construct(
        private readonly string $sheetTitle,
        private readonly string $heading,
        private readonly string $subheading,
        private readonly array $rows,
        private readonly array $headerRows = [],
        private readonly array $sectionRows = [],
        private readonly array $percentColumns = [],
    ) {}

    public function array(): array
    {
        // A row with no cells at all would be dropped and move every row after it up, so a spacer row gets one blank cell.
        return [[$this->heading], [$this->subheading], ...array_map(fn (array $row) => $row === [] ? [''] : $row, $this->rows)];
    }

    public function title(): string
    {
        // Excel allows 31 characters and no []:*?/\ in a sheet name.
        return mb_substr(preg_replace('/[\[\]:*?\/\\\\]/', ' ', $this->sheetTitle), 0, 31);
    }

    public function styles(Worksheet $sheet): array
    {
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(15)->getColor()->setRGB('1A5FD0');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->getColor()->setRGB('56627A');

        $last = $sheet->getHighestColumn();
        foreach ($this->headerRows as $row) {
            $style = $sheet->getStyle("A{$row}:{$last}{$row}");
            $style->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1A5FD0');
        }
        foreach ($this->sectionRows as $row) {
            $style = $sheet->getStyle("A{$row}:{$last}{$row}");
            $style->getFont()->setBold(true);
            $style->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('E4EDFC');
        }
        $rows = $sheet->getHighestRow();
        foreach ($this->percentColumns as $target) {
            $range = preg_match('/\d/', $target) ? $target : "{$target}3:{$target}{$rows}";
            $sheet->getStyle($range)->getNumberFormat()->setFormatCode('0.0%');
        }
        $sheet->freezePane('A3');

        return [];
    }
}
