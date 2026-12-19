<?php

namespace App\Support\Tasks;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Loads the records a person saw in a list when they pressed Download, in that order. The controller records only
 * their ids (already scoped to the person's factory and filters), so the worker never re-runs a request's filters
 * and a person who switches factory meanwhile cannot change what is exported.
 */
trait LoadsByIds
{
    protected ?TaskProgress $progress = null;

    public function reportTo(TaskProgress $progress): void
    {
        $this->progress = $progress;
    }

    /**
     * @param  array<int, int>  $ids
     * @return Collection<int, \Illuminate\Database\Eloquent\Model> in the order of `$ids`; ids that no longer exist are skipped
     */
    protected function loadByIds(Builder $query, array $ids, int $chunk = 1000): Collection
    {
        $this->progress?->rows('Collecting the rows', count($ids), 2, 10);

        $found = [];
        foreach (array_chunk($ids, $chunk) as $part) {
            foreach ((clone $query)->whereIn($query->getModel()->getQualifiedKeyName(), $part)->get() as $model) {
                $found[$model->getKey()] = $model;
            }
            $this->progress?->tick(count($part));
        }

        return collect($ids)->map(fn ($id) => $found[$id] ?? null)->filter()->values();
    }

    /** The spreadsheet is about to be written: the bar now counts rows from 10% to 90%. */
    protected function beginWriting(int $rows): void
    {
        $this->progress?->rows('Writing rows', $rows, 10, 90);
    }
}
