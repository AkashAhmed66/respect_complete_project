<?php

namespace App\Http\Controllers;

use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\HappyResponses;
use App\Models\User;
use Illuminate\Http\Request;
use App\Exports\SurveyReportExport;
use Maatwebsite\Excel\Facades\Excel;

class SurveyReportController extends Controller
{
    public function index($id)
    {
        abort_unless(auth()->user()->canAccessFactory(Happiness::where('id', $id)->value('factory_id')), 403);
        $survey = Happiness::where('id', $id)->firstOrFail();
        return view('content.survey.survey-report', ['survey' => $survey]);
    }

    public function getReportData($id)
    {
        abort_unless(auth()->user()->canAccessFactory(Happiness::where('id', $id)->value('factory_id')), 403);
        $factory_id = auth()->user()->factory_id;

        $survey = Happiness::where('id', $id)->where('factory_id', $factory_id)->firstOrFail();
        
        $happy_questions = HappyQuestions::where('happy_id', $id)->get();
        $happy_question_response = HappyResponses::where('survey_id', $id)->get();
        $user_count = User::where('factory_id', $factory_id)->whereNotIn('roleId', [4, 1])->count();
        if ($user_count == 0) {
            $user_count = 1; // Avoid division by zero
        }

        return response()->json([
            'survey' => $survey,
            'happy_questions' => $happy_questions,
            'happy_question_response' => $happy_question_response,
            'user_count' => $user_count,
        ]);
    }

    public function export($id)
    {
        abort_unless(auth()->user()->canAccessFactory(Happiness::where('id', $id)->value('factory_id')), 403);
        $survey = Happiness::where('id', $id)->firstOrFail();
        $questions = HappyQuestions::where('happy_id', $id)->get();
        $responses = HappyResponses::where('survey_id', $id)->get();

        return Excel::download(new SurveyReportExport($survey, $questions, $responses), 'survey-report-' . $survey->title . '.xlsx');
    }
} 