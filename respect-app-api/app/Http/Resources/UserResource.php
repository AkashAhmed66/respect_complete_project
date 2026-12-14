<?php

namespace App\Http\Resources;

use App\Support\ImageStorage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    /** The column default; the app shows its own placeholder instead of this file. */
    private const DEFAULT_AVATAR = 'user.jpg';

    public function toArray(Request $request): array
    {
        $image = $this->imageUrl === self::DEFAULT_AVATAR ? null : $this->imageUrl;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'country_code' => $this->countryCode,
            'image_url' => ImageStorage::url($image),
            'role_id' => $this->roleId,
            'factory_id' => $this->factory_id,
            'factory_name' => $this->factory_name,
            'department' => $this->department,
            'section' => $this->section,
            'company_id' => $this->companyId,
            'designation' => $this->designation,
            'gender' => $this->gender,
        ];
    }
}
