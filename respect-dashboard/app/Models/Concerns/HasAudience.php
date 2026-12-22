<?php

namespace App\Models\Concerns;

use App\Models\ContentTarget;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Who a piece of content (notice, tip, training, quiz, survey) is for.
 *
 *  - an ordinary item belongs to one factory (`factory_id`) and its departments (`departments`);
 *  - `factory_id = 0`: everyone;
 *  - `factory_id = -1` (TARGETED): posted by a super admin to chosen factories, see `content_targets`.
 */
trait HasAudience
{
    public const TARGETED = -1;

    public function targets(): HasMany
    {
        return $this->hasMany(ContentTarget::class, 'content_id')->where('content_type', $this->getTable());
    }

    public function isTargeted(): bool
    {
        return (int) $this->factory_id === self::TARGETED;
    }

    /**
     * Where the item goes, as a list of audiences: `factory_id` (0 = everyone), `departments` (the stored text) and
     * `all` (true: every worker of that factory, whatever their department).
     *
     * @return array<int, array{factory_id: int, departments: ?string, all: bool}>
     */
    public function audience(): array
    {
        $factory = (int) $this->factory_id;

        if ($factory === self::TARGETED) {
            return $this->targets->map(fn (ContentTarget $target) => [
                'factory_id' => $target->factory_id,
                'departments' => $target->departments,
                'all' => trim((string) $target->departments) === '',
            ])->all();
        }
        if ($factory === 0) {
            return [['factory_id' => 0, 'departments' => null, 'all' => true]];
        }

        return [['factory_id' => $factory, 'departments' => $this->departments, 'all' => false]];
    }

    /** Items a factory's people may see: its own, everyone's, and the ones a super admin sent to it. */
    public function scopeVisibleInFactory(Builder $query, int $factoryId): Builder
    {
        $table = $this->getTable();

        return $query->where(function (Builder $visible) use ($table, $factoryId) {
            $visible->whereIn("{$table}.factory_id", [$factoryId, 0])
                ->orWhere(function (Builder $targeted) use ($table, $factoryId) {
                    $targeted->where("{$table}.factory_id", self::TARGETED)
                        ->whereExists(fn ($sub) => $sub->selectRaw('1')->from('content_targets')
                            ->whereColumn('content_targets.content_id', "{$table}.id")
                            ->where('content_targets.content_type', $table)
                            ->where('content_targets.factory_id', $factoryId));
                });
        });
    }

    /** Items whose audience includes the named department (of the factory in view, when there is one). */
    public function scopeForDepartment(Builder $query, string $department, ?int $factoryId = null): Builder
    {
        $table = $this->getTable();
        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $department);
        $match = fn (string $column) => "CONCAT(',', REGEXP_REPLACE(TRIM({$column}), '[[:space:]]*,[[:space:]]*', ','), ',') LIKE ?";

        return $query->where(function (Builder $any) use ($table, $escaped, $match, $factoryId) {
            $any->whereRaw($match("{$table}.departments"), ['%,'.$escaped.',%'])
                ->orWhereExists(function ($sub) use ($table, $escaped, $match, $factoryId) {
                    $sub->selectRaw('1')->from('content_targets')
                        ->whereColumn('content_targets.content_id', "{$table}.id")
                        ->where('content_targets.content_type', $table)
                        ->when($factoryId, fn ($q) => $q->where('content_targets.factory_id', $factoryId))
                        ->whereRaw($match('content_targets.departments'), ['%,'.$escaped.',%']);
                });
        });
    }
}
