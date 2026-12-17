<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** One row per (content type, content id, user) the mobile app has shown: "seen by". */
class NotificationQueue extends Model
{
    use HasFactory;

    protected $table = 'notification_queues';

    public static function seenCount(string $type, int $contentId): int
    {
        return static::query()->where('type', $type)->where('not_id', $contentId)->count();
    }
}
