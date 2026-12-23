<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One factory (and some of its departments) a super admin's item goes to. `departments` empty = all of them. */
class ContentTarget extends Model
{
    protected $table = 'content_targets';

    protected $fillable = ['content_type', 'content_id', 'factory_id', 'departments'];

    protected function casts(): array
    {
        return ['factory_id' => 'integer', 'content_id' => 'integer'];
    }

    /** @return array<int, string> the department names, empty when it is every department */
    public function departmentNames(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->departments)), fn ($name) => $name !== ''));
    }
}
