<?php

namespace App\Http\Controllers\factory;

use App\Http\Controllers\Controller;
use App\Mail\DeleteFactoryMail;
use App\Models\Factory;
use App\Models\User;
use App\Models\Session;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;

class FactoryManagement extends Controller
{
  /**
   * Redirect to factory-management view.
   *
   */
  public function FactoryManagement()
  {
    // dd('factoryManagement');
    $factorys = Factory::all();
    $dataCount = $factorys->count();
    $verified = 0;
    $notVerified = 0;
    $usersUnique = 0;
    $userDuplicates = 0;
    $factory_count = Factory::count();

    return view('content.factory.factory-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'factory_count' => $factory_count,
      'suspended_factory' => 0,
      'activated_factory' => $factory_count,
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
      2 => 'location',
      3 => 'number_of_workers',
      4 => 'time_zone',
      5 => 'ticketAccess',
      6 => 'id',
    ];

    $search = [];

    $totalData = Factory::count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'created_at';
    $dir = $request->input('order.0.dir', 'desc');

    if (empty($request->input('search.value'))) {
      $factorys = Factory::offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();
    } else {
      $search = $request->input('search.value');

      $factorys = Factory::where('id', 'LIKE', "%{$search}%")
        ->orWhere('name', 'LIKE', "%{$search}%")
        ->offset($start)
        ->limit($limit)
        ->orderBy($order, $dir)
        ->get();

      $totalFiltered = Factory::where('id', 'LIKE', "%{$search}%")
        ->orWhere('name', 'LIKE', "%{$search}%")
        ->count();
    }
    $data = [];

    if (!empty($factorys)) {
      // providing a dummy id instead of database ids
      $ids = $start;

      foreach ($factorys as $factory) {
        $nestedData['id'] = $factory->id;
        $nestedData['name'] = $factory->name;
        $nestedData['suspand'] = $factory->suspand;
        $nestedData['location'] = $factory->location;
        $nestedData['number_of_workers'] = $factory->number_of_workers;
        $nestedData['time_zone'] = $factory->time_zone;
        $nestedData['ticketAccess'] = $factory->ticketAccess;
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

    $imageName = 'factory.jpg';
    if($request->image){
      $image = $request->image;
      $imageName = time().'.'.$image->getClientOriginalExtension();
      $image->move(public_path('images'), $imageName);
    }

    if ($dataID != -1) {
      if($request->image){
        Factory::updateOrCreate(
          ['id' => $dataID],
          [
            'imageUrl' => $imageName,
          ]
        );
      }
      Factory::updateOrCreate(
        ['id' => $dataID],
        [
          'name' => $request->name,
          'location' => $request->location,
          'number_of_workers' =>  $request->workerNumbers,
          'time_zone' =>  $request->time_zone,
          'ticketAccess' =>  $request->ticketAccess,
        ]
      );

      // user updated
      return response()->json('Updated');
    } else {
      // create new factory
      $factory = new Factory();
      $factory->name = $request->name; 
      $factory->location = $request->location;
      $factory->number_of_workers =  $request->workerNumbers;
      $factory->time_zone =  $request->time_zone;
      $factory->ticketAccess =  $request->ticketAccess;
      $factory->save();
      $super = User::where('roleId', 1)->first();
      $super->factories .= ','.$factory->id;
      $super->save();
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
    $data = Factory::findOrFail($id);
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
    $super = User::where('roleId', 1)->first();
    $array = explode(",", $super->factories);
    $valuesToRemove = [$id];
    $array = array_diff($array, $valuesToRemove);
    $result = implode(",", $array);
    $super->factories = $result;
    $super->save();
    Factory::where('id', $id)->delete();
  }
  public function suspand($id)
  {
    $factory = Factory::where('id', $id)->first();
    $factory->suspand = 1;
    $factory->save();

    $users = User::where('factory_id', $id)->whereNotIn('roleId', [4, 1])->get();
    foreach($users as $user){
      $session = Session::where('user_id', $user->id)->first();
      if($session) $session->delete();
    }
    return redirect()->back()->with(['success' => 'Organization suspansion successful !!!']);
  }
  public function unsuspand($id)
  {
    $factory = Factory::where('id', $id)->first();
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
