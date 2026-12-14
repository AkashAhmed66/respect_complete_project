<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Stores user uploads in the shared public images folder under an unguessable, collision-free name
 * and returns just the file name (that is what the legacy `imageUrl` columns hold).
 */
final class ImageStorage
{
    /** Validation rules for an uploaded image. */
    public static function rules(bool $required = false): array
    {
        return [
            $required ? 'required' : 'nullable',
            'file',
            'image',
            'mimes:'.implode(',', config('respect.uploads.mimes')),
            'max:'.config('respect.uploads.max_kb'),
        ];
    }

    public static function directory(): string
    {
        return config('respect.images.disk_path') ?: public_path('images');
    }

    public static function store(UploadedFile $file, string $prefix): string
    {
        $extension = strtolower($file->guessExtension() ?: 'jpg');
        $name = $prefix.'-'.Str::uuid().'.'.($extension === 'jpeg' ? 'jpg' : $extension);

        $directory = self::directory();
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $file->move($directory, $name);

        return $name;
    }

    /** Absolute URL for a stored file name (or an already-absolute URL); null for empty values. */
    public static function url(?string $name): ?string
    {
        if ($name === null || $name === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $name)) {
            return $name;
        }
        $base = config('respect.images.url') ?: url('/images');

        return rtrim($base, '/').'/'.ltrim($name, '/');
    }
}
