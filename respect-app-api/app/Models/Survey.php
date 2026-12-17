<?php

namespace App\Models;

use App\Models\Concerns\HidesDrafts;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A quiz ("Quiz & Learn"). */
class Survey extends Model
{
    use HidesDrafts, VisibleToUser;

    protected $table = 'surveys';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['factory_id' => 'integer'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'surveyId')->orderBy('id');
    }
}
