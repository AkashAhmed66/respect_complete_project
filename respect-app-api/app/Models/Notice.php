<?php

namespace App\Models;

use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    use VisibleToUser;

    protected $table = 'notices';

    // Read-only here: the admin dashboard owns writes to this table.
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['factory_id' => 'integer'];
    }
}
