<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** @mixin \App\Models\Training */
class TrainingResource extends NoticeResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + ['link' => $this->link, 'survey_id' => null];
    }
}
