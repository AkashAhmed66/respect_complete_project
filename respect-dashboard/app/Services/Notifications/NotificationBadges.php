<?php

namespace App\Services\Notifications;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Unread badges shown in the mobile app (`notification_counts`, one row per
 * user). Publishing content raises the badge of everyone in its factory and
 * departments; deleting it lowers it again (never below zero). Quizzes,
 * surveys and trainings also count towards the "More" tab badge.
 */
class NotificationBadges
{
    public const COUNTERS = ['notice_count', 'tips_count', 'quiz_count', 'survey_count', 'ticket_count', 'training_count'];

    private const MORE_TAB = ['quiz_count', 'survey_count', 'training_count'];

    public function published(string $counter, ?int $factoryId, ?string $departments): void
    {
        $this->adjust($counter, $factoryId, $departments, +1);
    }

    public function withdrawn(string $counter, ?int $factoryId, ?string $departments): void
    {
        $this->adjust($counter, $factoryId, $departments, -1);
    }

    /** One more unread item for a single user (for example an admin's reply to their grievance). */
    public function raiseFor(string $counter, int $userId, ?int $factoryId): void
    {
        if (! in_array($counter, self::COUNTERS, true)) {
            throw new InvalidArgumentException("Unknown badge counter [{$counter}].");
        }

        $now = now()->format('Y-m-d H:i:s');
        // `$counter` is whitelisted above, so it is safe in raw SQL.
        DB::table('notification_counts')->upsert([[
            'user_id' => $userId,
            'factory_id' => $factoryId ?? 0,
            $counter => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]], ['user_id'], [
            $counter => DB::raw("IFNULL({$counter}, 0) + 1"),
            'updated_at' => DB::raw('VALUES(updated_at)'),
        ]);
    }

    private function adjust(string $counter, ?int $factoryId, ?string $departments, int $step): void
    {
        if (! in_array($counter, self::COUNTERS, true)) {
            throw new InvalidArgumentException("Unknown badge counter [{$counter}].");
        }

        $names = array_values(array_filter(array_map('trim', explode(',', (string) $departments))));
        if ($factoryId === null || $names === []) {
            return;
        }

        $more = in_array($counter, self::MORE_TAB, true) ? 1 : 0;
        $now = now()->format('Y-m-d H:i:s');
        $change = fn (string $column, int $amount) => $step > 0
            ? "IFNULL({$column}, 0) + {$amount}"
            : "GREATEST(IFNULL({$column}, 0) - {$amount}, 0)";
        $initial = $step > 0 ? 1 : 0;

        User::query()->where('factory_id', $factoryId)->whereIn('department', $names)
            ->select('id')
            ->chunkById(500, function ($users) use ($counter, $factoryId, $more, $now, $change, $initial) {
                $rows = $users->map(fn ($user) => [
                    'user_id' => $user->id,
                    'factory_id' => $factoryId,
                    $counter => $initial,
                    'more_count' => $initial * $more,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all();

                // `$counter` is whitelisted above, so it is safe in raw SQL.
                DB::table('notification_counts')->upsert($rows, ['user_id'], [
                    $counter => DB::raw($change($counter, 1)),
                    'more_count' => DB::raw($change('more_count', $more)),
                    'factory_id' => DB::raw('VALUES(factory_id)'),
                    'updated_at' => DB::raw('VALUES(updated_at)'),
                ]);
            });
    }
}
