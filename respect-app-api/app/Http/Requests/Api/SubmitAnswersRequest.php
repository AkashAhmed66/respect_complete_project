<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

/** Shape check only; whether the questions/options really belong to the survey is checked against the database. */
class SubmitAnswersRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'answers' => ['required', 'array', 'min:1', 'max:200'],
            'answers.*' => ['required', 'array'],
            'answers.*.question_id' => ['required', 'integer', 'min:1', 'distinct'],
            'answers.*.option' => ['required', 'integer', 'between:1,5'],
        ];
    }

    /** @return list<array{question_id:int, option:int}> */
    public function answers(): array
    {
        return array_values($this->validated('answers'));
    }
}
