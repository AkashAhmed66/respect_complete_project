<?php

namespace App\Http\Controllers\Tools;

use App\Helpers\Helpers;
use App\Http\Controllers\Controller;
use App\Services\Media\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Pictures placed inside formatted text (the editor uploads them as they are added). */
class RichTextImageController extends Controller
{
    public function __construct(private readonly ImageStore $images) {}

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,gif,webp', 'max:5120'],
        ], [
            'image.max' => 'The picture is larger than 5 MB.',
            'image.image' => 'Choose a JPG, PNG, GIF or WEBP picture.',
            'image.mimes' => 'Choose a JPG, PNG, GIF or WEBP picture.',
        ]);

        $file = $this->images->store($request->file('image'));

        return response()->json(['file' => $file, 'url' => Helpers::imageUrl($file)]);
    }
}
