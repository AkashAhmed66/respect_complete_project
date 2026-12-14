<?php

namespace App\Http\Controllers\Legacy;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthService;
use App\Support\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** Pre-v1 account endpoints. They identify the user by id/email in the body (no token) – hence deprecated. */
class AuthController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
            'fcmToken' => ['nullable', 'string', 'max:1000'],
        ]);

        $identifier = $data['email'] ?? $data['phone'] ?? '';

        try {
            $user = $this->auth->attempt($identifier, $data['password']);
        } catch (ApiException $e) {
            // The old app only distinguishes "worked" from "didn't".
            return response()->json(['error' => $e->status === 403 ? 'Suspended' : 'Unauthorized'], $e->status);
        }

        $this->auth->registerDevice($user, $data['fcmToken'] ?? null);

        $payload = $user->toArray();
        $payload['token'] = $this->auth->issueToken($user)->plainTextToken;

        return response()->json($payload);
    }

    public function logout(Request $request): JsonResponse
    {
        $email = $request->validate(['email' => ['required', 'string', 'max:255']])['email'];

        User::where('email', $email)->first()?->forceFill(['remember_token' => null])->save();

        return response()->json(null);
    }

    /** `1` on success, `0` when the old password is wrong (the old contract). */
    public function changePassword(Request $request): int
    {
        $data = $request->validate([
            'id' => ['required', 'integer'],
            'old' => ['required', 'string', 'max:255'],
            'pass' => ['required', 'string', Password::min(8)->max(255)],
            'confirm' => ['required', 'same:pass'],
        ]);

        $user = User::find($data['id']);
        if (! $user || ! Hash::check($data['old'], $user->password)) {
            return 0;
        }

        $user->forceFill(['password' => $data['pass']])->save();

        return 1;
    }

    public function changeProfile(Request $request): JsonResponse
    {
        $request->validate([
            'id' => ['required', 'integer'],
            'image' => ImageStorage::rules(required: true),
        ]);

        $user = User::findOrFail($request->integer('id'));
        $user->forceFill(['imageUrl' => ImageStorage::store($request->file('image'), 'avatar')])->save();

        return response()->json($user->toArray());
    }
}
