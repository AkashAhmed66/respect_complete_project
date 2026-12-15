<?php

namespace App\Http\Controllers\survey;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Question;
use App\Models\Survey;
use App\Models\User;
use App\Models\SurveyResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\FirebaseService;


class SurveyManagement extends Controller
{
  /**
   * Redirect to survey-management view.
   *
   */
  protected $firebaseService;

  public function __construct(FirebaseService $firebaseService)
  {
      $this->firebaseService = $firebaseService;
  }
  public function SurveyManagement()
  {
    $survey = Survey::where('factory_id', auth()->user()->factory_id)
                            ->orderBy('created_at', 'desc')
                            ->first();
    $survey_seen = 0;
    if($survey) $survey_seen = SurveyResponse::where('factory_id', auth()->user()->factory_id)
                        ->where('survey_id', $survey->id)
                        ->count();
    $total_user = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->count();
    $total_survey = Survey::where('factory_id', auth()->user()->factory_id)->count();

    if(auth()->user()->factory_id !== null && auth()->user()->factory_id == 0){
      // dd('surveyManagement');
      $surveys = Survey::all();
      $dataCount = $surveys->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

      return view('content.survey.survey-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $total_user,
        'total_survey' => $total_survey,
        'survey_seen' => $survey_seen
      ]);
    }else{
      // dd('surveyManagement');
      $surveys = Survey::where('factory_id', auth()->user()->factory_id)->get();
      $dataCount = $surveys->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;
      
      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

      return view('content.survey.survey-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $total_user,
        'total_survey' => $total_survey,
        'survey_seen' => $survey_seen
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
    // Super factory (factory_id == 0) sees every survey; everyone else is
    // scoped to their own factory.
    $isSuperFactory = auth()->user()->factory_id !== null && auth()->user()->factory_id == 0;

    $columns = [
      1 => 'id',
      2 => 'title',
      3 => 'date',
      4 => 'imageUrl',
      5 => 'author',
      6 => 'endDate',
      7 => 'departments',
    ];

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    // Build a fresh, factory-scoped base query for each use.
    $baseQuery = function () use ($isSuperFactory) {
      return $isSuperFactory
        ? Survey::query()
        : Survey::where('factory_id', auth()->user()->factory_id);
    };

    $totalData = $baseQuery()->count();

    if (empty($search)) {
      $totalFiltered = $totalData;
      $surveys = $baseQuery()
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
          ->orWhere('author', 'LIKE', "%{$search}%")
          ->orWhere('departments', 'LIKE', "%{$search}%")
          ->orWhere('endDate', 'LIKE', "%{$search}%");
      });

      $totalFiltered = $searchQuery->count();
      $surveys = $searchQuery
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
    }

    $data = [];
    $sl = 1;
    foreach ($surveys as $survey) {
      $nestedData['id'] = $survey->id;
      $nestedData['sl'] = $sl;
      $sl++;
      $nestedData['title'] = $survey->title;
      $nestedData['date'] = $survey->date;
      $nestedData['departments'] = $survey->departments;
      $nestedData['endDate'] = $survey->endDate;
      $nestedData['imageUrl'] = $survey->imageUrl;
      $nestedData['author'] = $survey->author;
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
    $dataID = $request->id;
    $factory = Factory::where('id', auth()->user()->factory_id)->first();
    // return $request->toArray();

    if ($dataID != -1) {
      $survey = Survey::where('id', $dataID)->first();
      // update the value
      if($request->image){
        $image = $request->image;
        $imageName = time().'.'.$image->getClientOriginalExtension();
        $image->move(public_path('images'), $imageName);
        $survey->imageUrl = $imageName;
      }
      $survey->title = $request->title;
      $survey->date = now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $survey->endDate = date('Y-m-d h:i:s', strtotime($request->endDate));
      $survey->author = $request->author;
      $survey->departments = $request->departments;
      $survey->save();
      
      // user updated
      return response()->json('Updated');
    } else {
      // create new survey
      $survey = new Survey();
      $imageName = 'survey.jpg';
      if($request->image){
        $image = $request->image;
        $imageName = time().'.'.$image->getClientOriginalExtension();
        $image->move(public_path('images'), $imageName);
      }
      $survey->title = $request->title;
      $survey->date =  now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $survey->endDate =  date('Y-m-d h:i:s', strtotime($request->endDate));
      $survey->imageUrl = $imageName;
      $survey->author = $request->author;
      $survey->departments = $request->departments;
      $survey->factory_id = Auth()->user()->factory_id;
      $survey->save();

      $this->firebaseService->pushNotification('survey', $survey);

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
    $data = Survey::findOrFail($id);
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
    Question::where('surveyId', $id)->delete();
    Survey::where('id', $id)->delete();
  }
}
