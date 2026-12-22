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
 */
class FactoryStats
{
    /** Months shown in the grievance trend, newest last. */
    private const TREND_MONTHS = 6;

    /** @return array<string, mixed> */
    public function forFactory(?int $factoryId): array
    {
        $platform = $factoryId === 0;
        $inScope = fn (Builder $query, string $column = 'factory_id') => $platform ? $query : $query->where($column, $factoryId);

        $members = fn () => $inScope($this->workers());
        // The latest item of each kind: what reaches the factory (its own, everyone's, and what a super admin sent to
        // it), or in the platform view the ones a super admin posted for everyone or for chosen factories.
        $latest = fn (string $model) => $model::query()
            ->when($platform, fn (Builder $query) => $query->whereIn('factory_id', [0, -1]), fn (Builder $query) => $query->visibleInFactory((int) $factoryId))
            ->when(in_array($model, [Survey::class, Happiness::class], true), fn (Builder $query) => $query->where('draft', false))
            ->latest()->first();
        $responses = fn (Builder $query) => $platform ? $query : $query->where('factory_id', $factoryId);

        $notice = $latest(Notice::class);
        $tip = $latest(Tips::class);
        $training = $latest(Training::class);
        $quiz = $latest(Survey::class);
        $survey = $latest(Happiness::class);

        $seen = fn (string $type, $item) => $item
            ? NotificationQueue::query()->where('type', $type)->where('not_id', $item->id)->count()
            : 0;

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
            'notice_seen' => $seen('notice', $notice),
            'tips_seen' => $seen('tips', $tip),
            'training_seen' => $seen('training', $training),
            'survey_seen' => $quiz
                ? $responses(SurveyResponse::query())->where('survey_id', $quiz->id)->count()
                : 0,
            'ticket_count' => $tickets,
            'resolved_ticket' => $resolved,
            'open_ticket' => $tickets - $resolved,
            'happy_seen' => $survey
                ? $responses(HappyResponses::query())->where('survey_id', $survey->id)->distinct()->count('user_id')
                : 0,
            // What the engagement figures refer to, so the dashboard can say "latest notice: Holiday".
            'latest' => [
                'notice' => $notice?->title,
                'tips' => $tip?->title,
                'training' => $training?->title,
                'quiz' => $quiz?->title,
                'survey' => $survey?->title,
            ],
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
        ];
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
