<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Who may see a piece of content. Applied in SQL so the API never loads (or sends) rows the
 * caller cannot see:
 *
 *  - the publish date has passed (compared in the caller's factory timezone), and
 *  - it is for all factories (factory_id = 0), or it is for the caller's factory AND targets
 *    the caller's department, or a super admin sent it to several factories (factory_id = -1, rows in
 *    `content_targets`) and one of them is the caller's factory and covers the caller's department (or all
 *    of that factory's departments).
 *
 * `departments` is free text written by the dashboard ("HR,   Production") so it is normalised
 * before matching.
 */
trait VisibleToUser
{
    /** factory_id of an item a super admin sent to chosen factories. */
    public const TARGETED = -1;

    /** @param string $nowLocal naive `Y-m-d H:i:s` in the caller's factory timezone */
    public function scopeVisibleTo(Builder $query, User $user, string $nowLocal): Builder
    {
        $table = $this->getTable();
        $department = $user->departmentName();

        return $query
            ->where("{$table}.date", '<=', $nowLocal)
            ->where(function (Builder $audience) use ($table, $user, $department) {
                $audience->where("{$table}.factory_id", 0);

                if ($department !== null) {
                    $audience->orWhere(function (Builder $factory) use ($table, $user, $department) {
                        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $department);
                        $factory->where("{$table}.factory_id", $user->factory_id)
                            ->whereRaw(
                                "CONCAT(',', REGEXP_REPLACE(TRIM({$table}.departments), '[[:space:]]*,[[:space:]]*', ','), ',') LIKE ?",
                                ['%,'.$escaped.',%'],
                            );
                    });
                }

                $audience->orWhere(function (Builder $targeted) use ($table, $user, $department) {
                    $targeted->where("{$table}.factory_id", self::TARGETED)
                        ->whereExists(function ($sub) use ($table, $user, $department) {
                            $sub->selectRaw('1')->from('content_targets')
                                ->whereColumn('content_targets.content_id', "{$table}.id")
                                ->where('content_targets.content_type', $table)
                                ->where('content_targets.factory_id', $user->factory_id)
                                ->where(function ($covers) use ($department) {
                                    // No departments listed: every worker of that factory.
                                    $covers->whereNull('content_targets.departments')->orWhereRaw("TRIM(content_targets.departments) = ''");
                                    if ($department !== null) {
                                        $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $department);
                                        $covers->orWhereRaw(
                                            "CONCAT(',', REGEXP_REPLACE(TRIM(content_targets.departments), '[[:space:]]*,[[:space:]]*', ','), ',') LIKE ?",
                                            ['%,'.$escaped.',%'],
                                        );
                                    }
                                });
                        });
                });
            });
    }

    /** Items for a factory without looking at departments (the old app's lists): its own, everyone's and the ones sent to it. */
    public function scopeSentToFactory(Builder $query, int $factoryId): Builder
    {
        $table = $this->getTable();

        return $query->where(function (Builder $any) use ($table, $factoryId) {
            $any->whereIn("{$table}.factory_id", [$factoryId, 0])
                ->orWhere(fn (Builder $targeted) => $targeted->where("{$table}.factory_id", self::TARGETED)
                    ->whereExists(fn ($sub) => $sub->selectRaw('1')->from('content_targets')
                        ->whereColumn('content_targets.content_id', "{$table}.id")
                        ->where('content_targets.content_type', $table)
                        ->where('content_targets.factory_id', $factoryId)));
        });
    }

    /** The targeted departments as a clean array. */
    public function departmentList(): array
    {
        $raw = (string) $this->getRawOriginal('departments');
        if (trim($raw) === '') {
            return [];
        }

        return array_values(array_filter(array_map('trim', explode(',', $raw)), fn ($d) => $d !== ''));
    }
}
