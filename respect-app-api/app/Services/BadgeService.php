<?php

namespace App\Services;

use App\Models\NotificationCount;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class BadgeService
{
    /** @return array<string, int> counter name => value */
    public function snapshot(User $user): array
    {
        $row = NotificationCount::where('user_id', $user->id)->first();

        $result = [];
        foreach (NotificationCount::COLUMNS as $name => $column) {
            $result[$name] = (int) ($row?->{$column} ?? 0);
        }

        return $result;
    }

    /**
     * The user opened a section: zero its badge. Quiz / survey / training also feed the "more" tab,
     * so opening one of them lowers that badge by one (never below zero) – same rule as the legacy API.
     */
    public function reset(User $user, string $counter): void
    {
        $column = NotificationCount::COLUMNS[$counter];
        $alsoMore = in_array($counter, ['quiz', 'survey', 'training'], true) ? 1 : 0;

        // One row per user (unique index): create it if missing, then update atomically.
        DB::table('notification_counts')->insertOrIgnore([
            'user_id' => $user->id,
            'factory_id' => $user->factory_id ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('notification_counts')->where('user_id', $user->id)->update([
            $column => 0,
            'more_count' => DB::raw("GREATEST(IFNULL(more_count, 0) - {$alsoMore}, 0)"),
            'updated_at' => now(),
        ]);
    }
}
