<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Throwable;

/**
 * The database stores content dates as *naive* local times in the factory's timezone
 * (the dashboard writes `now()->setTimezone($factory->time_zone)`), so they must be interpreted
 * in that zone – never as UTC.
 */
final class Timezone
{
    public const FALLBACK = 'UTC';

    public static function valid(?string $zone): string
    {
        if (! $zone) {
            return self::FALLBACK;
        }
        try {
            new \DateTimeZone($zone);

            return $zone;
        } catch (Throwable) {
            return self::FALLBACK;
        }
    }

    /** "Now" as the naive `Y-m-d H:i:s` string used by the content tables, in the given zone. */
    public static function nowLocal(string $zone): string
    {
        return CarbonImmutable::now(self::valid($zone))->format('Y-m-d H:i:s');
    }

    /** Turn a naive DB datetime into an ISO-8601 string carrying the zone's UTC offset. */
    public static function toIso(?string $naive, string $zone): ?string
    {
        if (! $naive) {
            return null;
        }
        try {
            return CarbonImmutable::parse($naive, self::valid($zone))->toIso8601String();
        } catch (Throwable) {
            return null;
        }
    }

    public static function iso(?CarbonInterface $moment): ?string
    {
        return $moment?->toIso8601String();
    }
}
