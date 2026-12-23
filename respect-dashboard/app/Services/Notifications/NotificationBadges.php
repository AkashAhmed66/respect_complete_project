<?php

namespace App\Services\Notifications;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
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
        $this->adjust($counter, [['factory_id' => $factoryId, 'departments' => $departments, 'all' => false]], +1);
    }

    public function withdrawn(string $counter, ?int $factoryId, ?string $departments): void
    {
        $this->adjust($counter, [['factory_id' => $factoryId, 'departments' => $departments, 'all' => false]], -1);
    }

    /**
     * Raise the badge of everyone an item goes to. `$audience` is HasAudience::audience(): one entry per factory
     * (0 = every factory), with its departments, or `all` for the whole factory.
     *
     * @param  array<int, array{factory_id: ?int, departments: ?string, all?: bool}>  $audience
     */
    public function publishedTo(string $counter, array $audience): void
    {
        $this->adjust($counter, $audience, +1);
    }

    /** @param  array<int, array{factory_id: ?int, departments: ?string, all?: bool}>  $audience */
    public function withdrawnFrom(string $counter, array $audience): void
    {
        $this->adjust($counter, $audience, -1);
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

    /** The people one audience entry stands for, or null when it stands for nobody. */
    private function recipients(array $entry): ?Builder
    {
        $factory = $entry['factory_id'] ?? null;
        if ($factory === null) {
            return null;
        }
        if ((int) $factory === 0) {
            return User::query()->where('factory_id', '>', 0);
        }

        $query = User::query()->where('factory_id', $factory);
        if ($entry['all'] ?? false) {
            return $query;
        }
        $names = array_values(array_filter(array_map('trim', explode(',', (string) ($entry['departments'] ?? '')))));

        return $names === [] ? null : $query->whereIn('department', $names);
    }

    /** @param  array<int, array{factory_id: ?int, departments: ?string, all?: bool}>  $audience */
    private function adjust(string $counter, array $audience, int $step): void
    {
        if (! in_array($counter, self::COUNTERS, true)) {
            throw new InvalidArgumentException("Unknown badge counter [{$counter}].");
        }

        $more = in_array($counter, self::MORE_TAB, true) ? 1 : 0;
        $now = now()->format('Y-m-d H:i:s');
        $change = fn (string $column, int $amount) => $step > 0
            ? "IFNULL({$column}, 0) + {$amount}"
            : "GREATEST(IFNULL({$column}, 0) - {$amount}, 0)";
        $initial = $step > 0 ? 1 : 0;

        foreach ($audience as $entry) {
            $recipients = $this->recipients($entry);
            if ($recipients === null) {
                continue;
            }

            $recipients->select(['id', 'factory_id'])
                ->chunkById(500, function ($users) use ($counter, $more, $now, $change, $initial) {
                    $rows = $users->map(fn ($user) => [
                        'user_id' => $user->id,
                        'factory_id' => $user->factory_id,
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
}
