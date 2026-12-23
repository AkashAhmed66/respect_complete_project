<?php

namespace App\Services\Analytics;

use App\Models\Factory;
use App\Models\Happiness;
use App\Models\HappyResponses;
use App\Models\Notice;
use App\Models\NotificationQueue;
use App\Models\Role;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\Ticket;
use App\Models\Tips;
use App\Models\Training;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Figures for the analytics dashboard, for one factory or, in the platform view (factory 0), for every factory:
 * head count, how many workers saw the latest notice / tip / training and took the latest quiz and survey,
 * grievance totals, a six-month grievance trend and the busiest topics, content published, and (platform view
 * only) a factory-by-factory comparison.
 *
 * Engagement in the platform view adds up every factory: each factory's latest item of a kind (its own, everyone's or
 * one a super admin sent it), against that factory's workers. So the cards are never empty just because a super admin
 * has not posted anything for everyone.
 */
class FactoryStats
{
    /** Months shown in the grievance trend, newest last. */
    private const TREND_MONTHS = 6;

    /** Each kind of content on the engagement cards: its model, and the notification_queues type that marks it seen. */
    private const KINDS = [
        'notice' => [Notice::class, 'notice'],
        'tips' => [Tips::class, 'tips'],
        'training' => [Training::class, 'training'],
        'quiz' => [Survey::class, null],
        'survey' => [Happiness::class, null],
    ];

    private const NOUNS = ['notice' => 'notice', 'tips' => 'tip', 'training' => 'training', 'quiz' => 'quiz', 'survey' => 'survey'];

    /** @var array<int, array<string, array{item: ?object, seen: int}>>|null each factory's latest items, worked out once */
    private ?array $perFactory = null;

    /** @return array<string, mixed> */
    public function forFactory(?int $factoryId): array
    {
        $platform = $factoryId === 0;
        $this->perFactory = null;
        $inScope = fn (Builder $query, string $column = 'factory_id') => $platform ? $query : $query->where($column, $factoryId);

        $members = fn () => $inScope($this->workers());
        $engagement = $platform ? $this->platformEngagement() : $this->factoryEngagement((int) $factoryId);

        $genders = $members()->selectRaw('gender, count(*) as total')->groupBy('gender')->pluck('total', 'gender');
        $workers = $members()->count();
        $tickets = $inScope(Ticket::query())->count();
        $resolved = $inScope(Ticket::query())->where('status', 'closed')->count();

        return [
            'platform' => $platform,
            'male' => (int) ($genders['male'] ?? 0),
            'female' => (int) ($genders['female'] ?? 0),
            'other' => $workers - (int) ($genders['male'] ?? 0) - (int) ($genders['female'] ?? 0),
            'user_count' => $workers,
            'factory_count' => Factory::query()->count(),
            'notice_seen' => $engagement['notice']['seen'],
            'tips_seen' => $engagement['tips']['seen'],
            'training_seen' => $engagement['training']['seen'],
            'survey_seen' => $engagement['quiz']['seen'],
            'ticket_count' => $tickets,
            'resolved_ticket' => $resolved,
            'open_ticket' => $tickets - $resolved,
            'happy_seen' => $engagement['survey']['seen'],
            // What the engagement figures refer to, so the dashboard can say "latest notice: Holiday" (in the platform
            // view: "the latest notice in 12 of 14 factories"), and how many workers each one went to.
            'latest' => array_map(fn (array $kind) => $kind['title'], $engagement),
            'reach_base' => array_map(fn (array $kind) => $kind['workers'], $engagement),
            'content' => [
                'Notices' => $inScope(Notice::query())->count(),
                'Tips' => $inScope(Tips::query())->count(),
                'Training' => $inScope(Training::query())->count(),
                'Quizzes' => $inScope(Survey::query())->where('draft', false)->count(),
                'Surveys' => $inScope(Happiness::query())->where('draft', false)->count(),
            ],
            'trend' => $this->trend($inScope),
            'topics' => $this->topics($inScope),
            'factories' => $platform ? $this->factoryComparison() : [],
            'factory_table' => $platform ? $this->factoryTable() : [],
        ];
    }

