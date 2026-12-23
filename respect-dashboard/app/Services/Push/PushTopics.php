<?php

namespace App\Services\Push;

use Illuminate\Support\Collection;

/**
 * Which Firebase topics a device belongs to, and which topics a piece of content goes to.
 *
 * A phone is subscribed to a few topics: `all`, its factory (`f12`) and its factory + department (`f12_d3a7f…`). Publishing
 * to a department then costs ONE Firebase call however many phones are in it, because Firebase does the fan-out. (Sending
 * to each device costs one call per device: about 13 ms each, so 500 phones take ~7 s.)
 *
 * Department names are free text ("Quality Control", "ঢাকা"), and a topic name only allows `[A-Za-z0-9-_.~%]`, so a
 * department is named by a short hash of its name. The match is the one the database makes (`TRIM`, and the
 * case-insensitive collation), so a person is in a topic exactly when the old per-device query put them in the audience.
 */
final class PushTopics
{
    public const EVERYONE = 'all';

    /** The topic of everyone in a factory, whatever their department. */
    public static function factory(int $factoryId): string
    {
        return 'f'.$factoryId;
    }

    /** The topic of one department of a factory. */
    public static function department(int $factoryId, string $department): string
    {
        return 'f'.$factoryId.'_d'.substr(sha1(self::key($department)), 0, 12);
    }

    /** A department as the database compares it: trimmed and case-insensitive. */
    public static function key(?string $department): string
    {
        return mb_strtolower(trim((string) $department));
    }

    /**
     * The topics a person's device is subscribed to.
     *
     * @return list<string>
     */
    public static function forUser(?int $factoryId, ?string $department): array
    {
        $topics = [self::EVERYONE];
        if ($factoryId !== null && $factoryId > 0) {
            $topics[] = self::factory($factoryId);
            if (self::key($department) !== '') {
                $topics[] = self::department($factoryId, $department);
            }
        }

        return $topics;
    }

    /**
     * The topics a piece of content goes to. They are disjoint for any one person (a topic that is already covered by a
     * wider one is dropped), so nobody is notified twice. No topics = nobody (a factory item with no department chosen).
     *
     * @param  object  $item  factory_id (0 = everyone, -1 = chosen factories), departments (text) and audience (list)
     * @return list<string>
     */
    public static function forAudience(object $item): array
    {
        $entries = ! empty($item->audience) && is_array($item->audience)
            ? array_map(fn ($entry) => (array) $entry, $item->audience)
            : [['factory_id' => (int) $item->factory_id, 'departments' => $item->departments ?? null, 'all' => false]];

        $everyone = false;
        $factories = [];
        $departments = [];
        foreach ($entries as $entry) {
            $factory = (int) ($entry['factory_id'] ?? 0);
            if ($factory === 0) {
                $everyone = true;
            } elseif ($entry['all'] ?? false) {
                $factories[$factory] = true;
            } else {
                foreach (self::names((string) ($entry['departments'] ?? '')) as $name) {
                    $departments[$factory][self::department($factory, $name)] = true;
                }
            }
        }

        if ($everyone) {
            return [self::EVERYONE];
        }

        $topics = [];
        foreach (array_keys($factories) as $factory) {
            $topics[] = self::factory($factory);
        }
        foreach ($departments as $factory => $names) {
            if (! isset($factories[$factory])) {
                array_push($topics, ...array_keys($names));
            }
        }

        return $topics;
    }

    /** @return Collection<int, string> the department names of a stored comma list, trimmed, no blanks, no repeats */
    private static function names(string $csv): Collection
    {
        return collect(explode(',', $csv))->map(fn ($name) => trim($name))->filter()->unique(fn ($name) => self::key($name))->values();
    }
}
