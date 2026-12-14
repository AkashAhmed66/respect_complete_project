<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device' => ['nullable', 'array'],
            'device.fcm_token' => ['nullable', 'string', 'max:1000'],
            'device.platform' => ['nullable', 'string', 'in:android,ios'],
        ];
    }
}
