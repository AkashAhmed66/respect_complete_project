<?php

namespace App\Services\Content;

use App\Models\User;
use App\Support\Timezone;

/** The caller's factory clock: content dates are naive local times in the factory's timezone. */
final class Viewer
{
    public static function zone(User $user): string
    {
        $user->loadMissing('factory');

        // getRawOriginal: Factory's `timezone` accessor also shadows the `time_zone` column.
        return Timezone::valid($user->factory?->getRawOriginal('time_zone'));
    }

    public static function nowLocal(User $user): string
    {
        return Timezone::nowLocal(self::zone($user));
    }
}
