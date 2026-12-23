<?php

namespace App\Http\Resources;

use App\Services\Content\Viewer;
use App\Support\ImageStorage;
use App\Support\Timezone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `answered` is overlaid per user by ContentFeed (see NoticeResource).
 *
 * @mixin \App\Models\Survey
 */
class SurveySummaryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $zone = Viewer::zone($request->user());

        return [
            'id' => $this->id,
            'title' => $this->title,
            'published_at' => Timezone::toIso($this->date, $zone),
            'ends_at' => Timezone::toIso($this->endDate, $zone),
            'image_url' => ImageStorage::url($this->imageUrl),
            'author' => $this->author,
            'from_super_admin' => (bool) $this->by_platform,
            'question_count' => (int) $this->questions_count,
            'answered' => false,
        ];
    }
}
