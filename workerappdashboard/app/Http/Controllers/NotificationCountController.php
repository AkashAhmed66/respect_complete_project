<?php

namespace App\Http\Controllers;

use App\Models\NotificationCount;
use App\Http\Requests\StoreNotificationCountRequest;
use App\Http\Requests\UpdateNotificationCountRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class NotificationCountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreNotificationCountRequest $request)
    {
        // Split the departments string by ',' and trim each department
        $departments = array_map('trim', explode(',', $request->departments));
        $factoryId = Auth::user()->factory_id;

        // Find users from the specified factory and departments
        $users = User::where('factory_id', $factoryId)
                    ->whereIn('department', $departments)
                    ->get();
        
        $more = 0;
        if (in_array($request->counter, ['quiz_count', 'survey_count', 'training_count'])) {
            $more = 1;
        }
        foreach ($users as $user) {
            // Update or create the NotificationCount record for each user
            NotificationCount::updateOrCreate(
                ['user_id' => $user->id], // Condition to check for existing record
                [
                    $request->counter => DB::raw('IFNULL(' . $request->counter . ', 0) + 1'),
                    "more_count" => DB::raw('IFNULL(more_count, 0) + '.$more),
                    'factory_id' => $factoryId
                ] // Increment the value or set it to 1 if null
            );
        }

        return response()->json(['message' => 'Notification count updated successfully.']);
    }

    /**
     * decrease a newly created resource in storage.
     */
    public function delete(Request $request)
    {
        // Split the departments string by ',' and trim each department
        $departments = array_map('trim', explode(',', $request->departments));
        $factoryId = Auth::user()->factory_id;

        // Find users from the specified factory and departments
        $users = User::where('factory_id', $factoryId)
                    ->whereIn('department', $departments)
                    ->get();
        $more = 0;
        if (in_array($request->counter, ['quiz_count', 'survey_count', 'training_count'])) {
            $more = 1;
        }
        foreach ($users as $user) {
            // Update or create the NotificationCount record for each user
            NotificationCount::updateOrCreate(
                ['user_id' => $user->id], // Condition to check for existing record
                [
                    $request->counter => DB::raw('GREATEST(IFNULL(' . $request->counter . ', 0) - 1, 0)'),
                    'more_count' => DB::raw('GREATEST(IFNULL(more_count, 0) - '.$more.', 0)'),
                    'factory_id' => $factoryId
                ]
            );
        }

        return response()->json(['message' => 'Notification count updated successfully.']);
    }

    /**
     * Display the specified resource.
     */
    public function show(NotificationCount $notificationCount)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(NotificationCount $notificationCount)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateNotificationCountRequest $request, NotificationCount $notificationCount)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(NotificationCount $notificationCount)
    {
        //
    }

    public function generateQRCode()
    {
        $filePath = public_path('images/qrcode/qrcode.jpg');

        if (file_exists($filePath)) {
            return response()->download($filePath, 'qrcode.jpg');
        } else {
            abort(404, 'QR Code not found.');
        }
    }

}
