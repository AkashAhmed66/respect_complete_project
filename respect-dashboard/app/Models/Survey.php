<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Survey extends Model
{
    use HasAudience, HasFactory;

    protected $casts = ['draft' => 'boolean'];

    /** Published ones: workers see these (drafts are still being prepared). */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where('draft', false);
    }

    protected $fillable = [
        'title',
    ];
}
