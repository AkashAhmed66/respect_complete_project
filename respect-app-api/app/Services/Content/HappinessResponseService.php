<?php

namespace App\Services\Content;

use App\Exceptions\ApiException;
use App\Models\Happiness;
use App\Models\HappinessResponse;
use App\Models\HappyQuestion;
use App\Models\User;

class HappinessResponseService
{
    public function __construct(private readonly SubmissionGuard $guard) {}

    /**
     * Store one row per question in a single transaction.
     *
     * @param  list<array{question_id:int, option:int}>  $answers
     * @return int number of rows recorded
     */
    public function submit(User $user, int $surveyId, array $answers): int
    {
        $now = Viewer::nowLocal($user);

        return $this->guard->run($user, function () use ($user, $surveyId, $answers, $now) {
            $survey = Happiness::query()->select(['id', 'endDate'])->visibleTo($user, $now)->whereKey($surveyId)->first()
                ?? throw ApiException::notFound();

            if ($survey->endDate !== null && $survey->endDate < $now) {
                throw ApiException::conflict('survey_ended', 'This survey has ended.');
            }
            if (HappinessResponse::query()->where('user_id', $user->id)->where('survey_id', $surveyId)->exists()) {
                throw ApiException::conflict('already_submitted', 'You have already answered this survey.');
            }

            $questions = HappyQuestion::query()
                ->select(['id', 'option1', 'option2', 'option3', 'option4', 'option5'])
                ->where('happy_id', $surveyId)->orderBy('id')->get();
            $chosen = AnswerSheet::resolve($answers, $questions);

            $timestamp = now();
            $rows = [];
            foreach ($chosen as $questionId => $option) {
                $rows[] = [
                    'user_id' => $user->id,
                    'factory_id' => $user->factory_id,
                    'survey_id' => $surveyId,
                    'question_id' => $questionId,
                    'answer' => $option,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ];
            }
            HappinessResponse::query()->insert($rows);

            return count($rows);
        });
    }
}
