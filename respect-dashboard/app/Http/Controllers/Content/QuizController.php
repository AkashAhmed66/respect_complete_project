<?php

namespace App\Http\Controllers\Content;

use App\Models\Question;
use App\Models\Survey;
use App\Models\SurveyResponse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** "Quiz & Learn": quizzes (`surveys`) whose questions have a correct answer. */
class QuizController extends ContentController
{
    protected function model(): string
    {
        return Survey::class;
    }

    protected function view(): string
    {
        return 'content.survey.survey-management';
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:1000'],
            'author' => ['required', 'string', 'max:255'],
            'departments' => ['nullable', 'string', 'max:1000'],
            'endDate' => ['nullable', 'date'],
        ];
    }

    protected function fill(Model $item, array $input): void
    {
        $item->title = $input['title'];
        $item->author = $input['author'];
        $item->departments = $input['departments'] ?? null;
        $item->endDate = isset($input['endDate']) ? Carbon::parse($input['endDate'])->format('Y-m-d H:i:s') : null;
    }

    protected function row(Model $item): array
    {
        return $item->only(['id', 'title', 'date', 'departments', 'endDate', 'imageUrl', 'author']);
    }

    protected function sortable(): array
    {
        return parent::sortable() + ['endDate' => 'endDate'];
    }

    protected function defaultImage(): ?string
    {
        return 'survey.jpg';
    }

    protected function badgeCounter(): string
    {
        return 'quiz_count';
    }

    protected function pushScreen(): ?string
    {
        return 'survey';
    }

    protected function deleting(Model $item): void
    {
        Question::query()->where('surveyId', $item->id)->delete();
    }

    protected function pageData(): array
    {
        $latest = $this->latestInFactory();

        return [
            'total_survey' => $this->countInFactory(),
            'survey_seen' => $latest
                ? SurveyResponse::query()->where('factory_id', $this->context->id())->where('survey_id', $latest->id)->count()
                : 0,
        ];
    }
}
