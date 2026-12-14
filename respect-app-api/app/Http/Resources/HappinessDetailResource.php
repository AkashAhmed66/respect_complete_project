<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** @mixin \App\Models\Happiness */
class HappinessDetailResource extends HappinessSummaryResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'questions' => $this->questions->map(fn ($q) => [
                'id' => $q->id,
                'text' => $q->questions,
                'options' => $q->options(),
            ])->all(),
        ];
    }
}
