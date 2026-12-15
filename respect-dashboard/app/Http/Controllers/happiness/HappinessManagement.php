<?php

namespace App\Http\Controllers\happiness;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Happiness;
use App\Models\User;
use App\Models\HappyResponses;
use App\Models\HappyQuestions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\FirebaseService;

class HappinessManagement extends Controller
{
  /**
   * Redirect to happiness-management view.
   *
   */
  protected $firebaseService;
  public function __construct(FirebaseService $firebaseService)
  {
      $this->firebaseService = $firebaseService;
  }
  public function HappinessManagement()
  {
    // dd('happinessManagement');
    $total_user = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->count();
    $happy = Happiness::where('factory_id', auth()->user()->factory_id)
                            ->orderBy('created_at', 'desc')
                            ->first();
    $total_happy = Happiness::where('factory_id', auth()->user()->factory_id)->count();               
    $happy_seen = 0;
    if($happy) $happy_seen = HappyResponses::where('factory_id', auth()->user()->factory_id)
                                ->where('survey_id', $happy->id)
                                ->distinct('user_id')
                                ->count('user_id');
    if(auth()->user()->factory_id !== null && auth()->user()->factory_id == 0){
      $happinesses = Happiness::all();
      $dataCount = $happinesses->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

      return view('content.happiness.happiness-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $total_user,
        'total_happy' => $total_happy,
        'happy_seen' => $happy_seen
      ]);
    }else{
      $happinesses = Happiness::where('factory_id', auth()->user()->factory_id)->get();
      $dataCount = $happinesses->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

      return view('content.happiness.happiness-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $total_user,
        'total_happy' => $total_happy,
        'happy_seen' => $happy_seen
      ]);
    }
    
  }

  /**
   * Display a listing of the resource.
   *
   * @return \Illuminate\Http\Response
   */
  public function index(Request $request)
  {
    // Super factory (factory_id == 0) sees every happiness survey; everyone else is
    // scoped to their own factory.
    $isSuperFactory = auth()->user()->factory_id !== null && auth()->user()->factory_id == 0;

    $columns = [
      1 => 'id',
      2 => 'title',
      3=> 'departments',
      4 => 'date',
      5 => 'endDate',
    ];

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    // Build a fresh, factory-scoped base query for each use.
    $baseQuery = function () use ($isSuperFactory) {
      return $isSuperFactory
        ? Happiness::query()
        : Happiness::where('factory_id', auth()->user()->factory_id);
    };

    $totalData = $baseQuery()->count();

    if (empty($search)) {
      $totalFiltered = $totalData;
      $happinesses = $baseQuery()
        ->offset($start)
        ->limit($limit)
        ->orderBy('id', 'desc')
        ->get();
    } else {
      // Grouped so the search never breaks factory scoping.
      $searchQuery = $baseQuery()->where(function ($query) use ($search) {
        $query->where('id', 'LIKE', "%{$search}%")
          ->orWhere('title', 'LIKE', "%{$search}%")
          ->orWhere('date', 'LIKE', "%{$search}%")
          ->orWhere('departments', 'LIKE', "%{$search}%");
      });

      $totalFiltered = $searchQuery->count();
      $happinesses = $searchQuery
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
    }

    $data = [];
    $sl = 1;
    foreach ($happinesses as $happiness) {
      $nestedData['id'] = $happiness->id;
      $nestedData['sl'] = $sl;
      $sl++;
      $nestedData['title'] = $happiness->title;
      $nestedData['question'] = $happiness->question;
      $nestedData['departments'] = $happiness->departments;
      $nestedData['option1'] = $happiness->option1;
      $nestedData['option2'] = $happiness->option2;
      $nestedData['option3'] = $happiness->option3;
      $nestedData['option4'] = $happiness->option4;
      $nestedData['option5'] = $happiness->option5;
      $nestedData['date'] = $happiness->date;
      $nestedData['endDate'] = $happiness->endDate;
      $data[] = $nestedData;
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
    $factory = Factory::where('id', auth()->user()->factory_id)->first();
    $dataID = $request->id;
    if ($dataID != -1) {
      // return $request->toArray();
      // update the value
      $happiness = Happiness::where('id', $dataID)->first();
      $happiness->title = $request->title;
      $happiness->date = now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $happiness->endDate = $request->endDate;
      $happiness->departments = $request->departments;
      $happiness->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new happiness
      $happiness = new Happiness();
      $happiness->title = $request->title;
      $happiness->date = now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $happiness->endDate = $request->endDate;
      $happiness->departments = $request->departments;
      $happiness->factory_id = Auth()->user()->factory_id;
      $happiness->save();
      
      $this->firebaseService->pushNotification("happySurvey", $happiness);
      $path = storage_path('app/public/json/satisfaction_question.json');
      $json = file_get_contents($path);
      $data = json_decode($json, true);

      foreach ($data as $ques){
        $question = new HappyQuestions();
        $question->questions = $ques['question'];
        $question->option1 = $ques['option1'];
        $question->option2 = $ques['option2'];
        $question->option3 = $ques['option3'];
        $question->option4 = $ques['option4'];
        $question->option5 = $ques['option5'];
        $question->happy_id = $happiness->id;
        $question->save();

      }

      return response()->json('Created');
    }
  }

  /**
   * Display the specified resource.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function show($id)
  {
    //
  }

  /**
   * Show the form for editing the specified resource.
   *
   * @param int $id
   * @return \Illuminate\Http\Response
   */
  public function edit($id): JsonResponse
  {
    $data = Happiness::findOrFail($id);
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
    HappyQuestions::where('happy_id', $id)->delete();
    Happiness::where('id', $id)->delete();
  }
}
