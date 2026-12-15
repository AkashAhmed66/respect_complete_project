<?php

namespace App\Http\Controllers\laravel_example;

use App\Http\Controllers\Controller;
use App\Imports\DeleteUser;
use App\Models\Factory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Str;
use App\Imports\UsersImport;
use App\Exports\UsersExport;
use App\Models\Department;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\HeadingRowImport;

use function Laravel\Prompts\error;

class UserManagement extends Controller
{
  public function import(Request $request)
  {
      $fileCheck = Validator::make($request->all(), [
          'excel' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
      ], [
          'excel.required' => 'Please choose a file to upload.',
          'excel.file' => 'The upload failed. Please try again.',
          'excel.mimes' => 'Invalid file type. Please upload an Excel (.xlsx, .xls) or CSV file.',
          'excel.max' => 'The file is too large (maximum 10 MB).',
      ]);
      if ($fileCheck->fails()) {
          return redirect()->back()->with('import_error', $fileCheck->errors()->first('excel'));
      }

      try {
          // The sheet must use the sample file's headings
          $headings = $this->readingExcel(fn () => (new HeadingRowImport)->toArray($request->file('excel')))[0][0] ?? [];
          $missing = array_diff(['name', 'email', 'phone'], $headings);
          if ($missing) {
              return redirect()->back()->with('import_error',
                  'Invalid file format: missing column(s) ' . implode(', ', $missing) . '. Please use the sample file.');
          }

          Log::info('User import started.', [
              'user_id' => auth()->id(),
              'file_name' => $request->file('excel')?->getClientOriginalName(),
          ]);

          // Wrap the whole import in a transaction so that if ANY row fails
          // (duplicate, missing data, etc.) every row inserted so far is
          // rolled back and nothing is half-imported.
          DB::transaction(function () use ($request) {
              $this->readingExcel(fn () => Excel::import(new UsersImport, $request->file('excel')));
          });

          Log::info('User import completed successfully.', [
              'user_id' => auth()->id(),
              'file_name' => $request->file('excel')?->getClientOriginalName(),
          ]);

          return redirect()->back()->with('success', 'Users Imported Successfully');

      } catch (ExcelValidationException $e) {

          // Group failures by row so each offending row is shown once with its
          // full data (the complete row) and every error that applies to it.
          $grouped = [];
          foreach ($e->failures() as $failure) {
              $row = $failure->row();

              if (!isset($grouped[$row])) {
                  $rowData = collect($failure->values())
                      ->map(function ($value, $key) {
                          $value = is_array($value) ? implode(', ', $value) : $value;
                          return $key . ': ' . (($value === null || $value === '') ? '—' : $value);
                      })
                      ->implode(' | ');

                  $grouped[$row] = [
                      'row' => $row,
                      'data' => $rowData,
                      'errors' => [],
                  ];
              }

              foreach ($failure->errors() as $error) {
                  $grouped[$row]['errors'][] = $error;
              }
          }

          ksort($grouped);
          $importErrors = array_values($grouped);

          Log::error('User import failed due to row validation errors.', [
              'user_id' => auth()->id(),
              'file_name' => $request->file('excel')?->getClientOriginalName(),
              'errors' => $importErrors,
          ]);

          return redirect()->back()->with([
              'import_error' => 'Import failed. No rows were imported. Please fix the following and upload again:',
              'import_errors' => $importErrors,
          ]);

      } catch (\Exception $e) {

          Log::error('User import failed.', [
              'user_id' => auth()->id(),
              'file_name' => $request->file('excel')?->getClientOriginalName(),
              'message' => $e->getMessage(),
              'exception' => get_class($e),
              'line' => $e->getLine(),
              'file' => $e->getFile(),
              'trace' => $e->getTraceAsString(),
          ]);

          return redirect()->back()->with([
              'import_error' => 'Import failed. No rows were imported. The file could not be read or contains invalid data.'
          ]);
      }
  }

