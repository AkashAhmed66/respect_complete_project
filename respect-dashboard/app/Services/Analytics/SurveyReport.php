<?php

namespace App\Services\Analytics;

use App\Http\Controllers\Content\SurveyQuestionController;
use App\Models\Factory;
use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Everything the satisfaction survey report shows, worked out once: who it was sent to, who answered, how each
 * question was answered, participation by department and day. The page, the Excel workbook and the printable PDF all
 * read this, so they always agree.
 *
 * Answers are only ever shown added up: nobody's own answer appears anywhere in the report.
 */
final class SurveyReport
{
    /** A colour per option number: 1 = best ... 5 = worst on the standard question set, neutral colours after that. */
    public const OPTION_COLORS = ['#2E9E5B', '#8BC34A', '#F2C230', '#F08C2E', '#E04848', '#2196F3', '#9C27B0', '#00ACC1', '#8D6E63', '#607D8B'];

    public static function color(int $option): string
    {
        return self::OPTION_COLORS[($option - 1) % count(self::OPTION_COLORS)];
    }

    /**
     * @return array{
     *   survey: array<string, mixed>,
     *   totals: array<string, mixed>,
     *   questions: list<array<string, mixed>>,
     *   departments: list<array<string, mixed>>,
     *   timeline: list<array{date: string, respondents: int}>,
     *   generated_at: string
     * }
     */
    public function build(Happiness $survey, ?string $localNow = null): array
    {
        $now = $localNow ?? now()->format('Y-m-d H:i:s');
        $responses = DB::table('happiness_responses')->where('survey_id', $survey->id);

        $respondents = (clone $responses)->distinct()->count('user_id');
        $answers = (clone $responses)->count();
        $range = (clone $responses)->selectRaw('MIN(created_at) AS first, MAX(created_at) AS last')->first();
        $invited = $this->audience($survey)?->count() ?? 0;
        $questions = $this->questions($survey, $respondents);

        return [
            'survey' => [
                'id' => $survey->id,
                'title' => $survey->title,
                'category' => $survey->category,
                'status' => $this->status($survey, $now),
                'published_at' => $survey->date,
                'ends_at' => $survey->endDate,
                'audience' => $this->describeAudience($survey),
                'from_super_admin' => (bool) $survey->by_platform,
            ],
            'totals' => [
                'invited' => $invited,
                'respondents' => $respondents,
                'response_rate' => $invited > 0 ? round(min(100, $respondents / $invited * 100), 1) : null,
                'not_responded' => max(0, $invited - $respondents),
                'questions' => count($questions),
                'answers' => $answers,
                'first_response' => $range?->first,
                'last_response' => $range?->last,
            ],
            'questions' => $questions,
            'departments' => $this->departments($survey),
            'timeline' => $this->timeline($survey),
            'generated_at' => $now,
        ];
    }

    /** Draft, scheduled (published later), open, or closed (past its end date). */
    private function status(Happiness $survey, string $now): array
    {
        [$key, $label] = match (true) {
            (bool) $survey->draft => ['draft', 'Draft'],
            $survey->date && $survey->date > $now => ['scheduled', 'Scheduled'],
            $survey->endDate && $survey->endDate < $now => ['closed', 'Closed'],
            default => ['open', 'Open'],
        };

        return ['key' => $key, 'label' => $label];
    }

    /** Who it was sent to, in words: "All factories", "Factory A: Production, Quality", "Factory B (everyone)". */
    private function describeAudience(Happiness $survey): string
    {
        $entries = $survey->audience();
        $names = Factory::query()->whereIn('id', array_column($entries, 'factory_id'))->pluck('name', 'id');

        $parts = [];
        foreach ($entries as $entry) {
            $factory = (int) $entry['factory_id'];
            if ($factory === 0) {
                return 'All factories';
            }
            $name = $names[$factory] ?? 'Factory #'.$factory;
            $departments = $this->names($entry['departments'] ?? '');
            $parts[] = ($entry['all'] ?? false) || $departments === []
                ? $name.' (everyone)'
                : $name.': '.implode(', ', $departments);
        }

        return $parts === [] ? 'Nobody' : implode(' · ', $parts);
    }

    /** The workers the survey was sent to, or null when it was sent to nobody. */
    private function audience(Happiness $survey): ?Builder
    {
        $groups = [];
        foreach ($survey->audience() as $entry) {
            $factory = (int) $entry['factory_id'];
            if ($factory === 0) {
                return User::query()->workers()->where('factory_id', '>', 0);
            }
            $departments = $this->names($entry['departments'] ?? '');
            if (! ($entry['all'] ?? false) && $departments === []) {
                continue; // no department chosen: nobody
            }
            $groups[] = [$factory, ($entry['all'] ?? false) ? null : $departments];
        }
        if ($groups === []) {
            return null;
        }

        return User::query()->workers()->where(function (Builder $any) use ($groups) {
            foreach ($groups as [$factory, $departments]) {
                $any->orWhere(function (Builder $one) use ($factory, $departments) {
                    $one->where('factory_id', $factory);
                    if ($departments !== null) {
                        $one->whereIn(DB::raw('TRIM(department)'), $departments);
                    }
                });
            }
        });
    }

