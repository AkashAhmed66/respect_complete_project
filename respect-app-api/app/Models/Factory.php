<?php

namespace App\Models;

use App\Support\Timezone;
use Illuminate\Database\Eloquent\Model;

/** A customer factory. (The legacy table name `factorys` is shared with the dashboard.) */
class Factory extends Model
{
    protected $table = 'factorys';

    // Read-only here: the admin dashboard owns writes to this table.
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['suspand' => 'boolean'];
    }

    /**
     * A valid IANA zone name (falls back to UTC). Reads the raw attribute: this method name also matches the
     * `time_zone` column's accessor (PHP method names are case-insensitive), so it must not read `$this->time_zone`.
     */
    public function getTimezoneAttribute(): string
    {
        return Timezone::valid($this->attributes['time_zone'] ?? null);
    }

    public function isSuspended(): bool
    {
        return (bool) $this->suspand;
    }
}
