<?php

namespace App\Models;

use App\Models\Concerns\HidesDrafts;
use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A satisfaction ("happiness") survey. */
class Happiness extends Model
{
    use HidesDrafts, VisibleToUser;

    protected $table = 'happiness';

    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['factory_id' => 'integer'];
    }

    public function questions(): HasMany
    {
        return $this->hasMany(HappyQuestion::class, 'happy_id')->orderBy('id');
    }
}
