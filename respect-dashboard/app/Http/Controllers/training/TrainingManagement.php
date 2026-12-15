<?php

namespace App\Http\Controllers\training;

use App\Exports\TrainingExport;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Notice;
use App\Models\NotificationQueue;
use App\Models\Training;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\FirebaseService;
use Maatwebsite\Excel\Facades\Excel;

class TrainingManagement extends Controller
{
  /**
   * Redirect to notice-management view.
   *
   */

  protected $firebaseService;

  public function __construct(FirebaseService $firebaseService)
  {
      $this->firebaseService = $firebaseService;
  }
  public function export($id, $type, $heading, $fileName) 
  {
      return Excel::download(new TrainingExport($id, $type, $heading), $fileName.'.xlsx');
  }
  public function TrainingManagement()
  {
    // dd('NoticeManagement');
    $total_user = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->count();
    $training = Training::where('factory_id', auth()->user()->factory_id)
                            ->orderBy('created_at', 'desc')
                            ->first();
    $training_seen = 0;
    if($training) $training_seen = NotificationQueue::where('type', 'training')
                        ->where('not_id', $training->id)->count();
    $total_training = Training::where('factory_id', auth()->user()->factory_id)->count();
    if(auth()->user()->factory_id !== null && auth()->user()->factory_id == 0){
      $notices = Training::all();
      $dataCount = $notices->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();
  
      return view('content.training.training-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $total_user,
        'total_training' => $total_training,
        'training_seen' => $training_seen
      ]);
    }else{
      $notices = Training::where('factory_id', auth()->user()->factory_id)->get();
      $dataCount = $notices->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();
  
      return view('content.training.training-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $total_user,
        'total_training' => $total_training,
        'training_seen' => $training_seen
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
    // Super factory (factory_id == 0) sees every training; everyone else is
    // scoped to their own factory.
    $isSuperFactory = auth()->user()->factory_id !== null && auth()->user()->factory_id == 0;

    $columns = [
      1 => 'id',
      2 => 'title',
      3 => 'description',
      4 => 'date',
      5 => 'author',
      6 => 'departments',
      7 => 'link',
    ];

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    // Build a fresh, factory-scoped base query for each use.
    $baseQuery = function () use ($isSuperFactory) {
      return $isSuperFactory
        ? Training::query()
        : Training::where('factory_id', auth()->user()->factory_id);
    };

    $totalData = $baseQuery()->count();

    if (empty($search)) {
      $totalFiltered = $totalData;
      $notices = $baseQuery()
        ->offset($start)
        ->limit($limit)
        ->orderBy('id', 'desc')
        ->get();
    } else {
      // Grouped so the search never breaks factory scoping.
      $searchQuery = $baseQuery()->where(function ($query) use ($search) {
        $query->where('id', 'LIKE', "%{$search}%")
          ->orWhere('title', 'LIKE', "%{$search}%")
          ->orWhere('description', 'LIKE', "%{$search}%")
          ->orWhere('date', 'LIKE', "%{$search}%")
          ->orWhere('author', 'LIKE', "%{$search}%")
          ->orWhere('departments', 'LIKE', "%{$search}%");
      });

      $totalFiltered = $searchQuery->count();
      $notices = $searchQuery
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
    }

    $data = [];
    $sl = 1;
    foreach ($notices as $notice) {
      $nestedData['sl'] = $sl;
      $sl++;
      $nestedData['id'] = $notice->id;
      $nestedData['title'] = $notice->title;
      $nestedData['description'] = $notice->description;
      $nestedData['link'] = $notice->link;
      $nestedData['departments'] = $notice->departments;
      $nestedData['date'] = $notice->date;
      $nestedData['author'] = $notice->author;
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
    // return $request->toArray();
    $imageName = 'training.jpg';
    if($request->image){
      $image = $request->image;
      $imageName = time().'.'.$image->getClientOriginalExtension();
      $image->move(public_path('images'), $imageName);
    }

    if ($dataID != -1) {
      $notice = Training::where('id', $dataID)->first();
      if($request->image){
        $notice->title = $imageName; 
      }
      $notice->title = $request->title; 
      $notice->description = $request->description;
      $notice->departments = $request->departments;
      $notice->link = $request->link;
      $notice->date =  now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $notice->author = $request->author;
      $notice->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new notice
      $notice = new Training();
      $notice->title = $request->title; 
      $notice->description = $request->description;
      $notice->departments = $request->departments;
      $notice->date =  now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $notice->imageUrl = $imageName;
      $notice->author = $request->author;
      $notice->link = $request->link;
      $notice->factory_id = Auth()->user()->factory_id;
      $notice->save();

      $this->firebaseService->pushNotification('ViewTrainingScreen', $notice);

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
    $data = Training::findOrFail($id);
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
    Training::where('id', $id)->delete();
  }
}
