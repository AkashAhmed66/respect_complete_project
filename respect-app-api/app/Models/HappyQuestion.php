<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A satisfaction-survey question with up to five answer labels. */
class HappyQuestion extends Model
{
    protected $table = 'happy_questions';

    protected $guarded = ['*'];

    /** @return list<array{value:int,label:string}> */
    public function options(): array
    {
        $options = [];
        foreach ([1, 2, 3, 4, 5] as $n) {
            $label = $this->{'option'.$n};
            if ($label !== null && $label !== '') {
                $options[] = ['value' => $n, 'label' => $label];
            }
        }

        return $options;
    }
}
