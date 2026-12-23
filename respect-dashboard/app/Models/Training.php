<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Training extends Model
{
    use HasAudience, HasFactory;

    protected $fillable = [
        'id',
        'title',
        'description',
        'date',
        'imageUrl',
        'author',
    ];
}
