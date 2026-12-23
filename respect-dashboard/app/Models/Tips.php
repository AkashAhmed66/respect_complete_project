<?php

namespace App\Models;

use App\Models\Concerns\HasAudience;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tips extends Model
{
    use HasAudience, HasFactory;

    protected $table = 'tips';

    protected $fillable = [
        'title',
    ];
}
