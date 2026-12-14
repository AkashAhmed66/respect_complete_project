<?php

namespace App\Http\Requests\Api;

use App\Support\ApiPagination;
use Illuminate\Foundation\Http\FormRequest;

class ListContentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'per_page' => ['nullable', 'integer'],
            'cursor' => ['nullable', 'string', 'max:500'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'include_ended' => ['nullable', 'boolean'],
        ];
    }

    /** @return array{per_page:int, cursor:?string, include_ended:bool, category_id:?int} */
    public function filters(): array
    {
        return [
            'per_page' => ApiPagination::perPage($this),
            'cursor' => $this->validated('cursor'),
            'include_ended' => $this->boolean('include_ended'),
            'category_id' => $this->filled('category_id') ? (int) $this->validated('category_id') : null,
        ];
    }
}
