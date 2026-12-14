<?php

namespace App\Http\Controllers\Legacy;

use App\Http\Controllers\Controller;
use App\Models\NotificationCount;
use App\Models\SeenMarker;
use App\Models\User;
use App\Services\BadgeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function __construct(private readonly BadgeService $badges) {}

    /**
     * The old app downloaded every user's seen markers to colour its unread dots. That does not scale (and
     * exposes other users' activity), so the list is empty: old clients show items as unread until they upgrade.
     */
    public function index(): JsonResponse
    {
        return response()->json([]);
    }

    public function store(Request $request): int
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(SeenMarker::TYPES)],
            'not_id' => ['required', 'integer'],
            'user_id' => ['required', 'integer'],
        ]);

        DB::table('notification_queues')->insertOrIgnore($data + ['created_at' => now(), 'updated_at' => now()]);

        return 1;
    }

    public function counts(int $userId): JsonResponse
    {
        $row = NotificationCount::where('user_id', $userId)->first();

        return response()->json($row ?? array_fill_keys(array_values(NotificationCount::COLUMNS), 0));
    }

    public function flush(Request $request): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer'],
            // Whitelist: this value used to be pasted into the SQL as a column name.
            'counter' => ['required', Rule::in(array_values(NotificationCount::COLUMNS))],
        ]);

        $user = User::find($data['user_id']);
        if ($user) {
            $this->badges->reset($user, array_search($data['counter'], NotificationCount::COLUMNS, true));
        }

        return response()->json(['message' => 'Notification count updated successfully.']);
    }
}
