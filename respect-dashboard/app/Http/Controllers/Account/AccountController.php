<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Services\Media\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/** The signed-in user's own profile and password. */
class AccountController extends Controller
{
    public function __construct(private readonly ImageStore $images) {}

    public function profile(Request $request): View
    {
        return view('content.pages.pages-account-settings-account', ['user' => $request->user()]);
    }

    public function security(): View
    {
        return view('content.pages.pages-account-settings-security');
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $input = $request->validate([
            'fullName' => ['required', 'string', 'max:255'],
            'factory_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:15'],
            'designation' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'countryCode' => ['nullable', 'string', 'max:4'],
            'gender' => ['nullable', 'string', 'in:male,female,other'],
            'upload' => ImageStore::RULES,
        ]);

        $user = $request->user();
        $user->forceFill([
            'name' => $input['fullName'],
            'factory_name' => $input['factory_name'] ?? null,
            'phone' => $input['phone'] ?? null,
            'designation' => $input['designation'] ?? null,
            'department' => $input['department'] ?? null,
            'countryCode' => $input['countryCode'] ?? null,
            'gender' => $input['gender'] ?? null,
        ]);

        $response = ['message' => 'Profile updated successfully!'];
        if ($request->hasFile('upload')) {
            $user->imageUrl = $this->images->store($request->file('upload'));
            $response['imageUrl'] = 'images/'.$user->imageUrl;
        }
        $user->save();

        return response()->json($response);
    }

    public function updatePicture(Request $request): JsonResponse
    {
        $request->validate(['image' => ['required', ...array_slice(ImageStore::RULES, 1)]]);

        $user = $request->user();
        $user->imageUrl = $this->images->store($request->file('image'));
        $user->save();

        return response()->json(1);
    }

    /** Returns 1 when the password was changed, 0 when the current password or confirmation is wrong. */
    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', Password::min(8)],
            'confirmPassword' => ['required', 'string'],
        ]);

        $user = $request->user();
        if (! Hash::check($request->input('currentPassword'), $user->password)
            || $request->input('newPassword') !== $request->input('confirmPassword')) {
            return response()->json(0);
        }

        $user->password = $request->input('newPassword');
        $user->save();

        return response()->json(1);
    }
}
