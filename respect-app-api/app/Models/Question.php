<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A quiz question with up to four options; `answer` is the 1-based correct option (never sent to clients). */
class Question extends Model
{
    protected $table = 'questions';

    protected $guarded = ['*'];

    public $timestamps = false; // created_at is a TIME column here; the dashboard owns it.

    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class, 'surveyId');
    }

    /** @return list<array{value:int,label:string}> */
    public function options(): array
    {
        $options = [];
        foreach ([1, 2, 3, 4] as $n) {
            $label = $this->{'option'.$n};
            if ($label !== null && $label !== '') {
                $options[] = ['value' => $n, 'label' => $label];
            }
        }

        return $options;
    }
}
