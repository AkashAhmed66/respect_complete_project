<?php

namespace App\Http\Resources;

use App\Models\User;
use App\Support\Timezone;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;

/**
 * Ticket rows are real timestamps written in the application timezone; the API shows them in the
 * caller's factory timezone.
 */
final class TicketTime
{
    public static function zoneFor(Request $request): string
    {
        /** @var User|null $user */
        $user = $request->user();

        // getRawOriginal: Factory's `getTimezoneAttribute` accessor also shadows the `time_zone` column
        // (PHP method names are case-insensitive) and cannot be read through the magic getter.
        return Timezone::valid($user?->loadMissing('factory')->factory?->getRawOriginal('time_zone'));
    }

    public static function iso(mixed $moment, string $zone): ?string
    {
        if ($moment === null || $moment === '') {
            return null;
        }

        $moment = $moment instanceof CarbonInterface
            ? CarbonImmutable::instance($moment)
            : CarbonImmutable::parse($moment, config('app.timezone'));

        return $moment->setTimezone($zone)->toIso8601String();
    }
}
