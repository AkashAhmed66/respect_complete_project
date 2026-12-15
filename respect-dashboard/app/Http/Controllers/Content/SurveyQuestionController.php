<?php

namespace App\Http\Controllers\Content;

use App\Models\Happiness;
use App\Models\HappyQuestions;

/** Satisfaction survey questions: up to five options, no right answer. */
class SurveyQuestionController extends QuestionController
{
    protected function parentModel(): string
    {
        return Happiness::class;
    }

    protected function model(): string
    {
        return HappyQuestions::class;
    }

    protected function parentKey(): string
    {
        return 'happy_id';
    }

    protected function parentField(): string
    {
        return 'happy_id';
    }

    protected function view(): string
    {
        return 'content.happy_question.happy-question-management';
    }

    protected function viewParentVariable(): string
    {
        return 'happy_id';
    }

    protected function options(): array
    {
        return ['option1', 'option2', 'option3', 'option4', 'option5'];
    }
}
