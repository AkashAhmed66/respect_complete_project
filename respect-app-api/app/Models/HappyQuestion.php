<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A satisfaction-survey question with up to ten answer labels (`option1`..`option10`). */
class HappyQuestion extends Model
{
    public const MAX_OPTIONS = 10;

    protected $table = 'happy_questions';

    protected $guarded = ['*'];

    /** @return list<string> `option1`..`option10` */
    public static function optionColumns(): array
    {
        return array_map(fn (int $n) => 'option'.$n, range(1, self::MAX_OPTIONS));
    }

    /** @return list<array{value:int,label:string}> */
    public function options(): array
    {
        $options = [];
        foreach (self::optionColumns() as $index => $column) {
            $label = $this->{$column};
            if ($label !== null && $label !== '') {
                $options[] = ['value' => $index + 1, 'label' => $label];
            }
        }

        return $options;
    }
}
