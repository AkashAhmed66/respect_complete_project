<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Models\User;
use App\Models\Factory;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $user = User::where('email', $request->email)->first();
        if ($user) {
            if ($user->id != 6) {
                if ($user->roleId == 3) {
                    return redirect()->route('login')->with('employee', 'Employees are not allowed to log into the dashboard');
                }

                $factory = Factory::where('id', $user->factory_id)->first();
                if ($factory && $factory->suspand == 1) {
                    return redirect()->route('login')->with('suspand', 'Organization is suspended. Please contact support.');
                }
            }
        }
        $request->authenticate();
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard-analytics', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->flush();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
