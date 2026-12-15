<?php

namespace App\Support\DataTables;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Server-side DataTables endpoint for an Eloquent query.
 *
 * Contract (what resources/js/*-management.js expects):
 *   request:  draw, start, length, search[value], order[0][column|dir], columns[i][data]
 *   response: {draw, recordsTotal, recordsFiltered, code: 200, data: [...]}
 * Each row gets `sl`, its position in the full result (1-based).
 *
 * Sorting uses the *name* of the clicked column (`columns[i][data]`), mapped
 * through a whitelist, so it never depends on column positions and never
 * puts user input into SQL.
 */
final class DataTable
{
    /** Upper bound for one request; the "export all rows" buttons ask for every matching row at once. */
    public const MAX_ROWS = 50000;

    /** @var array<string, string> column name sent by the table => database column */
    private array $sortable = [];

    /** @var array<int, string> */
    private array $searchable = [];

    private string $defaultColumn = 'id';

    private string $defaultDirection = 'desc';

    private ?Closure $transform = null;

    private ?Closure $preparePage = null;

    private function __construct(private readonly Builder $query) {}

    public static function of(Builder $query): self
    {
        return new self($query);
    }

    /** @param array<int|string, string> $columns  ['title', 'sl' => 'id', ...] */
    public function sortable(array $columns): self
    {
        foreach ($columns as $name => $column) {
            $this->sortable[is_int($name) ? $column : $name] = $column;
        }

        return $this;
    }

    /** @param array<int, string> $columns */
    public function searchable(array $columns): self
    {
        $this->searchable = $columns;

        return $this;
    }

    public function defaultOrder(string $column, string $direction = 'desc'): self
    {
        $this->defaultColumn = $column;
        $this->defaultDirection = $direction;

        return $this;
    }

    /** @param Closure(Model): array<string, mixed> $transform */
    public function transform(Closure $transform): self
    {
        $this->transform = $transform;

        return $this;
    }

    /**
     * Runs once with the page of models before they are transformed, to load
     * what the rows need in one query instead of one per row.
     *
     * @param  Closure(\Illuminate\Database\Eloquent\Collection): void  $prepare
     */
    public function preparePage(Closure $prepare): self
    {
        $this->preparePage = $prepare;

        return $this;
    }

    public function respond(Request $request): JsonResponse
    {
        $total = (clone $this->query)->count();

        $filtered = clone $this->query;
        $search = trim((string) $request->input('search.value', ''));
        if ($search !== '' && $this->searchable !== []) {
            $filtered->where(function (Builder $q) use ($search) {
                foreach ($this->searchable as $column) {
                    $q->orWhere($column, 'LIKE', '%'.addcslashes($search, '%_\\').'%');
                }
            });
        }
        $filteredCount = $search === '' ? $total : (clone $filtered)->count();

        [$column, $direction] = $this->ordering($request);
        $start = max(0, (int) $request->input('start', 0));
        $length = (int) $request->input('length', 10);

        $filtered->orderBy($column, $direction);
        if ($column !== 'id') {
            $filtered->orderBy($filtered->getModel()->getQualifiedKeyName(), 'desc');
        }
        if ($length > 0) {
            $filtered->offset($start)->limit(min($length, self::MAX_ROWS));
        }

        $page = $filtered->get();
        if ($this->preparePage) {
            ($this->preparePage)($page);
        }

        $rows = $page->values()->map(function (Model $model, int $index) use ($start) {
            $row = $this->transform ? ($this->transform)($model) : $model->toArray();

            return ['sl' => $start + $index + 1] + $row;
        });

        return response()->json([
            'draw' => (int) $request->input('draw'),
            'recordsTotal' => $total,
            'recordsFiltered' => $filteredCount,
            'code' => 200,
            'data' => $rows,
        ]);
    }

    /** @return array{0: string, 1: string} */
    private function ordering(Request $request): array
    {
        $index = $request->input('order.0.column');
        $name = $index === null ? null : $request->input("columns.{$index}.data");
        $direction = strtolower((string) $request->input('order.0.dir')) === 'asc' ? 'asc' : 'desc';

        if (is_string($name) && isset($this->sortable[$name])) {
            return [$this->sortable[$name], $direction];
        }

        return [$this->defaultColumn, $this->defaultDirection];
    }
}
