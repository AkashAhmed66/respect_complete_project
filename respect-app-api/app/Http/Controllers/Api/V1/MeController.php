<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ChangePasswordRequest;
use App\Http\Requests\Api\UpdateDeviceRequest;
use App\Http\Requests\Api\UploadPhotoRequest;
use App\Http\Resources\UserResource;
use App\Models\NotificationCount;
use App\Models\User;
use App\Services\AuthService;
use App\Services\BadgeService;
use App\Support\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class MeController extends Controller
{
    public function __construct(
        private readonly AuthService $auth,
        private readonly BadgeService $badges,
    ) {}

    public function show(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function changePassword(ChangePasswordRequest $request): Response
    {
        /** @var User $user */
        $user = $request->user();
        $user->forceFill(['password' => $request->string('password')->toString()])->save();

        // Everyone else holding this account (e.g. a stolen phone) is signed out.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()->id)->delete();

        return response()->noContent();
    }

    public function updatePhoto(UploadPhotoRequest $request): UserResource
    {
        /** @var User $user */
        $user = $request->user();
        $previous = $user->imageUrl;

        $user->forceFill(['imageUrl' => ImageStorage::store($request->file('image'), 'avatar')])->save();

        // Only remove files this API created (never the shared defaults or dashboard uploads).
        if ($previous && str_starts_with($previous, 'avatar-')) {
            File::delete(ImageStorage::directory().DIRECTORY_SEPARATOR.basename($previous));
        }

        return new UserResource($user);
    }

    public function updateDevice(UpdateDeviceRequest $request): Response
    {
        $this->auth->registerDevice($request->user(), $request->input('fcm_token'));

        return response()->noContent();
    }

    public function badges(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->badges->snapshot($request->user())]);
    }

    /** Clears one badge and answers with all of them as they are now, so the app needs no second request. */
    public function resetBadge(Request $request, string $counter): JsonResponse
    {
        abort_unless(array_key_exists($counter, NotificationCount::COLUMNS), 404);
        $this->badges->reset($request->user(), $counter);

        return response()->json(['data' => $this->badges->snapshot($request->user())]);
    }
}
