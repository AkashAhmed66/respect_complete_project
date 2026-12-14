<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** @mixin \App\Models\Tip */
class TipResource extends NoticeResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'category' => $this->category ? ['id' => $this->category->id, 'name' => $this->category->category] : null,
            'link' => $this->link,
            'survey_id' => null,
        ];
    }
}
