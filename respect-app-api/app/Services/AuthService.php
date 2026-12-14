<?php

namespace App\Services;

use App\Exceptions\ApiException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\NewAccessToken;

class AuthService
{
    /** Devices a user may stay signed in on; the oldest tokens beyond this are revoked. */
    private const MAX_TOKENS = 5;

    /**
     * Verify credentials. `$identifier` is an email address or a phone number.
     *
     * @throws ApiException invalid_credentials | factory_suspended
     */
    public function attempt(string $identifier, string $password): User
    {
        $identifier = trim($identifier);
        $query = User::query()->with('factory');

        if (str_contains($identifier, '@')) {
            $candidates = $query->where('email', $identifier)->limit(2)->get();
        } else {
            // Phone numbers are not unique in the real data, so every match is tried.
            $phone = preg_replace('/[\s-]+/', '', $identifier);
            $candidates = $query->where('phone', $phone)->limit(5)->get();
        }

        $user = $candidates->first(fn (User $u) => Hash::check($password, $u->password));

        if (! $user) {
            // Equalise timing whether or not the account exists.
            if ($candidates->isEmpty()) {
                Hash::check($password, '$2y$12$abcdefghijklmnopqrstuuMPWX6H2Y8zK2lq1bK5R6hXQe0xvY1iK');
            }
            throw ApiException::unauthenticated('invalid_credentials', 'The credentials are incorrect.');
        }

        // Super admins (role 1) are not tied to a factory.
        if ((int) $user->roleId !== 1 && $user->factory?->isSuspended()) {
            throw ApiException::forbidden('factory_suspended', 'Your organization is suspended. Please contact support.');
        }

        return $user;
    }

    public function issueToken(User $user): NewAccessToken
    {
        $minutes = (int) config('sanctum.expiration');
        $token = $user->createToken(
            config('respect.tokens.name'),
            ['*'],
            $minutes > 0 ? now()->addMinutes($minutes) : null,
        );

        // Keep the table bounded: only the newest tokens survive.
        $stale = $user->tokens()->orderByDesc('id')->skip(self::MAX_TOKENS)->take(PHP_INT_MAX)->pluck('id');
        if ($stale->isNotEmpty()) {
            $user->tokens()->whereIn('id', $stale)->delete();
        }

        return $token;
    }

    /** Record this device's push token (and stop pushing to it for any other account). */
    public function registerDevice(User $user, ?string $fcmToken): void
    {
        if ($fcmToken !== null && $fcmToken !== '') {
            User::where('remember_token', $fcmToken)->where('id', '!=', $user->id)->update(['remember_token' => null]);
        }

        $user->forceFill(['remember_token' => $fcmToken ?: null])->save();
    }

    public function clearDevice(User $user): void
    {
        $user->forceFill(['remember_token' => null])->save();
    }
}
