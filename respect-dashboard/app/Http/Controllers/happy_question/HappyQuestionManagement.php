<?php

namespace App\Http\Controllers\happy_question;

use App\Http\Controllers\Controller;
use App\Models\Happiness;
use App\Models\HappyQuestions;
use App\Models\Question;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HappyQuestionManagement extends Controller
{
  /**
   * Redirect to question-management view.
   *
   */
  public function other($id)
  {
    abort_unless(auth()->user()->canAccessFactory(Happiness::where('id', $id)->value('factory_id')), 403);
    // dd('QuestionManagement');
    $questions = HappyQuestions::where('id', $id);
    $dataCount = $questions->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;

    return view('content.happy_question.happy-question-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'happy_id' => $id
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
      7 => 'option5',
    ];

    $search = [];

    $totalData = HappyQuestions::count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')];
    $dir = $request->input('order.0.dir');

    if (empty($request->input('search.value'))) {
        if($order && $dir){
          $questions = HappyQuestions::offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
        }else{
          $questions = HappyQuestions::offset($start)
          ->limit($limit)
          ->orderBy('id', 'desc')
          ->get();
        }
    } else {
      $search = $request->input('search.value');

      $questions = HappyQuestions::where('id', 'LIKE', "%{$search}%")
        ->orWhere('title', 'LIKE', "%{$search}%")
        ->orWhere('description', 'LIKE', "%{$search}%")
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();

      $totalFiltered = HappyQuestions::where('id', 'LIKE', "%{$search}%")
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
        $nestedData['option5'] = $question->option5;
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
    // Validate the request
    $request->validate([
      'question' => 'required|string|max:255',
      'option1' => 'required|string|max:255',
      'option2' => 'required|string|max:255',
      'option3' => 'nullable|string|max:255',
      'option4' => 'nullable|string|max:255',
      'option5' => 'nullable|string|max:255',
      'happy_id' => 'required|integer'
    ]);

    $dataID = $request->id;
    if ($dataID != -1) {
      // update the value
      $question = HappyQuestions::where('id', $dataID)->first();
      
      $question->questions = $request->question;
      $question->option1 = $request->option1;
      $question->option2 = $request->option2;
      $question->option3 = $request->option3;
      $question->option4 = $request->option4;
      $question->option5 = $request->option5;
      $question->happy_id = $request->happy_id;
      $question->save();
      
      // user updated
      return response()->json('Updated');
    } else {
      // create new question
      $question = new HappyQuestions();

      $question->questions = $request->question;
      $question->option1 = $request->option1;
      $question->option2 = $request->option2;
      $question->option3 = $request->option3;
      $question->option4 = $request->option4;
      $question->option5 = $request->option5;
      $question->happy_id = $request->happy_id;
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
    abort_unless(auth()->user()->canAccessFactory(Happiness::where('id', $id)->value('factory_id')), 403);
    $columns = [
      1 => 'id',
      2 => 'questions',
      3 => 'option1',
      4 => 'option2',
      5 => 'option3',
      6 => 'option4',
      7 => 'option5',
    ];

    $search = [];

    $totalData = HappyQuestions::where('happy_id', $id)->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    $query = HappyQuestions::where('happy_id', $id);
    if (!empty($search)) {
      // Grouped so the search never breaks happiness survey scoping.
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
        $nestedData['option5'] = $question->option5;
        $data[] = $nestedData;
      }
    }

    if ($data) {
      $data = array_reverse($data);
      $finalData = [];
      $sl = 1;
      foreach ($data as $singleData) {
        $singleData['sl'] = $sl;
        $sl++;
        $finalData[] = $singleData;
      }
      return response()->json([
        'draw' => intval($request->input('draw')),
        'recordsTotal' => intval($totalData),
        'recordsFiltered' => intval($totalFiltered),
        'code' => 200,
        'data' => $finalData,
      ]);
    } else {
      return response()->json([
        'draw' => intval($request->input('draw')),
        'recordsTotal' => intval($totalData),
        'recordsFiltered' => intval($totalFiltered),
        'code' => 200,
        'data' => [],
      ]);
    }
  }

  /**
   * Show the form for editing the specified resource.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function edit($id): JsonResponse
  {
    $data = HappyQuestions::findOrFail($id);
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
    HappyQuestions::where('id', $id)->delete();
  }
}
