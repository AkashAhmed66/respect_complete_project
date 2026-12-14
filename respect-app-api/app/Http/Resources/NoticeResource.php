<?php

namespace App\Http\Resources;

use App\Services\Content\Viewer;
use App\Support\ImageStorage;
use App\Support\Timezone;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `seen` is a per-user flag that must not live in the shared page cache, so the resource emits the
 * neutral value and ContentFeed overlays the real one afterwards.
 *
 * @mixin \App\Models\Notice
 */
class NoticeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'published_at' => Timezone::toIso($this->date, Viewer::zone($request->user())),
            'image_url' => ImageStorage::url($this->imageUrl),
            'author' => $this->author,
            'departments' => $this->departmentList(),
            'factory_id' => (int) $this->factory_id,
            'seen' => false,
        ];
    }
}
