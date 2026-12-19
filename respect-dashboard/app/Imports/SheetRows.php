<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Every row of the first sheet, keyed by its heading ("Company Id" -> company_id). Empty rows are kept, so the
 * position of a row tells its spreadsheet row number (the first data row is row 2).
 */
class SheetRows implements ToCollection, WithHeadingRow
{
    /** @var array<int, array<string, mixed>> */
    public array $rows = [];

    public function collection(Collection $rows): void
    {
        $this->rows = $rows->map(fn ($row) => $row->toArray())->all();
    }
}