  /**
   * Run an Excel read, ignoring PhpSpreadsheet's open_basedir warnings.
   *
   * PhpSpreadsheet's Xlsx reader calls file_exists() on paths inside the zip
   * (e.g. /xl/worksheets/sheet1.xml). Under open_basedir (production) that
   * warns, and Laravel turns the warning into an exception. file_exists()
   * still returns false, which is the expected result, so the read is correct.
   */
  private function readingExcel(callable $read)
  {
      $previous = set_error_handler(function ($level, $message, ...$rest) use (&$previous) {
          if (str_contains($message, 'open_basedir restriction in effect')) {
              return true;
          }

          return $previous ? $previous($level, $message, ...$rest) : false;
      });

      try {
          return $read();
      } finally {
          restore_error_handler();
      }
  }

  public function deleteUsingExcel(Request $request)
  {
      $this->readingExcel(fn () => Excel::import(new DeleteUser, $request->excel));

      return redirect()->back()->with('success', 'Users Deleted Successfully');
  }
  public function export() 
  {
      return Excel::download(new UsersExport, 'users.xlsx');
  }
  public function ShowUsers()
  {
    $users = User::where('factory_id', auth()->user()->factory_id)->whereNotIn('roleId', [4, 1])->get();
    $dataCount = $users->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;
    $departments = Department::where('factoryId', auth()->user()->factory_id)->get();
    return view('content.factory_employee.factory-employee-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'factoryId' => auth()->user()->factory_id,
      'departments' => $departments,
    ]);
  }

  public function ShowAdmins($id)
  {
    abort_unless(auth()->user()->canAccessFactory($id), 403);
    $users = User::where('factory_id', $id)->whereNotIn('roleId', [4, 1])->get();
    $dataCount = $users->count();
    $verified = 0;
    $notVerified = 0;
    $userDuplicates = 0;

    return view('content.factory_admins.factory-admin-management', [
      'totalUser' => $dataCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
      'factoryId' => $id
    ]);
  }

  public function UserManagement()
  {
    // dd('UserManagement');
    $users = User::where('roleId', '!=', 4)->get();
    $userCount = $users->count();
    $verified = User::whereNotNull('email_verified_at')->whereNotIn('roleId', [4, 1])->get()->count();
    $notVerified = User::whereNull('email_verified_at')->whereNotIn('roleId', [4, 1])->get()->count();
    $usersUnique = $users->unique(['email']);
    $userDuplicates = $users->diff($usersUnique)->count();

    return view('content.laravel-example.user-management', [
      'totalUser' => $userCount,
      'verified' => $verified,
      'notVerified' => $notVerified,
      'userDuplicates' => $userDuplicates,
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
      3 => 'email',
      4 => 'email_verified_at',
    ];

    $search = [];

    $query = User::whereNotIn('roleId', [4, 1]);
    $totalData = $query->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    if (empty($search)) {
      $query->orderBy('roleId', 'asc');
    } else {
      // Grouped so the search never breaks the role and factory scoping.
      $query->where(function ($query) use ($search) {
        $query->where('name', 'LIKE', "%{$search}%")
          ->orWhere('email', 'LIKE', "%{$search}%");
      });
      $totalFiltered = $query->count();
      $query->orderBy($order, $dir);
    }

    $users = $query
      ->offset($start)
      ->limit($limit)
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
  
  public function storeAdmin(Request $request, $factoryId)
  {
    abort_unless(auth()->user()->canAccessFactory($factoryId), 403);
    // return $request->toArray();
    $userID = $request->id;

    if ($userID != -1) {
      // update the value
      
      $user = User::where('id', $userID)->first();
      $user->name = $request->name;
      $user->email = $request->email;
      $user->phone = $request->userContact;
      $user->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new one if email is unique
      $userEmail = User::where('email', $request->email)->first();

      if (empty($userEmail)) {
        // 'password' => bcrypt(Str::random(10))

        $factory = Factory::where('id', $factoryId)->first();

        $user = new User;
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->userContact;
        $user->roleId = 2;
        $user->factory_id = $factoryId;
        $user->factory_name = $factory->name;
        $user->password = bcrypt('nopassword');
        $user->save();
        // user created
        return response()->json('Created');
      } else {
        // user already exist
        return response()->json(['message' => "already exits"], 422);
      }
    }
  }

  public function storeEmployee(Request $request, $factoryId)
  {
    abort_unless(auth()->user()->canAccessFactory($factoryId), 403);
    // return $request->toArray();
    $userID = $request->id;

    if ($userID != -1) {
      // update the value
      
      $user = User::where('id', $userID)->first();
      $user->name = $request->name;
      $user->email = $request->email;
      $user->phone = $request->userContact;
      $user->designation = $request->designation;
      $user->companyId = $request->companyId;
      $user->department = $request->department;
      $user->section = $request->section;
      $user->gender = $request->gender;
      $user->save();

      // user updated
      return response()->json('Updated');
    } else {
      // create new one if email is unique
      $userEmail = User::where('email', $request->email)->first();

      if (empty($userEmail)) {
        // 'password' => bcrypt(Str::random(10))

        $factory = Factory::where('id', $factoryId)->first();

        $user = new User;
        $user->name = $request->name;
        $user->email = $request->email;
        $user->phone = $request->userContact;
        $user->roleId = 3;
        $user->factory_id = $factoryId;
        $user->factory_name = $factory->name;
        $user->password = bcrypt('nopassword');
        $user->designation = $request->designation;
        $user->companyId = $request->companyId;
        $user->department = $request->department;
        $user->section = $request->section;
        $user->gender = $request->gender;
        $user->save();
        // user created
        return response()->json('Created');
      } else {
        // user already exist
        return response()->json(['message' => "already exits"], 422);
      }
    }
  }

  public function store(Request $request)
  {
    $userID = $request->id;

    if ($userID) {
      // update the value
      $users = User::updateOrCreate(
        ['id' => $userID],
        [
          'name' => $request->name, 
          'email' => $request->email,
          'phone' => $request->userContact,
          'roleId' => $request->role,
        ]
      );

      // user updated
      return response()->json('Updated');
    } else {
      // create new one if email is unique
      $userEmail = User::where('email', $request->email)->first();

      if (empty($userEmail)) {
        $users = User::updateOrCreate(
          ['id' => $userID],
          [
            'name' => $request->name,
            'email' => $request->email,
            'password' => bcrypt(Str::random(10))
          ]
        );

        // user created
        return response()->json('Created');
      } else {
        // user already exist
        return response()->json(['message' => "already exits"], 422);
      }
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
    $query = User::where('factory_id', $id)->whereNotIn('roleId', [4, 1]);
    $totalData = $query->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    if (empty($search)) {
      $query->orderBy('roleId', 'asc');
    } else {
      // Grouped so the search never breaks the role and factory scoping.
      $query->where(function ($query) use ($search) {
        $query->where('name', 'LIKE', "%{$search}%")
          ->orWhere('email', 'LIKE', "%{$search}%");
      });
      $totalFiltered = $query->count();
      $query->orderBy($order, $dir);
    }

    $users = $query
      ->offset($start)
      ->limit($limit)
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
        $nestedData['role'] = $user->roleId;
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

  public function ShowAllUsers(Request $request, $id)
  {
    abort_unless(auth()->user()->canAccessFactory($id), 403);
    $columns = [
      1 => 'id',
      2 => 'name',
      3 => 'email',
      4 => 'phone',
      5 => 'designation',
      6 => 'companyId',
      7 => 'department',
      8 => 'section',
      9 => 'email_verified_at',
      10 => 'gender',
    ];

    $search = [];

    $query = User::where('factory_id', $id)->whereNotIn('roleId', [4, 1]);
    $totalData = $query->count();

    $totalFiltered = $totalData;

    $limit = $request->input('length');
    $start = $request->input('start');
    $order = $columns[$request->input('order.0.column')] ?? 'id';
    $dir = $request->input('order.0.dir') ?? 'desc';
    $search = $request->input('search.value');

    if (empty($search)) {
      $query->orderBy('roleId', 'asc');
    } else {
      // Grouped so the search never breaks the role and factory scoping.
      $query->where(function ($query) use ($search) {
        $query->where('name', 'LIKE', "%{$search}%")
          ->orWhere('email', 'LIKE', "%{$search}%");
      });
      $totalFiltered = $query->count();
      $query->orderBy($order, $dir);
    }

    $users = $query
      ->offset($start)
      ->limit($limit)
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
        $nestedData['designation'] = $user->designation;
        $nestedData['companyId'] = $user->companyId;
        $nestedData['department'] = $user->department;
        $nestedData['section'] = $user->section;
        $nestedData['gender'] = $user->gender;
        $nestedData['role'] = $user->roleId;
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
    $user = User::findOrFail($id);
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
    $users = User::where('id', $id)->delete();
  }

  public function downloadExcel () 
  {
    $filePath = public_path('samples/employees-sample.xlsx');

    if (file_exists($filePath)) {
        return Response::download($filePath);
    } else {
        return abort(404, 'File not found');
    }
  }
  public function chnagePassword(Request $request) 
  {
    $user = User::where('id', $request->id)->first();
    $user->password = $request->password;
    $user->save();
    return redirect()->back()->with('success', 'Password Changed Successfully');
  }
  public function changeProfilePassword(Request $request) 
  {
    $user = User::where('id', $request->id)->first();
    if(Hash::check($request->currentPassword, $user->password) && $request->newPassword == $request->confirmPassword){
      $user = User::where('id', $request->id)->first();
      $user->password = $request->newPassword;
      $user->save();
      return 1;
    }else{
      return 0;
    }
  }
  public function editProfile(Request $request)
  {
      $user = auth()->user();

      $validatedData = $request->validate([
          'fullName' => 'required|string|max:255',
          'factory_name' => 'nullable|string|max:255',
          'phone' => 'nullable|string|max:20',
          'designation' => 'nullable|string|max:255',
          'department' => 'nullable|string|max:255',
          'countryCode' => 'nullable|string|max:10',
          'gender' => 'nullable|string|in:male,female',
          'upload' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048', // 2MB Max
      ]);

      $user->name = $validatedData['fullName'];
      $user->factory_name = $validatedData['factory_name'];
      $user->phone = $validatedData['phone'];
      $user->designation = $validatedData['designation'];
      $user->department = $validatedData['department'];
      $user->countryCode = $validatedData['countryCode'];
      $user->gender = $validatedData['gender'];

      $responseData = ['message' => 'Profile updated successfully!'];

      if ($request->hasFile('upload')) {
          $image = $request->file('upload');
          $imageName = time() . '.' . $image->getClientOriginalExtension();
          $image->move(public_path('images'), $imageName);
          $user->imageUrl = $imageName;
          $responseData['imageUrl'] = 'images/' . $imageName;
      }

      $user->save();

      return response()->json($responseData);
  }
  public function editProfilePicture(Request $request) 
  {
    // return $request->image;
    $user = User::where('id', auth()->user()->id)->first();
    $image = $request->image;
    $imageName = time().'.'.$image->getClientOriginalExtension();
    $image->move(public_path('images'), $imageName);
    $user->imageUrl = $imageName;
    $user->save();
    return 1;
  }
  public function SuperAdmin() 
  {
    $user = User::where('id', auth()->user()->id)->first();
    $user->section = null;
    $user->save();

    return redirect()->route('dashboard-analytics');
  }

  
}
