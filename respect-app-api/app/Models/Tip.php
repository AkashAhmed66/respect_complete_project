<?php

namespace App\Models;

use App\Models\Concerns\VisibleToUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tip extends Model
{
    use VisibleToUser;

    protected $table = 'tips';

    // Read-only here: the admin dashboard owns writes to this table.
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['factory_id' => 'integer'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TipsCategory::class, 'categoryId');
    }
}
