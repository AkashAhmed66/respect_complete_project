<?php

namespace App\Http\Controllers\question;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class QuestionManagement extends Controller
{
  /**
   * Redirect to question-management view.
   *
   */
  public function other($id)
  {
    abort_unless(auth()->user()->canAccessFactory(Survey::where('id', $id)->value('factory_id')), 403);
    // dd('QuestionManagement');
    $questions = Question::where('id', $id);
    $dataCount = $questions->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;

    return view('content.question.question-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'SurveyId' => $id
    ]);
  }
  public function QuestionManagement()
  {
    // dd('QuestionManagement');
    $questions = Question::all();
    $dataCount = $questions->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;

    return view('content.question.question-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
    ]);
  }


  /**
   * Display a listing of the resource.
   *
   * @return \Illuminate\Http\Response
   */
  public function index(Request $request)
  {
    $columns = [
      1 => 'id',
      2 => 'questions',
      3 => 'option1',
      4 => 'option2',
      5 => 'option3',
      6 => 'option4',
      7 => 'surveyId',
      8 => 'Answer',
      9 => 'sl',
    ];

    $search = [];

    $totalData = Question::count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')];
    $dir = $request->input('order.0.dir');

    if (empty($request->input('search.value'))) {
        if($order && $dir){
          $questions = Question::offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
        }else{
          $questions = Question::offset($start)
          ->limit($limit)
          ->orderBy('id', 'desc')
          ->get();
        }
    } else {
      $search = $request->input('search.value');

      $questions = Question::where('id', 'LIKE', "%{$search}%")
        ->orWhere('title', 'LIKE', "%{$search}%")
        ->orWhere('description', 'LIKE', "%{$search}%")
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();

      $totalFiltered = Question::where('id', 'LIKE', "%{$search}%")
        ->orWhere('title', 'LIKE', "%{$search}%")
        ->orWhere('description', 'LIKE', "%{$search}%")
        ->count();
    }

    $data = [];

    if (!empty($questions)) {
      // providing a dummy id instead of database ids
      $ids = $start;
      $sl = 1;
      foreach ($questions as $question) {
        $nestedData['id'] = $question->id;
        $nestedData['sl'] = $sl;
        $sl++;
        $nestedData['questions'] = $question->questions;
        $nestedData['option1'] = $question->option1;
        $nestedData['option2'] = $question->option2;
        $nestedData['option3'] = $question->option3;
        $nestedData['option4'] = $question->option4;
        $nestedData['surveyId'] = $question->surveyId;
        $nestedData['answer'] = $question->answer;
        $data[] = $nestedData;
      }
    }

    return response()->json([
      'draw' => intval($request->input('draw')),
      'recordsTotal' => intval($totalData),
      'recordsFiltered' => intval($totalFiltered),
      'code' => 200,
      'data' => $data,
    ]);
  }

  /**
   * Show the form for creating a new resource.
   *
   * @return \Illuminate\Http\Response
   */
  public function create()
  {
    //
  }

  /**
   * Store a newly created resource in storage.
   *
   * @param \Illuminate\Http\Request $request
   * @return \Illuminate\Http\Response
   */
  public function store(Request $request)
  {
    $dataID = $request->id;

    // dd($request->toArray());
    if ($dataID != -1) {
      // update the value
      $question = Question::where('id', $dataID)->first();
      
      $question->questions = $request->question;
      $question->option1 = $request->option1;
      $question->option2 = $request->option2;
      $question->option3 = $request->option3;
      $question->option4 = $request->option4;
      $question->surveyId = $request->survey_id;
      $question->answer = $request->answer;
      $question->save();
      
      // user updated
      return response()->json('Updated');
    } else {
      // create new question
      $question = new Question();

      $question->questions = $request->question;
      $question->option1 = $request->option1;
      $question->option2 = $request->option2;
      $question->option3 = $request->option3;
      $question->option4 = $request->option4;
      $question->surveyId = $request->survey_id;
      $question->answer = $request->answer;
      $question->save();

      return response()->json('Created');
    }
  }

  /**
   * Display the specified resource.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function show(Request $request, $id)
  {
    abort_unless(auth()->user()->canAccessFactory(Survey::where('id', $id)->value('factory_id')), 403);
    $columns = [
      1 => 'id',
      2 => 'questions',
      3 => 'option1',
      4 => 'option2',
      5 => 'option3',
      6 => 'option4',
      7 => 'surveyId',
      8 => 'Answer',
    ];

    $search = [];

    $totalData = Question::where('surveyId', $id)->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    $query = Question::where('surveyId', $id);
    if (!empty($search)) {
      // Grouped so the search never breaks survey scoping.
      $query->where(function ($query) use ($search) {
        $query->where('id', 'LIKE', "%{$search}%")
          ->orWhere('questions', 'LIKE', "%{$search}%");
      });
      $totalFiltered = $query->count();
    }

    $questions = $query
      ->offset($start)
      ->limit($limit)
      ->orderBy($order, $dir)
      ->get();

    $data = [];

    if (!empty($questions)) {
      // providing a dummy id instead of database ids
      $ids = $start;
      $sl = 1;
      foreach ($questions as $question) {
        $nestedData['id'] = $question->id;
        $nestedData['sl'] = $sl;
        $sl++;
        $nestedData['questions'] = $question->questions;
        $nestedData['option1'] = $question->option1;
        $nestedData['option2'] = $question->option2;
        $nestedData['option3'] = $question->option3;
        $nestedData['option4'] = $question->option4;
        $nestedData['surveyId'] = $question->surveyId;
        $nestedData['answer'] = $question->answer;
        $data[] = $nestedData;
      }
    }

    return response()->json([
      'draw' => intval($request->input('draw')),
      'recordsTotal' => intval($totalData),
      'recordsFiltered' => intval($totalFiltered),
      'code' => 200,
      'data' => $data,
    ]);
  }

  /**
   * Show the form for editing the specified resource.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function edit($id): JsonResponse
  {
    $data = Question::findOrFail($id);
    return response()->json($data);
  }

  /**
   * Update the specified resource in storage.
   *
   * @param \Illuminate\Http\Request $request
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function update(Request $request, $id)
  {
  }

  /**
   * Remove the specified resource from storage.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function destroy($id)
  {
    Question::where('id', $id)->delete();
  }
}
