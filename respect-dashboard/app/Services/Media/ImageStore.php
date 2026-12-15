<?php

namespace App\Services\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stores uploaded pictures in public/images, where both the dashboard and
 * the mobile API serve them from (`images/<file>`). The extension comes from
 * the file's content, never from the client's file name, and names are
 * random so uploads in the same second never overwrite each other.
 * Validate the upload as an image (FormRequest) before calling this.
 */
class ImageStore
{
    public const RULES = ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'];

    public function store(UploadedFile $file): string
    {
        $name = time().'_'.Str::lower(Str::random(10)).'.'.($file->guessExtension() ?: 'jpg');
        $file->move(public_path('images'), $name);

        return $name;
    }

    /** Returns the stored name for an upload, or `$fallback` when there is none. */
    public function storeOr(?UploadedFile $file, ?string $fallback): ?string
    {
        return $file ? $this->store($file) : $fallback;
    }
}
