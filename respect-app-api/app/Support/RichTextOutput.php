<?php

namespace App\Support;

/**
 * The dashboard stores formatted text with pictures as `<img data-file="name.jpg">` (it does not know where the phone
 * reaches the images folder). On the way out each one gets its absolute address, the same one `image_url` uses.
 */
final class RichTextOutput
{
    public static function withImageUrls(?string $html): ?string
    {
        if ($html === null || ! str_contains($html, '<img ')) {
            return $html;
        }

        return preg_replace_callback('#<img data-file="([^"]+)"( alt="[^"]*")?>#', function ($m) {
            $url = ImageStorage::url(html_entity_decode($m[1]));

            return '<img src="'.e($url).'" data-file="'.$m[1].'"'.($m[2] ?? '').'>';
        }, $html) ?? $html;
    }
}
