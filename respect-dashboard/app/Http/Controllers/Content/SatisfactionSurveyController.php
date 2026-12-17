<?php

namespace App\Http\Controllers\Content;

use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use Illuminate\Database\Eloquent\Model;

/**
 * Satisfaction surveys (`happiness`): five-point questions with no right
 * answer. A new survey starts with the standard question set in
 * resources/data/satisfaction-questions.json, which admins can then edit.
 */
class SatisfactionSurveyController extends ContentController
{
    private const QUESTION_SET = 'data/satisfaction-questions.json';

    protected function model(): string
    {
        return Happiness::class;
    }

    protected function view(): string
    {
        return 'content.happiness.happiness-management';
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:500'],
            'departments' => ['nullable', 'string', 'max:1000'],
            'endDate' => ['nullable', 'date'],
        ];
    }

    protected function fill(Model $item, array $input): void
    {
        $item->title = $input['title'];
        $item->departments = $input['departments'] ?? null;
        $item->endDate = $input['endDate'] ?? null;
    }

    protected function row(Model $item): array
    {
        return $item->only(['id', 'title', 'departments', 'date', 'endDate']);
    }

    protected function sortable(): array
    {
        return ['sl' => 'id', 'title', 'date', 'endDate', 'departments'];
    }

    protected function searchable(): array
    {
        return ['id', 'title', 'date', 'departments'];
    }

    protected function badgeCounter(): string
    {
        return 'survey_count';
    }

    protected function pushScreen(): ?string
    {
        return 'happySurvey';
    }

    protected function created(Model $item): void
    {
        $questions = json_decode((string) file_get_contents(resource_path(self::QUESTION_SET)), true) ?: [];

        foreach ($questions as $question) {
            $row = new HappyQuestions;
            $row->questions = $question['question'];
            foreach (['option1', 'option2', 'option3', 'option4', 'option5'] as $option) {
                $row->{$option} = $question[$option] ?? null;
            }
            $row->happy_id = $item->id;
            $row->save();
        }
    }

    protected function deleting(Model $item): void
    {
        HappyQuestions::query()->where('happy_id', $item->id)->delete();
    }

    protected function pageData(): array
    {
        $latest = $this->latestInFactory();

        return [
            'total_happy' => $this->countInFactory(),
            'happy_seen' => $latest
                ? HappyResponses::query()->where('factory_id', $this->context->id())->where('survey_id', $latest->id)->distinct()->count('user_id')
                : 0,
        ];
    }
}
