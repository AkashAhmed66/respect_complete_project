<?php

namespace App\Services\Analytics;

use App\Models\Factory;
use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use App\Models\Notice;
use App\Models\NotificationQueue;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\Ticket;
use App\Models\Tips;
use App\Models\Training;
use App\Models\User;

/**
 * Figures shown on the analytics dashboard for one factory: head count by
 * gender, how many people saw the latest notice / tip / training, took the
 * latest quiz or survey, and grievance totals.
 */
class FactoryStats
{
    /** @return array<string, mixed> */
    public function forFactory(?int $factoryId): array
    {
        $members = fn () => User::query()->factoryMembers()->where('factory_id', $factoryId);
        $latest = fn (string $model) => $model::query()->where('factory_id', $factoryId)->latest()->first();

        $notice = $latest(Notice::class);
        $tip = $latest(Tips::class);
        $training = $latest(Training::class);
        $quiz = $latest(Survey::class);
        $survey = $latest(Happiness::class);

        $seen = fn (string $type, $item) => $item
            ? NotificationQueue::query()->where('type', $type)->where('not_id', $item->id)->count()
            : 0;

        $genders = $members()->selectRaw('gender, count(*) as total')->groupBy('gender')->pluck('total', 'gender');

        return [
            'male' => (int) ($genders['male'] ?? 0),
            'female' => (int) ($genders['female'] ?? 0),
            'other' => (int) ($genders['other'] ?? 0),
            'user_count' => $members()->count(),
            'factory_count' => Factory::query()->count(),
            'notice_seen' => $seen('notice', $notice),
            'tips_seen' => $seen('tips', $tip),
            'training_seen' => $seen('training', $training),
            'survey_seen' => $quiz
                ? SurveyResponse::query()->where('factory_id', $factoryId)->where('survey_id', $quiz->id)->count()
                : 0,
            'ticket_count' => Ticket::query()->where('factory_id', $factoryId)->count(),
            'resolved_ticket' => Ticket::query()->where('factory_id', $factoryId)->where('status', 'closed')->count(),
            'happy_seen' => $survey
                ? HappyResponses::query()->where('factory_id', $factoryId)->where('survey_id', $survey->id)->distinct()->count('user_id')
                : 0,
            'happy_questions' => $survey ? HappyQuestions::query()->where('happy_id', $survey->id)->get() : collect(),
            'happy_question_response' => $survey ? HappyResponses::query()->where('survey_id', $survey->id)->get() : collect(),
        ];
    }
}