    /** @return array<string, array{seen: int, workers: int, title: ?string}> the latest item of each kind in one factory */
    private function factoryEngagement(int $factoryId): array
    {
        $workers = $this->workers()->where('factory_id', $factoryId)->count();
        $result = [];
        foreach (self::KINDS as $kind => [$model]) {
            $item = $this->latestIn($model, $factoryId);
            $result[$kind] = [
                'seen' => $item ? $this->seenBy($kind, $item, $factoryId) : 0,
                'workers' => $workers,
                'title' => $item?->title,
            ];
        }

        return $result;
    }

    /** @return array<string, array{seen: int, workers: int, title: ?string}> each factory's latest item, added up */
    private function platformEngagement(): array
    {
        $factories = $this->perFactory();
        $workers = $this->workers()->where('factory_id', '>', 0)->selectRaw('factory_id, count(*) as total')
            ->groupBy('factory_id')->pluck('total', 'factory_id');

        $result = [];
        foreach (array_keys(self::KINDS) as $kind) {
            $seen = 0;
            $reached = 0;
            $with = 0;
            foreach ($factories as $id => $kinds) {
                if ($kinds[$kind]['item'] === null) {
                    continue;
                }
                $with++;
                $seen += $kinds[$kind]['seen'];
                $reached += (int) ($workers[$id] ?? 0);
            }
            $result[$kind] = [
                'seen' => $seen,
                'workers' => $reached,
                'title' => $with === 0 ? null : 'The latest '.self::NOUNS[$kind].' in '.$with.' of '.count($factories).' '.($with === 1 && count($factories) === 1 ? 'factory' : 'factories'),
            ];
        }

        return $result;
    }

    /** @return array<int, array<string, array{item: ?object, seen: int}>> the latest item of each kind in each factory */
    private function perFactory(): array
    {
        if ($this->perFactory !== null) {
            return $this->perFactory;
        }

        $this->perFactory = [];
        foreach (Factory::query()->orderBy('id')->pluck('id') as $id) {
            foreach (self::KINDS as $kind => [$model]) {
                $item = $this->latestIn($model, (int) $id);
                $this->perFactory[(int) $id][$kind] = ['item' => $item, 'seen' => $item ? $this->seenBy($kind, $item, (int) $id) : 0];
            }
        }

        return $this->perFactory;
    }

    /** The newest item of a kind that a factory's workers can see: its own, everyone's, and what a super admin sent it. */
    private function latestIn(string $model, int $factoryId): ?object
    {
        return $model::query()->visibleInFactory($factoryId)
            ->when(in_array($model, [Survey::class, Happiness::class], true), fn (Builder $query) => $query->where('draft', false))
            ->latest()->first(['id', 'title', 'created_at']);
    }

    /** How many of a factory's workers read (or took, or answered) an item. */
    private function seenBy(string $kind, object $item, int $factoryId): int
    {
        $workers = $this->workers()->where('factory_id', $factoryId)->select('id');
        $type = self::KINDS[$kind][1];

        $query = match ($kind) {
            'quiz' => SurveyResponse::query()->where('survey_id', $item->id),
            'survey' => HappyResponses::query()->where('survey_id', $item->id),
            default => NotificationQueue::query()->where('type', $type)->where('not_id', $item->id),
        };

        // One person who answered several questions, or opened it twice, is counted once.
        return $query->whereIn('user_id', $workers)->distinct()->count('user_id');
    }

