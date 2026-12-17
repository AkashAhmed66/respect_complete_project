<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Factory extends Model
{
    use HasFactory;

    protected $table = 'factorys';

    protected $fillable = [
        'id',
        'name',
        'location',
        'number_of_workers',
        'time_zone',
        'ticketAccess',
        'imageUrl',
    ];
}
