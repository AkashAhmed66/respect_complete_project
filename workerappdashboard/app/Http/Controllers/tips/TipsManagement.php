<?php

namespace App\Http\Controllers\tips;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Factory;
use App\Models\NotificationQueue;
use App\Models\Tips;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Services\FirebaseService;


use function Laravel\Prompts\alert;

class TipsManagement extends Controller
{
  /**
   * Redirect to tip-management view.
   *
   */
  protected $firebaseService;

  public function __construct(FirebaseService $firebaseService)
  {
      $this->firebaseService = $firebaseService;
  }

  public function TipsManagement()
  {
    // dd('tipManagement');
    $total_user = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->count();
    $tips = Tips::where('factory_id', auth()->user()->factory_id)
                            ->orderBy('created_at', 'desc')
                            ->first();
    $tips_seen = 0;                        
    if($tips) $tips_seen = NotificationQueue::where('type', 'tips')
                        ->where('not_id', $tips->id)->count();
    $total_tips = Tips::where('factory_id', auth()->user()->factory_id)->count();
    if(auth()->user()->factory_id !== null && auth()->user()->factory_id == 0){
      $tips = Tips::all();
      $dataCount = $tips->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

      return view('content.tips.tips-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_tips' => $total_tips,
        'total_user' => $total_user,
        'tips_seen' => $tips_seen
      ]);
    }else{
      $tips = Tips::where('factory_id', auth()->user()->factory_id)->get();
      $dataCount = $tips->count();
      $verified = 0;
      $notVerified = 0;
      $usersUnique = 0;
      $userDuplicates = 0;

      $departments = Department::where('factoryId', auth()->user()->factory_id)->get();

      return view('content.tips.tips-management', [
        'totalUser' => $dataCount,
        'verified' => $verified,
        'notVerified' => $notVerified,
        'userDuplicates' => $userDuplicates,
        'departments' => $departments,
        'total_tips' => $total_tips,
        'total_user' => $total_user,
        'tips_seen' => $tips_seen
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
    // Super factory (factory_id == 0) sees every tip; everyone else is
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
      8 => 'link'
    ];

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    // Build a fresh, factory-scoped base query for each use.
    $baseQuery = function () use ($isSuperFactory) {
      return $isSuperFactory
        ? Tips::query()
        : Tips::where('factory_id', auth()->user()->factory_id);
    };

    $totalData = $baseQuery()->count();

    if (empty($search)) {
      $totalFiltered = $totalData;
      $tips = $baseQuery()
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
      $tips = $searchQuery
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
    }

    $data = [];
    $sl = 1;
    foreach ($tips as $tip) {
      $nestedData['sl'] = $sl;
      $sl++;
      $nestedData['id'] = $tip->id;
      $nestedData['title'] = $tip->title;
      $nestedData['description'] = $tip->description;
      $nestedData['departments'] = $tip->departments;
      $nestedData['categoryId'] = $tip->categoryId;
      $nestedData['date'] = $tip->date;
      $nestedData['imageUrl'] = $tip->imageUrl;
      $nestedData['author'] = $tip->author;
      $nestedData['link'] = $tip->link;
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
      // update the value
      
      $tip = Tips::where('id', $dataID)->first();
      $tip->title = $request->title;
      $tip->description = $request->description;
      $tip->departments = $request->departments;
      $tip->date =  now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $tip->author = $request->author;
      $tip->categoryId = $request->category;
      $tip->link = $request->link;

      if($request->image){
        $image = $request->image;
        $imageName = time().'.'.$image->getClientOriginalExtension();
        $image->move(public_path('images'), $imageName);
        $tip->imageUrl = $imageName;
      }
      $tip->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new tip
      $imageName = 'tips.jpg';
      if($request->image){
        $image = $request->image;
        $imageName = time().'.'.$image->getClientOriginalExtension();
        $image->move(public_path('images'), $imageName);
      }
      $tip = new Tips();
      $tip->title = $request->title;
      $tip->description = $request->description;
      $tip->departments = $request->departments;
      $tip->date =  now()->setTimezone($factory->time_zone)->format('Y-m-d H:i:s');
      $tip->imageUrl = $imageName;
      $tip->author = $request->author;
      $tip->categoryId = $request->category;
      $tip->link = $request->link;
      $tip->factory_id = Auth()->user()->factory_id;
      $tip->save();

      $this->firebaseService->pushNotification('ViewTipScreen', $tip);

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
    $data = Tips::findOrFail($id);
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
    Tips::where('id', $id)->delete();
  }
}
