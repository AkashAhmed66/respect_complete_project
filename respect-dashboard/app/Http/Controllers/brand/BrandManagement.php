<?php

namespace App\Http\Controllers\brand;

use App\Http\Controllers\Controller;
use App\Mail\DeleteFactoryMail;
use App\Models\Factory;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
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
use Illuminate\Support\Facades\Crypt;

class BrandManagement extends Controller
{
  /**
   * Redirect to factory-management view.
   *
   */
  public function BrandManagement()
  {
    // dd('factoryManagement');
    $factorys = Factory::all();
    $dataCount = $factorys->count();
    $verified = 0;
    $notVerified = 0;
    $usersUnique = 0;
    $userDuplicates = 0;
    $factory_count = User::where('roleId', 4)->get()->count();

    return view('content.brand.brand-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'factory_count' => $factory_count,
      'suspended_factory' => 0,
      'activated_factory' => $factory_count,
      'factories' => $factorys
    ]);
  }

  public function GoToFactoryList () {
    // non-brand users are switched to factory 0, which sees every factory
    abort_unless(auth()->user()->isSuperAdmin() || auth()->user()->roleId == 4, 403);
    $user = User::where('id', auth()->user()->id)->first();
    if($user->roleId == 4)$user->factory_id = null;
    else $user->factory_id = 0;
    $user->section = 1;
    $user->save();
    return redirect()->route('dashboard-analytics');
  }

  public function SetFactoryId ($id) {
   
    $id = Crypt::decryptString($id);
    abort_unless(auth()->user()->canAccessFactory($id), 403);
      
    $usser = User::where('id', auth()->user()->id)->first();
    $usser->factory_id = $id;
    $usser->save();

    auth()->user()->factory_id = $id;
   
    $factory_id = auth()->user()->factory_id;

    $users_count = User::where('factory_id', $factory_id)->count();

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
                ->where('gender', 'male')->count();
    $female = User::where('factory_id', $factory_id)
                ->where('gender', 'female')->count();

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
  /**
   * Display a listing of the resource.
   *
   * @return \Illuminate\Http\Response
   */
  public function index(Request $request)
  {
    $columns = [
      1 => 'name',
      2 => 'email',
      3 => 'factories',
    ];

    $search = [];

    $totalData = User::where('roleId', 4)->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    $query = User::where('roleId', 4);
    if (!empty($search)) {
      // Grouped so the search never breaks brand role scoping.
      $query->where(function ($query) use ($search) {
        $query->where('name', 'LIKE', "%{$search}%")
          ->orWhere('email', 'LIKE', "%{$search}%")
          ->orWhere('factories', 'LIKE', "%{$search}%");
      });
      $totalFiltered = $query->count();
    }

    $factorys = $query
      ->offset($start)
      ->limit($limit)
      ->orderBy($order, $dir)
      ->get();

    $data = [];

    if (!empty($factorys)) {
      // providing a dummy id instead of database ids
      $ids = $start;

      foreach ($factorys as $factory) {
        $nestedData['id'] = $factory->id;
        $nestedData['name'] = $factory->name;
        $nestedData['email'] = $factory->email;
        $nestedData['factories'] = $factory->factories;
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


    if ($dataID != -1) {
      $factory = User::where('id', $dataID)->first();
      $factory->name = $request->name; 
      $factory->email = $request->email;
      $factory->factories =  $request->factories;
      $factory->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new factory
      $factory = new User();
      $factory->name = $request->name; 
      $factory->roleId = 4; 
      $factory->password = bcrypt('nopassword');
      $factory->email = $request->email;
      $factory->factories =  $request->factories;
      $factory->save();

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
    $data = User::findOrFail($id);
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
    User::where('id', $id)->delete();
  }

  public function suspand($id)
  {
    $factory = User::where('id', $id)->first();
    $factory->suspand = 1;
    $factory->save();

    $users = User::where('factory_id', $id)->get();
    foreach($users as $user){
      $session = Session::where('user_id', $user->id)->first();
      if($session) $session->delete();
    }
    return redirect()->back()->with(['success' => 'Organization suspansion successful !!!']);
  }

  public function unsuspand($id)
  {
    $factory = User::where('id', $id)->first();
    $factory->suspand = 0;
    $factory->save();
    return redirect()->back()->with(['success' => 'Organization unsuspansion successful !!!']);
  }

  public function MailToSendCode(Request $request)
  {
    $details = [
      'title' => 'Please Enter this 4 digit code verify your delete',
      'body' => 'Varification Code: '.$request->rand
    ];
    $response = Mail::to('mosharaf.pwc@gmail.com')->send(new DeleteFactoryMail($details));
    return $response;
  }
}