    /** @return list<array<string, mixed>> each question, with every option counted (added up by the database) */
    private function questions(Happiness $survey, int $respondents): array
    {
        $tally = [];
        $answered = [];
        DB::table('happiness_responses')->where('survey_id', $survey->id)
            ->selectRaw('question_id, answer, COUNT(*) AS total')->groupBy('question_id', 'answer')->get()
            ->each(function ($row) use (&$tally) {
                $tally[(int) $row->question_id][(int) $row->answer] = (int) $row->total;
            });
        DB::table('happiness_responses')->where('survey_id', $survey->id)
            ->selectRaw('question_id, COUNT(DISTINCT user_id) AS people')->groupBy('question_id')->get()
            ->each(function ($row) use (&$answered) {
                $answered[(int) $row->question_id] = (int) $row->people;
            });

        $result = [];
        foreach (HappyQuestions::query()->where('happy_id', $survey->id)->orderBy('id')->get() as $index => $question) {
            $counts = $tally[$question->id] ?? [];
            $total = 0;
            $options = [];
            foreach (range(1, SurveyQuestionController::MAX_OPTIONS) as $number) {
                $label = $question->{'option'.$number};
                if (blank($label)) {
                    continue; // answers keep their option numbers, so an empty option is skipped, not renumbered
                }
                $count = $counts[$number] ?? 0;
                $total += $count;
                $options[] = ['number' => $number, 'label' => $label, 'count' => $count];
            }
            foreach ($options as &$option) {
                $option['percent'] = $total > 0 ? round($option['count'] / $total * 100, 1) : 0.0;
            }
            unset($option);

            $leading = collect($options)->sortByDesc('count')->first();
            $people = $answered[$question->id] ?? 0;
            $result[] = [
                'number' => $index + 1,
                'id' => $question->id,
                'text' => $question->questions,
                'category' => $question->category,
                'answers' => $total,
                'answered' => $people,
                'answered_rate' => $respondents > 0 ? round(min(100, $people / $respondents * 100), 1) : 0.0,
                'options' => $options,
                'leading' => $leading && $leading['count'] > 0 ? ['label' => $leading['label'], 'percent' => $leading['percent']] : null,
            ];
        }

        return $result;
    }

    /** @return list<array<string, mixed>> invited and answered per department, most people first */
    private function departments(Happiness $survey): array
    {
        $label = "COALESCE(TRIM(department), '')";
        $invited = ($this->audience($survey)?->toBase()->selectRaw("$label AS dept, COUNT(*) AS total")->groupBy('dept')->pluck('total', 'dept') ?? collect())->all();
        $responded = DB::table('users')
            ->whereIn('id', DB::table('happiness_responses')->where('survey_id', $survey->id)->select('user_id'))
            ->selectRaw("$label AS dept, COUNT(*) AS total")->groupBy('dept')->pluck('total', 'dept')->all();

        $rows = [];
        foreach (array_unique([...array_keys($invited), ...array_keys($responded)]) as $name) {
            $in = (int) ($invited[$name] ?? 0);
            $out = (int) ($responded[$name] ?? 0);
            $rows[] = [
                'name' => $name === '' ? 'No department' : (string) $name,
                'invited' => $in,
                'responded' => $out,
                'rate' => $in > 0 ? round(min(100, $out / $in * 100), 1) : null,
            ];
        }
        usort($rows, fn ($a, $b) => [$b['invited'], $b['responded']] <=> [$a['invited'], $a['responded']]);

        return $rows;
    }

    /** @return list<array{date: string, respondents: int}> new respondents per day, from the first answer to the last */
    private function timeline(Happiness $survey): array
    {
        $firsts = DB::query()->fromSub(
            DB::table('happiness_responses')->where('survey_id', $survey->id)->whereNotNull('created_at')
                ->selectRaw('user_id, DATE(MIN(created_at)) AS day')->groupBy('user_id'),
            'firsts',
        )->selectRaw('day, COUNT(*) AS people')->groupBy('day')->orderBy('day')->pluck('people', 'day')->all();

        if ($firsts === []) {
            return [];
        }

        $days = [];
        $day = Carbon::parse(array_key_first($firsts));
        $last = Carbon::parse(array_key_last($firsts));
        while ($day->lte($last) && count($days) < 366) {
            $key = $day->toDateString();
            $days[] = ['date' => $key, 'respondents' => (int) ($firsts[$key] ?? 0)];
            $day->addDay();
        }

        return $days;
    }

    /** @return list<string> */
    private function names(?string $csv): array
    {
        return array_values(array_unique(array_filter(array_map('trim', explode(',', (string) $csv)), 'strlen')));
    }
}
