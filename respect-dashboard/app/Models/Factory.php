<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Factory extends Model
{
    use HasFactory;

    protected $table = 'factorys';

    protected $fillable = [
        'id',
        'name',
        'location',
        'time_zone',
        'ticketAccess',
        'imageUrl',
    ];

    /** Everyone whose account belongs to this factory (workers and its dashboard admins). */
    public function members(): HasMany
    {
        return $this->hasMany(User::class, 'factory_id');
    }

    /**
     * Adds `workers_count`: the real number of workers (people who use the mobile app, not the dashboard's staff)
     * of each factory, counted in one query for the whole list.
     */
    public function scopeWithWorkerCount(Builder $query): Builder
    {
        return $query->withCount(['members as workers_count' => fn (Builder $members) => $members->workers()]);
    }
}
