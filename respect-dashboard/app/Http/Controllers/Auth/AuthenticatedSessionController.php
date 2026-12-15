<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Support\Tenancy\FactoryContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Sign in. The password is checked first; then the account must be allowed
     * on the dashboard (`dashboard.access`) and, for people bound to one
     * factory, that factory must not be suspended.
     */
    public function store(LoginRequest $request, FactoryContext $context): RedirectResponse
    {
        $request->authenticate();

        /** @var User $user */
        $user = $request->user();

        if (! $user->can('dashboard.access')) {
            return $this->refuse($request, 'employee', 'Employees are not allowed to log into the dashboard');
        }

        if (! $context->canSwitchFactories($user) && $user->factory?->suspand == 1) {
            return $this->refuse($request, 'suspand', 'Organization is suspended. Please contact support.');
        }

        $request->session()->regenerate();

        return redirect()->intended(route('dashboard-analytics', absolute: false));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }

    private function refuse(Request $request, string $key, string $message): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with($key, $message)->withInput($request->only('email'));
    }
}
