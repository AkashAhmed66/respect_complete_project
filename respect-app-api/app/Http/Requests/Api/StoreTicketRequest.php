<?php

namespace App\Http\Requests\Api;

use App\Support\ImageStorage;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'topic' => ['required', 'string', Rule::in(config('respect.tickets.topics'))],
            'title' => ['required', 'string', 'max:200'],
            'details' => ['required', 'string', 'max:4000'],
            'anonymous' => ['nullable', 'boolean'],
            'image' => ImageStorage::rules(),
        ];
    }
}
