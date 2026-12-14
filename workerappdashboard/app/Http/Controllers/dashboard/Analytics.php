<?php

namespace App\Http\Controllers\dashboard;

use App\Http\Controllers\Controller;
use App\Models\Factory;
use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use App\Models\Notice;
use App\Models\NotificationQueue;
use App\Models\Survey;
use App\Models\SurveyResponse;
use App\Models\Ticket;
use App\Models\Tips;
use App\Models\Training;
use App\Models\User;

class Analytics extends Controller
{
  public function index()
  {
    if((auth()->user()->roleId == 4 && auth()->user()->factory_id == null) ||
     (auth()->user()->roleId == 1 && auth()->user()->factory_id == 0 && auth()->user()->section == 1)){
      $factoryIds = auth()->user()->factories;
      $factoriesArray = explode(',', $factoryIds);
      $factories = [];
      foreach($factoriesArray as $factoryId) {
        $fact = Factory::where('id', $factoryId)->first();
        if($fact) array_push($factories, $fact);
      }
      return view('content.dashboard.choose-factory', [
        'factories' => $factories
      ]);
    }
    $factory_id = auth()->user()->factory_id;

    $users_count = User::where('factory_id', $factory_id)->whereNotIn('roleId', [4, 1])->count();

    $notice = Notice::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $notice_seen = 0;
    if($notice) $notice_seen = NotificationQueue::where('type', 'notice')
                                    ->where('not_id', $notice->id)->count();

    $tips = Tips::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $tips_seen = 0;                    
    if($tips) $tips_seen = NotificationQueue::where('type', 'tips')
                        ->where('not_id', $tips->id)->count();

    $survey = Survey::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $survey_seen = 0;
    if($survey) $survey_seen = SurveyResponse::where('factory_id', $factory_id)
                        ->where('survey_id', $survey->id)
                        ->count();

    $ticket_count = Ticket::where('factory_id', $factory_id)
                        ->count();
    $resolved_ticket = Ticket::where('factory_id', $factory_id)
                        ->where('status', 'closed')
                        ->first();

    $happy = Happiness::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    
    $happy_questions = [];                    
    if($happy) $happy_questions = HappyQuestions::where('happy_id', $happy->id)->get();
    $happy_question_response = [];
    if($happy) $happy_question_response = HappyResponses::where('survey_id', $happy->id)->get();

    $happy_seen = 0;
    if($happy) $happy_seen = HappyResponses::where('factory_id', $factory_id)
                                ->where('survey_id', $happy->id)
                                ->distinct('user_id')
                                ->count('user_id');
    $training = Training::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $training_seen = 0;
    if($training) $training_seen = NotificationQueue::where('type', 'training')
                        ->where('not_id', $training->id)->count();
    $factory_count = Factory::count();

    $male = User::where('factory_id', $factory_id)
                ->where('gender', 'male')->whereNotIn('roleId', [4, 1])->count();
    $female = User::where('factory_id', $factory_id)
                ->where('gender', 'female')->whereNotIn('roleId', [4, 1])->count();

    return view('content.dashboard.dashboards-analytics', [
      'success' => true, 
      'male' => $male,
      'user_count' => $users_count,
      'female' => $female,
      'factory_count' => $factory_count,
      'notice_seen' => $notice_seen,
      'tips_seen' => $tips_seen,
      'training_seen' => $training_seen,
      'survey_seen' => $survey_seen,
      'ticket_count' => $ticket_count,
      'happy_seen' => $happy_seen,
      'resolved_ticket' => $resolved_ticket,
      'happy_questions' => $happy_questions,
      'happy_question_response' => $happy_question_response
    ]);
  }
  public function graphDataPhp()
  {
    $factory_id = auth()->user()->factory_id;
    $users_count = User::where('factory_id', $factory_id)->whereNotIn('roleId', [4, 1])->count();

    $notice = Notice::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $notice_seen = 0;
    if($notice) $notice_seen = NotificationQueue::where('type', 'notice')
                                    ->where('not_id', $notice->id)->count();

    $tips = Tips::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $tips_seen = 0;                    
    if($tips) $tips_seen = NotificationQueue::where('type', 'tips')
                        ->where('not_id', $tips->id)->count();

    $survey = Survey::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $survey_seen = 0;
    if($survey) $survey_seen = SurveyResponse::where('factory_id', $factory_id)
                        ->where('survey_id', $survey->id)
                        ->count();

    // $ticket_count = Ticket::where('factory_id', $factory_id)
    //                     ->count();
    // $resolved_ticket = Ticket::where('factory_id', $factory_id)
    //                     ->where('status', 'closed')
    //                     ->first();
    $ticket_count = Ticket::where('factory_id', auth()->user()->factory_id)
                        ->count();
    $resolved_ticket = Ticket::where('factory_id', auth()->user()->factory_id)
                    ->where('status', 'closed')
                    ->count();

    $happy = Happiness::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    
    $happy_questions = [];                    
    if($happy) $happy_questions = HappyQuestions::where('happy_id', $happy->id)->get();
    $happy_question_response = [];
    if($happy) $happy_question_response = HappyResponses::where('survey_id', $happy->id)->get();

    $happy_seen = 0;
    if($happy) $happy_seen = HappyResponses::where('factory_id', $factory_id)
                                ->where('survey_id', $happy->id)
                                ->distinct('user_id')
                                ->count('user_id');
    $training = Training::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $training_seen = 0;
    if($training) $training_seen = NotificationQueue::where('type', 'training')
                        ->where('not_id', $training->id)->count();
    $factory_count = Factory::count();

    $male = User::where('factory_id', $factory_id)
                ->where('gender', 'male')->whereNotIn('roleId', [4, 1])->count();
    $female = User::where('factory_id', $factory_id)
                ->where('gender', 'female')->whereNotIn('roleId', [4, 1])->count();
    return response()->json([
      'success' => true, 
      'male' => $male,
      'user_count' => $users_count,
      'female' => $female,
      'factory_count' => $factory_count,
      'notice_seen' => $notice_seen,
      'tips_seen' => $tips_seen,
      'training_seen' => $training_seen,
      'survey_seen' => $survey_seen,
      'ticket_count' => $ticket_count,
      'happy_seen' => $happy_seen,
      'resolved_ticket' => $resolved_ticket,
      'happy_questions' => $happy_questions,
      'happy_question_response' => $happy_question_response
    ]);
  }
  public function graphData()
  {
    $factory_id = auth()->user()->factory_id;
    $users_count = User::where('factory_id', $factory_id)->whereNotIn('roleId', [4, 1])->count();

    $notice = Notice::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $notice_seen = 0;
    if($notice) $notice_seen = NotificationQueue::where('type', 'notice')
                                    ->where('not_id', $notice->id)->count();

    $tips = Tips::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $tips_seen = 0;                    
    if($tips) $tips_seen = NotificationQueue::where('type', 'tips')
                        ->where('not_id', $tips->id)->count();

    $survey = Survey::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $survey_seen = 0;
    if($survey) $survey_seen = SurveyResponse::where('factory_id', $factory_id)
                        ->where('survey_id', $survey->id)
                        ->count();

    $ticket_count = Ticket::where('factory_id', auth()->user()->factory_id)
                        ->count();
    $resolved_ticket = Ticket::where('factory_id', auth()->user()->factory_id)
                    ->where('status', 'closed')
                    ->count();

    $happy = Happiness::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    
    $happy_questions = [];                    
    if($happy) $happy_questions = HappyQuestions::where('happy_id', $happy->id)->get();
    $happy_question_response = [];
    if($happy) $happy_question_response = HappyResponses::where('survey_id', $happy->id)->get();

    $happy_seen = 0;
    if($happy) $happy_seen = HappyResponses::where('factory_id', $factory_id)
                                ->where('survey_id', $happy->id)
                                ->distinct('user_id')
                                ->count('user_id');
    $training = Training::where('factory_id', $factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $training_seen = 0;
    if($training) $training_seen = NotificationQueue::where('type', 'training')
                        ->where('not_id', $training->id)->count();
    $factory_count = Factory::count();

    $male = User::where('factory_id', $factory_id)
                ->where('gender', 'male')->whereNotIn('roleId', [4, 1])->count();
    $female = User::where('factory_id', $factory_id)
                ->where('gender', 'female')->whereNotIn('roleId', [4, 1])->count();
    $other = User::where('factory_id', $factory_id)
                ->where('gender', 'other')->whereNotIn('roleId', [4, 1])->count();

    return [
      'male' => $male,
      'user_count' => $users_count,
      'female' => $female,
      'other' => $other,
      'factory_count' => $factory_count,
      'notice_seen' => $notice_seen,
      'tips_seen' => $tips_seen,
      'training_seen' => $training_seen,
      'survey_seen' => $survey_seen,
      'ticket_count' => $ticket_count,
      'happy_seen' => $happy_seen,
      'resolved_ticket' => $resolved_ticket,
      'happy_questions' => $happy_questions,
      'happy_question_response' => $happy_question_response
    ];
  }
}
