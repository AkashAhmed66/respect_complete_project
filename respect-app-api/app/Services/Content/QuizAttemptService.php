<?php

namespace App\Services\Content;

use App\Exceptions\ApiException;
use App\Models\Question;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\User;

class QuizAttemptService
{
    public function __construct(private readonly SubmissionGuard $guard) {}

    /**
     * Score an attempt on the server. Only a perfect attempt is stored (one row, answer = correct count).
     *
     * @param  list<array{question_id:int, option:int}>  $answers
     * @return array{score_percent:int, passed:bool, recorded:bool, results:list<array{question_id:int, correct:bool}>}
     */
    public function attempt(User $user, int $surveyId, array $answers): array
    {
        $now = Viewer::nowLocal($user);

        return $this->guard->run($user, function () use ($user, $surveyId, $answers, $now) {
            $survey = Survey::query()->select(['id', 'endDate'])->visibleTo($user, $now)->whereKey($surveyId)->first()
                ?? throw ApiException::notFound();

            if ($survey->endDate !== null && $survey->endDate < $now) {
                throw ApiException::conflict('survey_ended', 'This survey has ended.');
            }
            if (SurveyResponse::query()->where('user_id', $user->id)->where('survey_id', $surveyId)->exists()) {
                throw ApiException::conflict('already_submitted', 'You have already completed this quiz.');
            }

            $questions = Question::query()
                ->select(['id', 'option1', 'option2', 'option3', 'option4', 'answer'])
                ->where('surveyId', $surveyId)->orderBy('id')->get();
            $chosen = AnswerSheet::resolve($answers, $questions);

            $results = $questions->map(fn (Question $q) => [
                'question_id' => $q->id,
                'correct' => $chosen[$q->id] === (int) $q->answer,
            ])->all();
            $correct = count(array_filter(array_column($results, 'correct')));
            $passed = $correct === count($results);

            if ($passed) {
                SurveyResponse::query()->create([
                    'user_id' => $user->id,
                    'factory_id' => $user->factory_id,
                    'survey_id' => $surveyId,
                    'question_id' => null,
                    'answer' => $correct,
                ]);
            }

            return [
                'score_percent' => (int) round($correct / count($results) * 100),
                'passed' => $passed,
                'recorded' => $passed,
                'results' => $results,
            ];
        });
    }
}
