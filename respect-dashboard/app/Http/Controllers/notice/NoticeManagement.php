<?php

namespace App\Http\Controllers\notice;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\Notice;
use App\Models\User;
use App\Models\NotificationQueue;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\FirebaseService;

class NoticeManagement extends Controller
{

  protected $firebaseService;

  public function __construct(FirebaseService $firebaseService)
  {
      $this->firebaseService = $firebaseService;
  }
  /**
   * Redirect to notice-management view.
   *
   */
  public function NoticeManagement()
  {
    // dd('NoticeManagement');
    $users_count = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->count();

    $notice = Notice::where('factory_id', auth()->user()->factory_id)
                        ->orderBy('created_at', 'desc')
                        ->first();
    $total_notice = Notice::where('factory_id', auth()->user()->factory_id)->count();
    $notice_seen = 0;
    if($notice)$notice_seen = NotificationQueue::where('type', 'notice')
                                    ->where('not_id', $notice->id)->count();
    if(auth()->user()->factory_id !== null && auth()->user()->factory_id == 0){
      $notices = Notice::all();
      $dataCount = $notices->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

  
      return view('content.notice.notice-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $users_count,
        'total_notice' => $total_notice,
        'notice_seen' => $notice_seen
      ]);
    }else{
      $notices = Notice::where('factory_id', auth()->user()->factory_id)->get();
      $dataCount = $notices->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;
      
      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

      return view('content.notice.notice-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_user' => $users_count,
        'total_notice' => $total_notice,
        'notice_seen' => $notice_seen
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
    // Super factory (factory_id == 0) sees every notice; everyone else is
    // scoped to their own factory.
    $isSuperFactory = auth()->user()->factory_id !== null && auth()->user()->factory_id == 0;

    $columns = [
      1 => 'id',
      2 => 'title',
      3 => 'description',
      4 => 'date',
      5 => 'imageUrl',
      6 => 'author',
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
        ? Notice::query()
        : Notice::where('factory_id', auth()->user()->factory_id);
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
      $nestedData['date'] = $notice->date;
      $nestedData['imageUrl'] = $notice->imageUrl;
      $nestedData['author'] = $notice->author;
      $nestedData['departments'] = $notice->departments;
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
    $imageName = 'notice.jpg';
    if($request->image){
      $image = $request->image;
      $imageName = time().'.'.$image->getClientOriginalExtension();
      $image->move(public_path('images'), $imageName);
    }

    // dd($request->toArray());

    if ($dataID != -1) {
      $notice = Notice::where(['id' => $dataID])->first();
      if($request->image){
        $notice->imageUrl = $imageName;
      }
      $notice->title = $request->title; 
      $notice->description = $request->description;
      $notice->date =  now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $notice->author = $request->author;
      $notice->departments = $request->departments;
      $notice->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new notice
      $notice = new Notice();
      $notice->title = $request->title; 
      $notice->description = $request->description;
      $notice->date =  now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $notice->imageUrl = $imageName;
      $notice->author = $request->author;
      $notice->departments = $request->departments;
      $notice->factory_id = Auth()->user()->factory_id;
      $notice->save();

      $this->firebaseService->pushNotification('ViewNoticeScreen', $notice);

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
    $data = Notice::findOrFail($id);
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
    Notice::where('id', $id)->delete();
  }
}
