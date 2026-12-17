<?php

namespace App\Exports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The rows of a content page (notices, tips, trainings, quizzes, surveys) as a spreadsheet, for the filters
 * and search currently applied. Each column is a heading and a closure that reads the value off the item.
 */
class ContentExport extends TitledSheetExport
{
    /** More than any page lists; a safety net, like the tables' own cap. */
    private const MAX_ROWS = 50000;

    /** @param  array<string, callable>  $columns  heading => fn (Model): mixed */
    public function __construct(
        private readonly Builder $query,
        private readonly string $heading,
        private readonly array $columns,
    ) {}

    protected function sheetHeading(): string
    {
        return $this->heading;
    }

    protected function columns(): array
    {
        return array_keys($this->columns);
    }

    protected function values(mixed $row): array
    {
        return array_map(fn (callable $read) => $read($row), array_values($this->columns));
    }

    protected function wrapColumns(): bool
    {
        return true;
    }

    public function collection(): Collection
    {
        return $this->query->orderByDesc('id')->limit(self::MAX_ROWS)->get();
    }
}
