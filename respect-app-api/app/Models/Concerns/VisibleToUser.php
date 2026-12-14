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
 *    the caller's department.
 *
 * `departments` is free text written by the dashboard ("HR,   Production") so it is normalised
 * before matching.
 */
trait VisibleToUser
{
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
