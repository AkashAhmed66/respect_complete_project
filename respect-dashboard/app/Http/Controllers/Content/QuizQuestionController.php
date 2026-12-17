<?php

namespace App\Http\Controllers\Content;

use App\Models\Question;
use App\Models\Survey;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/** Quiz questions: up to four options, `answer` = 1-based correct option. */
class QuizQuestionController extends QuestionController
{
    protected function parentModel(): string
    {
        return Survey::class;
    }

    protected function model(): string
    {
        return Question::class;
    }

    protected function parentKey(): string
    {
        return 'surveyId';
    }

    protected function parentField(): string
    {
        return 'survey_id';
    }

    protected function view(): string
    {
        return 'content.question.question-management';
    }

    protected function viewParentVariable(): string
    {
        return 'SurveyId';
    }

    protected function options(): array
    {
        return ['option1', 'option2', 'option3', 'option4'];
    }

    protected function extraRules(): array
    {
        return ['answer' => ['required', 'integer', 'between:1,4']];
    }

    /** The correct answer has to be one of the options that were filled in. */
    protected function checkNew(array $question, int $index): void
    {
        if (trim((string) ($question['option'.$question['answer']] ?? '')) === '') {
            throw ValidationException::withMessages(["questions.{$index}.answer" => 'The correct answer must be one of the options you filled in.']);
        }
    }

    protected function fillExtra(Model $question, array $input): void
    {
        $question->answer = (int) $input['answer'];
    }

    protected function row(Model $question): array
    {
        return parent::row($question) + $question->only(['surveyId', 'answer']);
    }
}
