<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One recorded answer to a quiz question. */
class SurveyResponse extends Model
{
    protected $table = 'survey_responses';

    protected $fillable = ['user_id', 'factory_id', 'survey_id', 'question_id', 'answer'];
}
