<?php

namespace App\Http\Controllers\section;

use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Section;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Str;

class SectionManagement extends Controller
{

  public function ShowDepartments($departmentId)
  {
    abort_unless(auth()->user()->canAccessFactory(Department::where('id', $departmentId)->value('factoryId')), 403);
    $users = Section::where('departmentId', $departmentId);
    $dataCount = $users->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;

    return view('content.section.section-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'departmentId' => $departmentId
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
      3 => 'departmentId',
    ];

    $search = [];

    $totalData = Section::count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')];
    $dir = $request->input('order.0.dir');

    if (empty($request->input('search.value'))) {
        if($order && $dir){
          $users = Section::offset($start)
          ->limit($limit)
          ->orderBy($order, $dir)
          ->get();
        }else{
          $users = Section::offset($start)
          ->limit($limit)
          ->orderBy('id', 'desc')
          ->get();
        }
    } else {
      $search = $request->input('search.value');

      $users = Section::where('id', 'LIKE', "%{$search}%")
        ->orWhere('name', 'LIKE', "%{$search}%")
        ->orWhere('email', 'LIKE', "%{$search}%")
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();

      $totalFiltered = Section::where('id', 'LIKE', "%{$search}%")
        ->orWhere('name', 'LIKE', "%{$search}%")
        ->orWhere('email', 'LIKE', "%{$search}%")
        ->count();
    }

    $data = [];

    if (!empty($users)) {
      // providing a dummy id instead of database ids
      $ids = $start;

      foreach ($users as $user) {
        $nestedData['id'] = $user->id;
        $nestedData['name'] = $user->name;
        $nestedData['departmentId'] = $user->departmentId;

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
      $dep = Section::where('id', $dataID)->first();
      $dep->name = $request->name;
      $dep->save();
      // user updated
      return response()->json('Updated');
    } else {
      // create new factory
      $existing = Section::where('name', $request->name)->where('departmentId', $request->departmentId)->first();

      if($existing){
        return response()->json(['message' => "already exits"], 422);
      }
      
      $dep = new Section();
      $dep->name = $request->name; 
      $dep->departmentId = $request->departmentId;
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
  public function show(Request $request, $departmentId)
  {
    abort_unless(auth()->user()->canAccessFactory(Department::where('id', $departmentId)->value('factoryId')), 403);
    $columns = [
      1 => 'id',
      2 => 'name',
      3 => 'departmentId',
    ];

    $search = [];

    $totalData = Section::where('departmentId', $departmentId)->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    $query = Section::where('departmentId', $departmentId);
    if (!empty($search)) {
      // Grouped so the search never breaks department scoping.
      $query->where(function ($query) use ($search) {
        $query->where('id', 'LIKE', "%{$search}%")
          ->orWhere('name', 'LIKE', "%{$search}%");
      });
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

      foreach ($users as $user) {
        $nestedData['id'] = $user->id;
        $nestedData['name'] = $user->name;
        $nestedData['departmentId'] = $user->departmentId;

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
    $user = Section::findOrFail($id);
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
    $users = Section::where('id', $id)->delete();
  }
}