    /**
     * Every factory side by side (platform view): workers, how many saw the latest notice and took part in the
     * latest quiz and survey, open grievances and content of its own.
     *
     * @return list<array<string, mixed>>
     */
    private function factoryTable(): array
    {
        $workers = $this->workers()->where('factory_id', '>', 0)->selectRaw('factory_id, count(*) as total')
            ->groupBy('factory_id')->pluck('total', 'factory_id');
        $open = Ticket::query()->where(fn (Builder $query) => $query->where('status', '!=', 'closed')->orWhereNull('status'))
            ->selectRaw('factory_id, count(*) as total')->groupBy('factory_id')->pluck('total', 'factory_id');
        $content = [];
        foreach (self::KINDS as [$model]) {
            $model::query()->where('factory_id', '>', 0)
                ->when(in_array($model, [Survey::class, Happiness::class], true), fn (Builder $query) => $query->where('draft', false))
                ->selectRaw('factory_id, count(*) as total')->groupBy('factory_id')->pluck('total', 'factory_id')
                ->each(function ($total, $id) use (&$content) {
                    $content[$id] = ($content[$id] ?? 0) + (int) $total;
                });
        }

        $perFactory = $this->perFactory();
        $reach = fn (array $entry, int $people) => $entry['item'] === null ? null : ($people > 0 ? min(100, (int) round($entry['seen'] / $people * 100)) : 0);

        return Factory::query()->get(['id', 'name', 'location', 'suspand'])
            ->map(function (Factory $factory) use ($workers, $open, $content, $perFactory, $reach) {
                $people = (int) ($workers[$factory->id] ?? 0);
                $kinds = $perFactory[$factory->id] ?? [];

                return [
                    'id' => $factory->id,
                    'name' => $factory->name,
                    'location' => $factory->location,
                    'suspended' => (int) $factory->suspand === 1,
                    'workers' => $people,
                    'notice' => isset($kinds['notice']) ? $reach($kinds['notice'], $people) : null,
                    'quiz' => isset($kinds['quiz']) ? $reach($kinds['quiz'], $people) : null,
                    'survey' => isset($kinds['survey']) ? $reach($kinds['survey'], $people) : null,
                    'open' => (int) ($open[$factory->id] ?? 0),
                    'content' => (int) ($content[$factory->id] ?? 0),
                ];
            })
            ->sortByDesc('workers')
            ->values()
            ->all();
    }

    /** Workers are the accounts that use the mobile app: every role without dashboard access. */
    private function workers(): Builder
    {
        return User::query()->whereNotIn('roleId', Role::idsWithAnyPermission(['dashboard.access']));
    }

    /**
     * Grievances opened and resolved per month for the last months. A grievance counts as resolved in the month it
     * was last updated while closed.
     *
     * @return array{labels: array<int, string>, opened: array<int, int>, resolved: array<int, int>}
     */
    private function trend(callable $inScope): array
    {
        $start = Carbon::now()->startOfMonth()->subMonths(self::TREND_MONTHS - 1);
        $months = collect(range(0, self::TREND_MONTHS - 1))->map(fn (int $i) => $start->copy()->addMonths($i));

        $count = fn (string $dateColumn, ?string $status = null) => $inScope(Ticket::query())
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->where($dateColumn, '>=', $start)
            ->selectRaw("DATE_FORMAT({$dateColumn}, '%Y-%m') as month, count(*) as total")
            ->groupBy('month')
            ->pluck('total', 'month');

        $opened = $count('created_at');
        $closed = $count('updated_at', 'closed');

        return [
            'labels' => $months->map(fn (Carbon $month) => $month->format('M'))->all(),
            'opened' => $months->map(fn (Carbon $month) => (int) ($opened[$month->format('Y-m')] ?? 0))->all(),
            'resolved' => $months->map(fn (Carbon $month) => (int) ($closed[$month->format('Y-m')] ?? 0))->all(),
        ];
    }

    /** The five topics workers raise most, as [topic => count]. */
    private function topics(callable $inScope): array
    {
        return $inScope(Ticket::query())
            ->selectRaw('topic, count(*) as total')
            ->whereNotNull('topic')
            ->groupBy('topic')
            ->orderByDesc('total')
            ->limit(5)
            ->pluck('total', 'topic')
            ->map(fn ($total) => (int) $total)
            ->all();
    }

    /**
     * Workers and open grievances for the biggest factories (platform view).
     *
     * @return array<int, array{name: string, workers: int, open: int}>
     */
    private function factoryComparison(): array
    {
        $workers = $this->workers()->selectRaw('factory_id, count(*) as total')->groupBy('factory_id')->pluck('total', 'factory_id');
        $open = Ticket::query()->where(fn (Builder $query) => $query->where('status', '!=', 'closed')->orWhereNull('status'))
            ->selectRaw('factory_id, count(*) as total')->groupBy('factory_id')->pluck('total', 'factory_id');

        return Factory::query()->get(['id', 'name'])
            ->map(fn (Factory $factory) => [
                'name' => $factory->name,
                'workers' => (int) ($workers[$factory->id] ?? 0),
                'open' => (int) ($open[$factory->id] ?? 0),
            ])
            ->sortByDesc('workers')
            ->take(8)
            ->values()
            ->all();
    }
}
