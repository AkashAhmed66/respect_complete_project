<?php

namespace App\Services\Content;

use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Checks a submitted answer list against a survey's questions: each one answered once, with a real option. */
final class AnswerSheet
{
    /**
     * @param  list<array{question_id:int, option:int}>  $answers
     * @param  Collection<int, \Illuminate\Database\Eloquent\Model>  $questions  models with options()
     * @return array<int,int> question id => chosen option
     */
    public static function resolve(array $answers, Collection $questions): array
    {
        $byId = $questions->keyBy('id');
        $chosen = [];

        foreach ($answers as $i => $answer) {
            $questionId = (int) $answer['question_id'];
            $question = $byId->get($questionId);

            if ($question === null) {
                self::fail("answers.$i.question_id", 'This question does not belong to the survey.');
            }
            if (isset($chosen[$questionId])) {
                self::fail("answers.$i.question_id", 'This question was answered more than once.');
            }
            if (! in_array((int) $answer['option'], array_column($question->options(), 'value'), true)) {
                self::fail("answers.$i.option", 'This option does not exist for the question.');
            }
            $chosen[$questionId] = (int) $answer['option'];
        }

        if (count($chosen) !== $byId->count()) {
            self::fail('answers', 'Every question must be answered.');
        }

        return $chosen;
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => [$message]]);
    }
}
