<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One recorded answer to a satisfaction-survey question. */
class HappinessResponse extends Model
{
    protected $table = 'happiness_responses';

    protected $fillable = ['user_id', 'factory_id', 'survey_id', 'question_id', 'answer'];
}
