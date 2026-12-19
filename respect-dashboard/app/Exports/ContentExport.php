<?php

namespace App\Exports;

use App\Http\Controllers\Content\ContentController;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * The rows of a content page (notices, tips, trainings, quizzes, surveys) as a spreadsheet, for the filters
 * and search that were applied when Download was pressed. Each column is a heading and a closure that reads the
 * value off the item. The worker builds it from the item ids and the page's controller (contentExport()).
 */
class ContentExport extends TitledSheetExport
{
    /** @param  array<string, callable>  $columns  heading => fn (Model): mixed */
    public function __construct(
        private readonly Builder $query,
        private readonly string $heading,
        private readonly array $columns,
        /** @var array<int, int> ids of the items to list, newest first */
        private readonly array $ids,
    ) {}

    public static function fromPayload(array $args): static
    {
        $controller = $args['controller'] ?? '';
        if (! is_string($controller) || ! is_subclass_of($controller, ContentController::class)) {
            throw new InvalidArgumentException('Unknown content page.');
        }

        return app($controller)->contentExport(array_map('intval', $args['ids']), (bool) ($args['platform'] ?? false));
    }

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
        $items = $this->loadByIds($this->query, $this->ids);
        $this->beginWriting($items->count());

        return $items;
    }
}
