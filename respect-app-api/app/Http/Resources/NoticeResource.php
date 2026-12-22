<?php

namespace App\Http\Resources;

use App\Services\Content\Viewer;
use App\Support\ImageStorage;
use App\Support\RichTextOutput;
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
            // The same text with its formatting (headings, bold, lists, colours, links), in a small fixed set of tags; null
            // for text written without formatting. `description` stays the plain text older app versions read.
            'description_html' => RichTextOutput::withImageUrls($this->description_html),
            'published_at' => Timezone::toIso($this->date, Viewer::zone($request->user())),
            'image_url' => ImageStorage::url($this->imageUrl),
            'author' => $this->author,
            // Posted by a super admin (the app labels it).
            'from_super_admin' => (bool) $this->by_platform,
            'departments' => $this->departmentList(),
            'factory_id' => (int) $this->factory_id,
            'seen' => false,
        ];
    }
}
