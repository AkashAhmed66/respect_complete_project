<?php

namespace App\Http\Requests\Api;

use App\Support\ImageStorage;
use Illuminate\Foundation\Http\FormRequest;

class UploadPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['image' => ImageStorage::rules(required: true)];
    }
}
