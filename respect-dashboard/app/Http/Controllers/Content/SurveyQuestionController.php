<?php

namespace App\Http\Controllers\Content;

use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * Satisfaction survey questions: two to ten options (the form starts with five), no right answer.
 * Answers store the option number, so once a question has answers its options can be renamed or
 * added, but not removed: that would move answers onto other options.
 */
class SurveyQuestionController extends QuestionController
{
    public const MAX_OPTIONS = 10;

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
        return array_map(fn (int $n) => 'option'.$n, range(1, self::MAX_OPTIONS));
    }

    /** The list shows the filled options together, in order. */
    protected function row(Model $question): array
    {
        return parent::row($question) + ['options' => $this->filledOptions($question->only($this->options()))];
    }

    protected function checkUpdate(Model $question, array $input): void
    {
        if (! HappyResponses::query()->where('question_id', $question->id)->exists()) {
            return;
        }

        $before = array_keys($this->filledOptions($question->only($this->options())));
        $after = array_keys($this->filledOptions($input));
        if (array_diff($before, $after) !== []) {
            throw ValidationException::withMessages([
                'question' => 'Workers have already answered this question, so its options can be renamed or added but not removed.',
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $values  option column => label
     * @return array<int, string> option number => label, empty options left out
     */
    private function filledOptions(array $values): array
    {
        $filled = [];
        foreach ($this->options() as $index => $option) {
            $label = trim((string) ($values[$option] ?? ''));
            if ($label !== '') {
                $filled[$index + 1] = $label;
            }
        }

        return $filled;
    }
}
