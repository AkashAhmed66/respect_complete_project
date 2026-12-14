<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Per-user unread badges. The dashboard increments them when it publishes content. */
class NotificationCount extends Model
{
    protected $table = 'notification_counts';

    protected $fillable = [
        'user_id', 'factory_id', 'notice_count', 'tips_count', 'quiz_count',
        'survey_count', 'ticket_count', 'training_count', 'more_count',
    ];

    /** API counter name => column. */
    public const COLUMNS = [
        'notice' => 'notice_count',
        'tips' => 'tips_count',
        'quiz' => 'quiz_count',
        'survey' => 'survey_count',
        'ticket' => 'ticket_count',
        'training' => 'training_count',
        'more' => 'more_count',
    ];
}
