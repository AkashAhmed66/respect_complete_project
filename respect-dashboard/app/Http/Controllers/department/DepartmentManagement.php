<?php

namespace App\Http\Controllers\department;

use App\Http\Controllers\Controller;
use App\Models\Department;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Str;

class DepartmentManagement extends Controller
{

  public function DepartmentManagement()
  {
    $factoryId = auth()->user()->factory_id;
    $users = Department::where('factoryId', $factoryId);
    $dataCount = $users->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;

    return view('content.department.department-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'factoryId' => $factoryId
    ]);
  }
  
  public function ShowDepartments($factoryId)
  {
    abort_unless(auth()->user()->canAccessFactory($factoryId), 403);
    $users = Department::where('factoryId', $factoryId);
    $dataCount = $users->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;

    return view('content.department.department-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'factoryId' => $factoryId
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
      2 => 'name',
      3 => 'factoryId',
    ];

    $search = [];

    $totalData = Department::count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')];
    $dir = $request->input('order.0.dir');

    if (empty($request->input('search.value'))) {
        if($order && $dir){
          $users = Department::offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
        }else{
        $users = Department::offset($start)
        ->limit($limit)
        ->orderBy('id', 'desc')
        ->get();
        }
    } else {
      $search = $request->input('search.value');

      $users = Department::where('name', 'LIKE', "%{$search}%")
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();

      $users = $users->filter(function ($notice) {
        if($notice->factory_id == auth()->user()->factory_id) return $notice;
      });

      $totalFiltered = $users->count();
    }

    $data = [];

    if (!empty($users)) {
      // providing a dummy id instead of database ids
      $ids = $start;
      $sl = 1;
      foreach ($users as $user) {
        $nestedData['id'] = $user->id;
        $nestedData['sl'] = $sl;
        $sl++;
        $nestedData['name'] = $user->name;
        $nestedData['factoryId'] = $user->factoryId;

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
   * @param  \Illuminate\Http\Request  $request
   * @return \Illuminate\Http\Response
   */
  


  public function store(Request $request)
  {

    $dataID = $request->id;
    if ($dataID != -1) {
      $dep = Department::where('id', $dataID)->first();
      $dep->name = $request->name;
      $dep->save();
      // user updated
      return response()->json('Updated');
    } else {
      // create new factory
      $existing = Department::where('name', $request->name)->where('factoryId', $request->factoryId)->first();

      if($existing){
        return response()->json(['message' => "already exits"], 422);
      }
      
      $dep = new Department();
      $dep->name = $request->name; 
      $dep->factoryId = $request->factoryId;
      $dep->save();

      return response()->json('Created');
    }
  }

  /**
   * Display the specified resource.
   *
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function show(Request $request, $id)
  {
    abort_unless(auth()->user()->canAccessFactory($id), 403);
    $columns = [
      1 => 'id',
      2 => 'name',
      3 => 'email',
      4 => 'phone',
      5 => 'email_verified_at',
    ];

    $search = [];
    if($id == null) $id = 1;
    $totalData = Department::where('factoryId', $id)->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    $query = Department::where('factoryId', $id);
    if (!empty($search)) {
      $query->where('name', 'LIKE', "%{$search}%");
      $totalFiltered = $query->count();
    }

    $users = $query
      ->offset($start)
      ->limit($limit)
      ->orderBy($order, $dir)
      ->get();

    $data = [];

    if (!empty($users)) {
      // providing a dummy id instead of database ids
      $ids = $start;
      $sl = 1;
      foreach ($users as $user) {
        $nestedData['id'] = $user->id;
        $nestedData['sl'] = $sl;
        $sl++;
        $nestedData['fake_id'] = ++$ids;
        $nestedData['name'] = $user->name;
        $nestedData['phone'] = $user->phone;
        $nestedData['email'] = $user->email;
        $nestedData['email_verified_at'] = $user->email_verified_at;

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
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function edit($id): JsonResponse
  {
    $user = Department::findOrFail($id);
    return response()->json($user);
  }

  /**
   * Update the specified resource in storage.
   *
   * @param  \Illuminate\Http\Request  $request
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function update(Request $request, $id)
  {
  }

  /**
   * Remove the specified resource from storage.
   *
   * @param  int  $id
   * @return \Illuminate\Http\Response
   */
  public function destroy($id)
  {
    $users = Department::where('id', $id)->delete();
  }
}
