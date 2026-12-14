<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** "User U opened content of kind `type` with id `not_id`". (Legacy table `notification_queues`.) */
class SeenMarker extends Model
{
    protected $table = 'notification_queues';

    protected $fillable = ['type', 'not_id', 'user_id'];

    public const TYPES = ['notice', 'tips', 'training', 'survey', 'happy'];
}
